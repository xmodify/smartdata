<?php

namespace App\Services\Mra;

use App\Models\BmsSession;
use App\Models\MraCriteria;
use App\Models\MraSection;
use App\Services\Ai\GoAiClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * AI ช่วยประเมินความสมบูรณ์เวชระเบียนเบื้องต้น (MRA + Coding Audit)
 *
 * เส้นทาง AI เฉพาะของ MRA (แยกอิสระจากการตั้งค่า active_provider ของดองกี้):
 *  1. อันดับแรก: On-Premise AI (GB10) เป็นหลักเสมอ
 *  2. สำรองอัตโนมัติ: หาก GB10 เชื่อมต่อไม่ได้หรือเกิดข้อผิดพลาดขณะรัน ให้สลับไปใช้ BMS AI (เมื่อมี Session ที่ยังไม่หมดอายุ)
 *  3. ส่งเฉพาะข้อมูลคลินิกแบบไม่ระบุตัวตน (De-identified: ไม่มีชื่อ-สกุล, HN, AN, VN, CID, เบอร์, ที่อยู่)
 *  4. ประเมินเฉพาะเรื่องที่มีข้อมูลจริงใน HOSxP เท่านั้น — เรื่องที่อยู่บนกระดาษ/สแกนไม่เดา
 *  5. Human-in-the-Loop: AI ส่งกลับเป็น "คำแนะนำ + เหตุผล" ให้ผู้ตรวจตัดสินใจและกดยืนยันเอง
 */
class MraAiAssistService
{
    public const IPD_SECTIONS = ['DS_DX', 'DS_OTHER', 'HISTORY', 'PE', 'PROGRESS', 'NURSE'];
    public const IPD_MRA_BATCHES = [
        ['DS_DX', 'DS_OTHER', 'HISTORY', 'PE'],
        ['PROGRESS', 'NURSE'],
    ];
    public const OPD_SECTIONS = ['PROFILE', 'HISTORY', 'PE_DX', 'TX_INV'];
    public const GB10_HEALTH_CACHE_PREFIX = 'mra_ai_gb10_reachable_';
    public const GB10_HEALTH_TTL_SECONDS = 60;

    public function __construct(
        private MraHosxpService $hosxp,
        private GoAiClient $ai,
    ) {
    }

    /**
     * ตรวจความพร้อมของ AI สำหรับช่วยประเมิน MRA แยกจากดองกี้:
     * GB10 (หลัก) → BMS AI (สำรอง)
     */
    public function availability(): array
    {
        $gb10 = $this->ai->buildLlmConfig(['provider' => 'gb10']);
        if ($this->isGb10Reachable($gb10)) {
            return [
                'available' => true,
                'provider'  => 'gb10',
                'model'     => (string) ($gb10['fast_model'] ?: 'hospital-fast'),
                'label'     => 'On-Premise GB10',
                'fallback'  => false,
                'reason'    => null,
            ];
        }

        $bms = $this->ai->buildLlmConfig(['provider' => 'bms']);
        if (trim((string) ($bms['api_key'] ?? '')) !== '') {
            return [
                'available' => true,
                'provider'  => 'bms',
                'model'     => (string) ($bms['fast_model'] ?: 'gemma4'),
                'label'     => 'BMS AI (สำรอง · GB10 ยังไม่เชื่อมต่อ)',
                'fallback'  => true,
                'reason'    => null,
            ];
        }

        return [
            'available' => false,
            'provider'  => 'none',
            'model'     => '',
            'label'     => '',
            'fallback'  => false,
            'reason'    => 'ไม่สามารถเชื่อมต่อ On-Premise AI (GB10) และยังไม่มี BMS Session สำรองที่ใช้งานได้',
        ];
    }

