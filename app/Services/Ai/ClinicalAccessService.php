<?php

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * ควบคุมสิทธิ์การสืบค้นข้อมูล EMR ผู้ป่วยรายบุคคลผ่านดองกี้ AI:
 * - ใช้ได้เฉพาะช่องทางเว็บ SmartData (ห้ามส่งทาง LINE เด็ดขาด)
 * - ใช้ได้เฉพาะ Local On-Premise AI (`gb10`) เท่านั้น (ห้ามส่งออก Cloud AI)
 * - เปิดเฉพาะบุคลากรสายวิชาชีพใน CLINICAL_PROFESSIONS (หรือผู้ดูแลระบบ admin)
 * - คอลัมน์ PDPA (cid, เบอร์โทร, ที่อยู่, passport, อีเมล) ยังถูกบล็อกเสมอในทุกกรณี
 */
class ClinicalAccessService
{
    public const CLINICAL_PROFESSIONS = [
        'doctor',
        'dentist',
        'dental_health',
        'thai_med',
        'medtech',
        'emergency',
        'nurse',
        'pharmacist',
        'physio',
        'radiology',
        'psychologist',
        'nutritionist',
        'public_health',
    ];

    /**
     * Evaluate whether the user can query individual patient EMR records in this request.
     *
     * @return array{allowed: bool, reason: ?string, message: ?string, profession_code: ?string, profession_label: string, doctor_code: ?string}
     */
    public function evaluate(User $user, string $channel, string $provider): array
    {
        $professionCode = $user->profession_code ? (string) $user->profession_code : null;
        $profMap = (array) config('professions', []);
        $label = $professionCode && isset($profMap[$professionCode]['label'])
            ? (string) $profMap[$professionCode]['label']
            : ($user->role === 'admin' ? 'ผู้ดูแลระบบ' : 'ไม่ระบุวิชาชีพ');

        $isClinical = $user->role === 'admin'
            || ($professionCode !== null && in_array($professionCode, self::CLINICAL_PROFESSIONS, true));

        $channel = strtolower(trim($channel));
        $provider = strtolower(trim($provider));

        if ($channel === 'line') {
            return [
                'allowed' => false,
                'reason' => 'line',
                'message' => '🔒 เพื่อคุ้มครองข้อมูลส่วนบุคคล (PDPA) ไม่อนุญาตให้สืบค้นข้อมูล EMR / ประวัติผู้ป่วยรายบุคคลผ่าน LINE ครับ กรุณาเข้าใช้งานผ่านหน้าเว็บ SmartData โดยตรง',
                'profession_code' => $professionCode,
                'profession_label' => $label,
                'doctor_code' => null,
            ];
        }

        if ($provider !== 'gb10') {
            return [
                'allowed' => false,
                'reason' => 'cloud',
                'message' => '🔒 ขณะนี้ระบบเชื่อมต่อ Cloud AI อยู่ จึงไม่อนุญาตให้สืบค้นข้อมูล EMR ผู้ป่วยรายบุคคลออกนอกโรงพยาบาลครับ (รองรับเฉพาะ On-Premise AI)',
                'profession_code' => $professionCode,
                'profession_label' => $label,
                'doctor_code' => null,
            ];
        }

        if (!$isClinical) {
            return [
                'allowed' => false,
                'reason' => 'profession',
                'message' => '🔒 สิทธิ์ดูข้อมูล EMR ผู้ป่วยรายบุคคลเปิดให้เฉพาะบุคลากรสายวิชาชีพ (แพทย์, ทันตแพทย์, พยาบาล, เภสัชกร, กายภาพ, โภชนาการ, นักวิชาการสาธารณสุข ฯลฯ) ผ่านหน้าเว็บ SmartData เท่านั้นครับ — สายงานทั่วไปยังถามสถิติภาพรวมได้ตามปกติ (หากต้องการตรวจสอบการกำหนดวิชาชีพ กรุณาติดต่อผู้ดูแลระบบ)',
                'profession_code' => $professionCode,
                'profession_label' => $label,
                'doctor_code' => null,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'message' => null,
            'profession_code' => $professionCode,
            'profession_label' => $label,
            'doctor_code' => $this->resolveDoctorCode($user),
        ];
    }

    /**
     * Detect queries targeting an individual patient's clinical record (EMR).
     * Aggregate hospital statistics ("จำนวนผู้ป่วยนอกเดือนนี้", "ระยะเวลารอคอย OPD") must return false.
     */
    public function isIndividualEmrQuery(string $text): bool
    {
        $t = trim($text);
        if ($t === '') {
            return false;
        }

        // Explicit patient visit/admission identifiers (HN/AN/VN + 4+ digits)
        if (preg_match('/\b(hn|an|vn)\s*[:#-]?\s*\d{4,}\b/iu', $t) === 1) {
            return true;
        }

        // Explicit individual EMR / chart lookup phrasing
        return preg_match('/(\bemr\b|opd\s*card|ประวัติการรักษาของ|ประวัติแพ้ยาของ|ผลแล็บของ|ผลตรวจเลือดของ|รายการยาของ|ยาที่ได้ของ|ดูประวัติ\s*(ผู้ป่วย|คนไข้)|ค้น\s*(ผู้ป่วย|คนไข้)\s*ชื่อ|(ผู้ป่วย|คนไข้)\s*ชื่อ)/iu', $t) === 1;
    }

    /**
     * Build a safe prompt addendum describing caller's profession and EMR privilege (never includes CID).
     *
     * @param array{allowed: bool, profession_label: string, doctor_code: ?string} $access
     */
    public function promptContext(array $access): string
    {
        if (!empty($access['allowed'])) {
            $docHint = !empty($access['doctor_code'])
                ? " (รหัสผู้ให้บริการใน HOSxP: doctor_code = '{$access['doctor_code']}' — หากถาม 'ของฉัน / คนไข้ของฉัน / ชาร์ตของฉัน' ให้กรองด้วยรหัสนี้)"
                : '';

            return "\n\n[บริบทสิทธิ์ EMR ผู้ถาม — ช่องทางเว็บ SmartData + Local AI]\n"
                . "- วิชาชีพผู้ถาม: {$access['profession_label']}{$docHint}\n"
                . "- ผู้ถามมีสิทธิ์เข้าถึงข้อมูล EMR ผู้ป่วยรายบุคคลเพื่อประกอบการรักษา (HN/AN/VN, ชื่อ-สกุล, อาการ, ผลแล็บ, ยา, ประวัติแพ้ยา, การวินิจฉัย, บันทึกพยาบาล, Order แพทย์)\n"
                . "- ข้อห้าม PDPA เด็ดขาด: ห้าม SELECT หรือแสดง cid, เบอร์โทร, ที่อยู่, passport หรืออีเมลเสมอ";
        }

        return "\n\n[ข้อจำกัดสิทธิ์ EMR ผู้ถาม]\n"
            . "- ผู้ถามไม่มีสิทธิ์สืบค้นข้อมูล EMR ผู้ป่วยรายบุคคล (HN/AN/VN/ชื่อผู้ป่วย/ผลแล็บ/ยา/ประวัติการรักษา) ในช่องทางหรือสิทธิ์นี้ — ให้ตอบเฉพาะสถิติภาพรวมเท่านั้น ห้ามแสดงรายชื่อหรือรหัสผู้ป่วยรายบุคคล";
    }

    /**
     * Match SmartData users.username (13-digit CID) against active hosxp.doctor.cid without exposing CID.
     */
    public function resolveDoctorCode(User $user): ?string
    {
        $username = trim((string) ($user->username ?? ''));
        if (preg_match('/^\d{13}$/', $username) !== 1) {
            return null;
        }

        $cacheKey = 'ai_user_doctor_code_' . $user->id . '_' . substr(hash('sha256', $username), 0, 12);

        return Cache::remember($cacheKey, 600, function () use ($username) {
            try {
                $row = DB::connection('hosxp')
                    ->table('doctor')
                    ->select('code')
                    ->where('cid', $username)
                    ->where('active', 'Y')
                    ->first();

                $code = $row ? trim((string) ($row->code ?? '')) : '';

                return $code !== '' ? $code : null;
            } catch (Throwable) {
                return null;
            }
        });
    }
}