    /**
     * ตรวจว่าเครื่อง On-Premise AI (GB10) ตอบสนองหรือไม่ (cache 60 วินาทีเพื่อไม่ให้หน่วงเวลาเปิดหน้าแบบประเมิน)
     */
    protected function isGb10Reachable(array $gb10Cfg): bool
    {
        if (strtolower((string) ($gb10Cfg['provider'] ?? '')) !== 'gb10') {
            return false;
        }

        $baseUrl = rtrim((string) ($gb10Cfg['base_url'] ?? ''), '/');
        if ($baseUrl === '') {
            return false;
        }

        $cacheKey = self::GB10_HEALTH_CACHE_PREFIX . md5($baseUrl);

        return (bool) Cache::remember($cacheKey, self::GB10_HEALTH_TTL_SECONDS, function () use ($baseUrl, $gb10Cfg): bool {
            try {
                $req = Http::withoutVerifying()->connectTimeout(1)->timeout(2)->acceptJson();
                $key = trim((string) ($gb10Cfg['api_key'] ?? ''));
                if ($key !== '') {
                    $req = $req->withToken($key);
                }

                return $req->get($baseUrl . '/models')->successful();
            } catch (\Throwable $e) {
                return false;
            }
        });
    }

    protected function markGb10Unreachable(array $gb10Cfg): void
    {
        $baseUrl = rtrim((string) ($gb10Cfg['base_url'] ?? ''), '/');
        if ($baseUrl !== '') {
            Cache::put(self::GB10_HEALTH_CACHE_PREFIX . md5($baseUrl), false, self::GB10_HEALTH_TTL_SECONDS);
        }
    }

    public function assistIpd(string $an, string $target = 'all'): array
    {
        $avail = $this->ensureAvailable();
        $target = strtoupper(trim($target ?: 'all'));
        $allowedTargets = array_merge(['ALL', 'MRA', 'CODING'], self::IPD_SECTIONS);
        if (!in_array($target, $allowedTargets, true)) {
            throw new RuntimeException('หัวข้อที่ขอให้ AI ช่วยประเมินไม่รองรับสำหรับ IPD');
        }

        $context = $this->hosxp->getIpdAiContext($an);
        if (!$context) {
            throw new RuntimeException('ไม่พบข้อมูล AN นี้ใน HOSxP');
        }

        $sectionCodes = in_array($target, ['ALL', 'MRA'], true) ? self::IPD_SECTIONS : ($target === 'CODING' ? [] : [$target]);
        $includeCoding = $target === 'ALL' || $target === 'CODING';

        // แบ่งยิง 2 ชุดย่อยเมื่อประเมิน IPD ส่วน A ครบ 6 เรื่อง เพื่อไม่ให้ JSON ยาวเกินและได้เหตุผลละเอียดครบทุกข้อ
        if ($target === 'MRA') {
            return $this->runBatchedIpdMra($context, $avail);
        }

        $scopedContext = $this->sliceIpdContext($context, $sectionCodes, $includeCoding);

        return $this->runAssessment('ipd', $target, $sectionCodes, $includeCoding, $scopedContext, $avail);
    }

    public function assistOpd(string $vn, string $target = 'all'): array
    {
        $avail = $this->ensureAvailable();
        $target = strtoupper(trim($target ?: 'all'));
        $allowedTargets = array_merge(['ALL', 'MRA', 'CODING'], self::OPD_SECTIONS);
        if (!in_array($target, $allowedTargets, true)) {
            throw new RuntimeException('หัวข้อที่ขอให้ AI ช่วยประเมินไม่รองรับสำหรับ OPD');
        }

        $context = $this->hosxp->getOpdAiContext($vn);
        if (!$context) {
            throw new RuntimeException('ไม่พบข้อมูล VN นี้ใน HOSxP');
        }

        $sectionCodes = in_array($target, ['ALL', 'MRA'], true) ? self::OPD_SECTIONS : ($target === 'CODING' ? [] : [$target]);
        $includeCoding = $target === 'ALL' || $target === 'CODING';

        return $this->runAssessment('opd', $target, $sectionCodes, $includeCoding, $context, $avail);
    }

    /**
     * สรุปความเสี่ยงและร้อยละความสมบูรณ์ที่คาดการณ์ (~%) จากผล MraAiAssistService (deterministic ไม่ใช้ LLM)
     *
     * @return array{risk: string, est_percent: ?float, summary: string}
     */
    public function summarizePrescreen(array $result): array
    {
        $pass = 0;
        $fail = 0;
        foreach (($result['sections'] ?? []) as $sec) {
            foreach (($sec['items'] ?? []) as $item) {
                $r = strtolower((string) ($item['result'] ?? ''));
                if ($r === 'pass') {
                    $pass++;
                } elseif ($r === 'fail') {
                    $fail++;
                }
            }
        }
        $est = ($pass + $fail) > 0 ? round(($pass / ($pass + $fail)) * 100, 1) : null;

        $hasCodingIssue = false;
        foreach (($result['coding'] ?? []) as $c) {
            if (in_array(strtolower((string) ($c['result'] ?? '')), ['wrong', 'over'], true)) {
                $hasCodingIssue = true;
                break;
            }
        }
        $hasMissingCode = !empty($result['missing_codes']);

        if ($hasCodingIssue || $hasMissingCode || ($est !== null && $est < 65)) {
            $risk = 'high';
        } elseif ($fail > 0 || ($est !== null && $est < 85)) {
            $risk = 'medium';
        } else {
            $risk = 'low';
        }

        return [
            'risk'        => $risk,
            'est_percent' => $est,
            'summary'     => mb_substr(trim((string) ($result['summary'] ?? '')), 0, 480),
        ];
    }

    /**
     * AI Pre-Screen เคสในคิวรอตรวจ (De-identified, Human-in-the-Loop) แล้วเก็บผลร่างลง mra_queue
     */
    public function prescreenQueue(\App\Models\MraQueue $queue): array
    {
        $res = $queue->audit_type === 'ipd'
            ? $this->assistIpd((string) $queue->an, 'MRA')
            : $this->assistOpd((string) $queue->vn, 'all');

        $meta = $this->summarizePrescreen($res);
        $now = now();
        $queue->update([
            'ai_risk'        => $meta['risk'],
            'ai_est_percent' => $meta['est_percent'],
            'ai_summary'     => $meta['summary'],
            'ai_result'      => $res,
            'ai_scanned_at'  => $now,
        ]);

        return [
            'ok'                 => true,
            'id'                 => $queue->id,
            'ai_risk'            => $meta['risk'],
            'ai_est_percent'     => $meta['est_percent'],
            'ai_summary'         => $meta['summary'],
            'ai_scanned_at_thai' => DateThai($now->format('Y-m-d')) . ' ' . $now->format('H:i'),
            'model'              => $res['model'] ?? '',
            'fallback'           => (bool) ($res['fallback'] ?? false),
        ];
    }

    private function ensureAvailable(): array
    {
        $avail = $this->availability();
        if (!$avail['available']) {
            throw new RuntimeException($avail['reason']);
        }

        return $avail;
    }

    private function runBatchedIpdMra(array $context, array $avail): array
    {
        $mergedSections = [];
        $summaries = [];
        $lastMeta = [
            'provider'       => $avail['provider'] ?? 'gb10',
            'provider_label' => $avail['label'] ?? 'On-Premise GB10',
            'fallback'       => (bool) ($avail['fallback'] ?? false),
            'model'          => $avail['model'] ?? '',
        ];

        foreach (self::IPD_MRA_BATCHES as $batchCodes) {
            $scoped = $this->sliceIpdContext($context, $batchCodes, false);
            $res = $this->runAssessment('ipd', 'MRA', $batchCodes, false, $scoped, $avail);
            foreach (($res['sections'] ?? []) as $code => $sec) {
                $mergedSections[$code] = $sec;
            }
            if (!empty($res['summary'])) {
                $summaries[] = $res['summary'];
            }
            $lastMeta = [
                'provider'       => $res['provider'] ?? $lastMeta['provider'],
                'provider_label' => $res['provider_label'] ?? $lastMeta['provider_label'],
                'fallback'       => (bool) ($res['fallback'] ?? $lastMeta['fallback']),
                'model'          => $res['model'] ?? $lastMeta['model'],
            ];
            // อัปเดต avail หาก batch แรก failover จาก GB10 ไป BMS แล้ว เพื่อไม่ให้ batch ที่ 2 เสียเวลารอ GB10 ซ้ำ
            if (($res['provider'] ?? '') === 'bms') {
                $avail['provider'] = 'bms';
                $avail['fallback'] = true;
            }
        }

        return [
            'ok'             => true,
            'audit_type'     => 'ipd',
            'target'         => 'MRA',
            'provider'       => $lastMeta['provider'],
            'provider_label' => $lastMeta['provider_label'],
            'fallback'       => $lastMeta['fallback'],
            'model'          => $lastMeta['model'],
            'summary'        => mb_substr(implode(' · ', $summaries), 0, 500),
            'sections'       => $mergedSections,
            'coding'         => [],
            'missing_codes'  => [],
        ];
    }

    /**
     * คัดเฉพาะส่วนข้อมูล HOSxP ที่เกี่ยวข้องกับหัวข้อที่กำลังตรวจ เพื่อลดความรกและเพิ่มความแม่นยำของ AI
     */
    private function sliceIpdContext(array $context, array $sectionCodes, bool $includeCoding): array
    {
        $keys = ['demographics'];
        if (array_intersect($sectionCodes, ['DS_DX', 'DS_OTHER'])) {
            array_push($keys, 'profile_checks', 'doctor_diags', 'discharge_summary', 'or_procedures', 'coded_diags', 'coded_procs');
        }
        if (array_intersect($sectionCodes, ['HISTORY', 'PE'])) {
            array_push($keys, 'admission_screen', 'labs');
        }
        if (in_array('PROGRESS', $sectionCodes, true)) {
            array_push($keys, 'progress_note_summary', 'drugs', 'labs');
        }
        if (in_array('NURSE', $sectionCodes, true)) {
            array_push($keys, 'nurse_note_summary', 'nurse_diagnoses', 'nursing_forms');
        }
        if ($includeCoding) {
            array_push($keys, 'doctor_diags', 'discharge_summary', 'or_procedures', 'admission_screen', 'coded_diags', 'coded_procs', 'drugs', 'labs');
        }

        $out = [];
        foreach (array_unique($keys) as $k) {
            if (array_key_exists($k, $context)) {
                $out[$k] = $context[$k];
            }
        }

        return $out ?: $context;
    }

    private function runAssessment(
        string $auditType,
        string $target,
        array $sectionCodes,
        bool $includeCoding,
        array $context,
        array $avail,
    ): array {
        $criteria = $sectionCodes
            ? MraCriteria::type($auditType)->active()->whereIn('section_code', $sectionCodes)->ordered()->get()
            : collect();
        $sectionsMeta = $sectionCodes
            ? MraSection::type($auditType)->active()->whereIn('section_code', $sectionCodes)->ordered()->get()->keyBy('section_code')
            : collect();

        $prompt = $this->buildPrompt($auditType, $criteria, $sectionsMeta, $includeCoding, $context);
        $messages = [
            [
                'role' => 'system',
                'content' => 'คุณคือผู้เชี่ยวชาญการตรวจประเมินคุณภาพเวชระเบียน (MRA สปสช. 2563) และ Coding Audit (ICD-10/ICD-9-CM สนย.) '
                    . 'ตอบกลับเป็น JSON ที่ถูกต้องตามโครงสร้างที่กำหนดเท่านั้น ห้ามแต่งข้อมูลที่ไม่มีในบริบท '
                    . 'หากข้อใดต้องดูเอกสารกระดาษ/ลายเซ็นจริงและไม่สามารถตัดสินจากข้อมูล HOSxP ได้ ให้ตอบ result = "unknown" พร้อมเหตุผลสั้น ๆ ภาษาไทย',
            ],
            ['role' => 'user', 'content' => $prompt],
        ];
        // IPD Coding Audit (ICD-10 / ICD-9 / CC / MCC / AdjRW มูลค่าสูง) ใช้ deep_model ก่อน (พร้อม fallback fast)
        // ส่วน OPD Coding และ MRA checklist ใช้ fast_model เพื่อความรวดเร็วในการใช้งานหน้างาน
        $preferDeep = ($auditType === 'ipd' && $target === 'CODING');
        $options = [
            'temperature' => 0.1,
            'max_tokens'  => 4096,
            'prefer_deep' => $preferDeep,
        ];

        $call = $this->completeWithFailover($messages, $options, $avail);
        $parsed = $this->decodeJson($call['raw']);

        return $this->sanitizeOutput(
            $parsed,
            $auditType,
            $target,
            $call['provider'],
            $call['model'],
            $call['provider_label'],
            $call['fallback'],
            $criteria,
            $sectionsMeta,
            $includeCoding,
            $context,
        );
    }

    /**
     * เรียก AI ตามลำดับ GB10 (หลัก) → BMS AI (สำรองอัตโนมัติ)
     *
     * @return array{raw: string, provider: string, model: string, provider_label: string, fallback: bool}
     */
    private function completeWithFailover(array $messages, array $options, array $avail): array
    {
        if (($avail['provider'] ?? '') === 'gb10') {
            $gb10Cfg = $this->ai->buildLlmConfig(['provider' => 'gb10']);
            $fastModel = (string) (($gb10Cfg['fast_model'] ?? '') ?: ($avail['model'] ?: 'hospital-fast'));
            $deepModel = (string) (($gb10Cfg['deep_model'] ?? '') ?: $fastModel);
            $preferDeep = (bool) ($options['prefer_deep'] ?? false) && $deepModel !== '' && $deepModel !== $fastModel;
            unset($options['prefer_deep']);

            // ลอง deep_model ก่อนสำหรับ Coding Audit; หากตอบไม่ครบ/JSON พังจาก reasoning_content → fallback fast
            // หากเกิด error เชื่อมต่อ/timeout กับ GB10 → ส่งต่อไปสลับ BMS AI ตามเดิม
            if ($preferDeep) {
                try {
                    $deepOpts = array_merge($options, [
                        'model'      => $deepModel,
                        'max_tokens' => max(4096, (int) ($options['max_tokens'] ?? 4096)),
                    ]);
                    $raw = $this->ai->complete($messages, $deepOpts, ['provider' => 'gb10']);
                    $this->decodeJson($raw);

                    return [
                        'raw'            => $raw,
                        'provider'       => 'gb10',
                        'model'          => $deepModel,
                        'provider_label' => 'On-Premise GB10 (Deep)',
                        'fallback'       => false,
                    ];
                } catch (\Throwable $deepErr) {
                    $msg = $deepErr->getMessage();
                    $isOutputLimit = str_contains($msg, 'reasoning_content') || str_contains($msg, 'JSON');
                    if (!$isOutputLimit) {
                        $this->markGb10Unreachable($gb10Cfg);
                        $bmsResult = $this->tryCompleteViaBms($messages, $options, $deepErr);
                        if ($bmsResult !== null) {
                            return $bmsResult;
                        }
                        throw new RuntimeException('เชื่อมต่อ On-Premise AI (GB10) ไม่สำเร็จ และไม่มี BMS Session สำรอง: ' . $msg, 0, $deepErr);
                    }
                    \Illuminate\Support\Facades\Log::warning('MRA Coding deep model fallback to fast: ' . $msg);
                }
            }

            try {
                $raw = $this->ai->complete($messages, $options, ['provider' => 'gb10']);

                return [
                    'raw'            => $raw,
                    'provider'       => 'gb10',
                    'model'          => $fastModel,
                    'provider_label' => $preferDeep ? 'On-Premise GB10 (Fast fallback)' : 'On-Premise GB10',
                    'fallback'       => $preferDeep,
                ];
            } catch (\Throwable $gb10Err) {
                $this->markGb10Unreachable($gb10Cfg);

                $bmsResult = $this->tryCompleteViaBms($messages, $options, $gb10Err);
                if ($bmsResult !== null) {
                    return $bmsResult;
                }

                throw new RuntimeException('เชื่อมต่อ On-Premise AI (GB10) ไม่สำเร็จ และไม่มี BMS Session สำรอง: ' . $gb10Err->getMessage(), 0, $gb10Err);
            }
        }

        unset($options['prefer_deep']);
        $bmsResult = $this->tryCompleteViaBms($messages, $options);
        if ($bmsResult !== null) {
            return $bmsResult;
        }

        throw new RuntimeException('ไม่มี BMS Session สำรองที่ใช้งานได้ กรุณาเชื่อมต่อ BMS หรือ On-Premise AI (GB10)');
    }

    /**
     * เรียกผ่าน BMS AI พร้อมรองรับสลับ session อัตโนมัติเมื่อโดนโควตา/429
     *
     * @return array{raw: string, provider: string, model: string, provider_label: string, fallback: bool}|null
     */
    private function tryCompleteViaBms(array $messages, array $options, ?\Throwable $primaryErr = null): ?array
    {
        $bmsCfg = $this->ai->buildLlmConfig(['provider' => 'bms']);
        $sessionId = trim((string) ($bmsCfg['api_key'] ?? ''));
        if ($sessionId === '') {
            return null;
        }

        $model = (string) ($bmsCfg['fast_model'] ?: 'gemma4');
        $attempted = [];

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $raw = $this->ai->complete($messages, $options, ['provider' => 'bms', '_rotate' => true]);

                return [
                    'raw'            => $raw,
                    'provider'       => 'bms',
                    'model'          => $model,
                    'provider_label' => 'BMS AI (สำรอง)',
                    'fallback'       => true,
                ];
            } catch (\Throwable $bmsErr) {
                $attempted[] = $sessionId;
                $msg = $bmsErr->getMessage();
                $isQuota = str_contains($msg, '429') || str_contains($msg, '503') || str_contains($msg, 'โควตา');

                if ($attempt === 0 && $isQuota && Schema::hasTable('bms_sessions')) {
                    BmsSession::markCooldown($sessionId);
                    $nextCfg = $this->ai->buildLlmConfig(['provider' => 'bms']);
                    $nextId = trim((string) ($nextCfg['api_key'] ?? ''));
                    if ($nextId !== '' && !in_array($nextId, $attempted, true)) {
                        $sessionId = $nextId;
                        $model = (string) ($nextCfg['fast_model'] ?: $model);
                        continue;
                    }
                }

                $prefix = $primaryErr
                    ? 'เชื่อมต่อทั้ง GB10 และ BMS AI สำรองไม่สำเร็จ: '
                    : 'เรียก BMS AI สำรองไม่สำเร็จ: ';
                throw new RuntimeException($prefix . $msg, 0, $bmsErr);
            }
        }

        return null;
    }

    private function buildPrompt(
        string $auditType,
        $criteria,
        $sectionsMeta,
        bool $includeCoding,
        array $context,
    ): string {
        $lines = [];
        $lines[] = 'ประเภทเวชระเบียน: ' . strtoupper($auditType) . ' (ตามคู่มือ MRA สปสช. 2563)';
        $lines[] = '';
        $lines[] = '=== ข้อมูลคลินิกจาก HOSxP (ตัดข้อมูลส่วนบุคคลแล้ว) ===';
        $lines[] = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        if ($auditType === 'opd' && isset($context['profile_checks'])) {
            $lines[] = '';
            $lines[] = 'หมายเหตุ PROFILE ข้อ 6–7 (OPD อิเล็กทรอนิกส์จาก HOSxP / OPD Card ของ SmartData):';
            $lines[] = '- ข้อ 6: ถ้า profile_checks.has_date_and_recorder = true ให้แนะนำ pass พร้อมเหตุผล "พบวันที่และชื่อแพทย์ใน HOSxP — หากมีใบกระดาษให้ตรวจลายเซ็นจริง" (ถ้า false ให้แนะนำ fail)';
            $lines[] = '- ข้อ 7: ถ้า profile_checks.opd_card_has_name_hn_every_page = true ให้แนะนำ pass พร้อมเหตุผล "ระบบ OPD Card พิมพ์ชื่อ-สกุลและ HN บนหัวกระดาษทุกหน้า" (ถ้า false ให้แนะนำ fail)';
        }

        if ($criteria->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '=== เกณฑ์ที่ต้องช่วยประเมิน ===';
            foreach ($criteria->groupBy('section_code') as $code => $items) {
                $meta = $sectionsMeta->get($code);
                $header = "[{$code}] " . ($meta->section_name ?? $items->first()->section_name);
                if (($meta->max_bonus ?? 0) > 0) {
                    $header .= " (เพิ่มคะแนนได้ +1: {$meta->bonus_label})";
                }
                if (($meta->max_deduct ?? 0) > 0) {
                    $header .= " (หักคะแนนได้ -1: {$meta->deduct_label})";
                }
                $lines[] = $header;
                foreach ($items as $c) {
                    $naTag = $c->allow_na ? ' [NA ได้]' : ' [ห้าม NA]';
                    $note = $c->item_note ? " (หมายเหตุ: {$c->item_note})" : '';
                    $lines[] = "  ข้อ {$c->item_no}: {$c->item_label}{$naTag}{$note}";
                }
            }
        }

        if ($includeCoding) {
            $lines[] = '';
            $lines[] = '=== ส่วน B: Coding Audit ===';
            $lines[] = 'ตรวจความถูกต้องของรหัสโรค/หัตถการใน coded_diags และ coded_procs เทียบกับ doctor_diags/opdscreen/drugs/labs:';
            $lines[] = '- result: "correct" (ถูกต้อง), "wrong" (ผิดรหัส — ระบุ expected_code), "over" (ลงเกิน)';
            $lines[] = '- หากรหัสใดควรมีตามข้อมูลคลินิกแต่ไม่ได้ลง ให้ใส่ใน missing_codes (code_type: pdx|sdx|proc, expected_code, reason)';
        }

        $lines[] = '';
        $lines[] = '=== รูปแบบคำตอบ (JSON กระชับบรรทัดเดียวเท่านั้น ห้ามมีข้อความอื่นนอก JSON ห้ามใส่วงเล็บ [] ใน key ของ sections เช่น ใช้ "PROFILE" ไม่ใช่ "[PROFILE]") ===';
        $lines[] = json_encode([
            'summary' => 'สรุปข้อสังเกตสำคัญ 1-2 ประโยคภาษาไทย',
            'sections' => [
                'PROFILE' => [
                    'bonus' => false,
                    'deduct' => false,
                    'note' => 'ข้อสังเกตสั้น ๆ',
                    'items' => [
                        '1' => ['result' => 'pass|fail|na|unknown', 'reason' => 'เหตุผลสั้น ๆ ไม่เกิน 12 คำ'],
                    ],
                ],
            ],
            'coding' => [
                ['original_code' => 'I10', 'code_type' => 'pdx', 'result' => 'correct|wrong|over', 'expected_code' => '', 'reason' => 'เหตุผลสั้น ๆ'],
            ],
            'missing_codes' => [
                ['code_type' => 'sdx', 'expected_code' => 'E119', 'reason' => 'เหตุผลสั้น ๆ'],
            ],
        ], JSON_UNESCAPED_UNICODE);

        return implode("\n", $lines);
    }

    private function decodeJson(string $raw): array
    {
        $clean = trim($raw);
        // ตัด <think>...</think> หากโมเดลแนว reasoning ส่งมา
        $clean = preg_replace('#<think>.*?</think>#is', '', $clean) ?? $clean;
        $clean = trim($clean);
        // ตัด ```json ... ```
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/is', $clean, $m)) {
            $clean = $m[1];
        } else {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $clean = substr($clean, $start, $end - $start + 1);
            }
        }

        $decoded = json_decode($clean, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('AI ตอบกลับในรูปแบบที่ไม่สามารถอ่านเป็น JSON ได้ กรุณาลองใหม่อีกครั้ง');
        }

        return $decoded;
    }

    private function sanitizeOutput(
        array $parsed,
        string $auditType,
        string $target,
        string $provider,
        string $model,
        string $providerLabel,
        bool $fallback,
        $criteria,
        $sectionsMeta,
        bool $includeCoding,
        array $context,
    ): array {
        $sectionsOut = [];
        $rawSectionsNormalized = [];
        foreach ((is_array($parsed['sections'] ?? null) ? $parsed['sections'] : []) as $k => $v) {
            if (!is_array($v)) {
                continue;
            }
            $normKey = strtoupper(trim((string) $k, "[] \t\n\r"));
            $rawSectionsNormalized[$normKey] = $v;
        }

        foreach ($criteria->groupBy('section_code') as $code => $items) {
            $meta = $sectionsMeta->get($code);
            $rawSec = $rawSectionsNormalized[strtoupper((string) $code)] ?? [];
            $rawItems = is_array($rawSec['items'] ?? null) ? $rawSec['items'] : [];

            $cleanItems = [];
            foreach ($items as $c) {
                $entry = $rawItems[(string) $c->item_no] ?? $rawItems[$c->item_no] ?? null;
                if (!is_array($entry)) {
                    continue;
                }
                $res = strtolower(trim((string) ($entry['result'] ?? 'unknown')));
                if (!in_array($res, ['pass', 'fail', 'na', 'unknown'], true)) {
                    $res = 'unknown';
                }
                $reason = trim((string) ($entry['reason'] ?? ''));

                // บังคับกฎ allow_na ตามคู่มือ สปสช. 2563 เสมอ
                if ($res === 'na' && !$c->allow_na) {
                    $res = 'unknown';
                    $reason = ($reason !== '' ? $reason . ' ' : '') . '(คู่มือไม่อนุญาต NA ข้อนี้ — กรุณาตรวจจากเอกสารจริง)';
                }

                $cleanItems[$c->id] = [
                    'criteria_id' => $c->id,
                    'item_no'     => $c->item_no,
                    'result'      => $res,
                    'reason'      => mb_substr($reason, 0, 260),
                ];
            }

            $sectionsOut[$code] = [
                'section_code' => $code,
                'bonus'        => (($meta->max_bonus ?? 0) > 0) && !empty($rawSec['bonus']),
                'deduct'       => (($meta->max_deduct ?? 0) > 0) && !empty($rawSec['deduct']),
                'note'         => mb_substr(trim((string) ($rawSec['note'] ?? '')), 0, 300),
                'items'        => $cleanItems,
            ];
        }

        $codingOut = [];
        $missingOut = [];
        if ($includeCoding) {
            $existingCodes = collect(array_merge($context['coded_diags'] ?? [], $context['coded_procs'] ?? []))
                ->map(fn ($x) => strtoupper(trim((string) ($x['code'] ?? ''))))
                ->filter()
                ->unique()
                ->all();

            foreach ((array) ($parsed['coding'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $orig = strtoupper(trim((string) ($row['original_code'] ?? '')));
                $res = strtolower(trim((string) ($row['result'] ?? '')));
                if ($orig === '' || !in_array($res, ['correct', 'wrong', 'over'], true)) {
                    continue;
                }
                $codingOut[] = [
                    'original_code' => $orig,
                    'code_type'     => in_array($row['code_type'] ?? '', ['pdx', 'sdx', 'proc'], true) ? $row['code_type'] : 'sdx',
                    'result'        => $res,
                    'expected_code' => strtoupper(trim((string) ($row['expected_code'] ?? ''))),
                    'reason'        => mb_substr(trim((string) ($row['reason'] ?? '')), 0, 260),
                ];
            }

            foreach ((array) ($parsed['missing_codes'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $exp = strtoupper(trim((string) ($row['expected_code'] ?? '')));
                if ($exp === '' || in_array($exp, $existingCodes, true)) {
                    continue;
                }
                $missingOut[] = [
                    'code_type'     => in_array($row['code_type'] ?? '', ['pdx', 'sdx', 'proc'], true) ? $row['code_type'] : 'sdx',
                    'expected_code' => $exp,
                    'reason'        => mb_substr(trim((string) ($row['reason'] ?? '')), 0, 260),
                ];
            }
        }

        return [
            'ok'             => true,
            'audit_type'     => $auditType,
            'target'         => $target,
            'provider'       => $provider,
            'provider_label' => $providerLabel,
            'fallback'       => $fallback,
            'model'          => $model,
            'summary'        => mb_substr(trim((string) ($parsed['summary'] ?? '')), 0, 500),
            'sections'       => $sectionsOut,
            'coding'         => $codingOut,
            'missing_codes'  => $missingOut,
        ];
    }
}
