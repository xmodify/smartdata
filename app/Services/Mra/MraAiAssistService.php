<?php

namespace App\Services\Mra;

use App\Models\MraCriteria;
use App\Models\MraSection;
use App\Services\Ai\GoAiClient;
use RuntimeException;

/**
 * AI ช่วยประเมินความสมบูรณ์เวชระเบียนเบื้องต้น (MRA + Coding Audit)
 *
 * นโยบาย PDPA (บังคับในโค้ดตาม docs/standards/donkey_ai_standard.md §2):
 *  1. อนุญาตเฉพาะ On-Premise AI (Local Server) เท่านั้น — บล็อก Cloud API (Gemini / BMS)
 *  2. ส่งเฉพาะข้อมูลคลินิกแบบไม่ระบุตัวตน (De-identified: ไม่มีชื่อ-สกุล, HN, AN, VN, CID, เบอร์, ที่อยู่)
 *  3. ประเมินเฉพาะเรื่องที่มีข้อมูลจริงใน HOSxP เท่านั้น — เรื่องที่อยู่บนกระดาษ/สแกนไม่เดา
 *  4. Human-in-the-Loop: AI ส่งกลับเป็น "คำแนะนำ + เหตุผล" ให้ผู้ตรวจตัดสินใจและกดยืนยันเอง
 */
class MraAiAssistService
{
    public const IPD_SECTIONS = ['DS_DX', 'NURSE'];
    public const OPD_SECTIONS = ['PROFILE', 'HISTORY', 'PE_DX', 'TX_INV'];

    public function __construct(
        private MraHosxpService $hosxp,
        private GoAiClient $ai,
    ) {
    }

    /**
     * ตรวจว่า AI เครื่องปัจจุบันอนุญาตให้ประเมินเวชระเบียนรายเคสหรือไม่ (เฉพาะ On-Premise GB10)
     */
    public function availability(): array
    {
        $cfg = $this->ai->buildLlmConfig();
        $provider = strtolower((string) ($cfg['provider'] ?? ''));

        if ($provider !== 'gb10') {
            return [
                'available' => false,
                'provider'  => $provider,
                'model'     => (string) ($cfg['fast_model'] ?? ''),
                'reason'    => 'PDPA: ปิดใช้งานชั่วคราว — ฟีเจอร์ AI ช่วยประเมินรายเคสอนุญาตเฉพาะ On-Premise AI (Local Server) เท่านั้น (ขณะนี้ใช้ ' . strtoupper($provider ?: 'Cloud') . ')',
            ];
        }

        return [
            'available' => true,
            'provider'  => 'gb10',
            'model'     => (string) ($cfg['fast_model'] ?? 'hospital-fast'),
            'reason'    => null,
        ];
    }

    public function assistIpd(string $an, string $target = 'all'): array
    {
        $avail = $this->ensureAvailable();
        $target = strtoupper(trim($target ?: 'all'));
        $allowedTargets = array_merge(['ALL', 'CODING'], self::IPD_SECTIONS);
        if (!in_array($target, $allowedTargets, true)) {
            throw new RuntimeException('หัวข้อที่ขอให้ AI ช่วยประเมินไม่รองรับสำหรับ IPD');
        }

        $context = $this->hosxp->getIpdAiContext($an);
        if (!$context) {
            throw new RuntimeException('ไม่พบข้อมูล AN นี้ใน HOSxP');
        }

        $sectionCodes = $target === 'ALL' ? self::IPD_SECTIONS : ($target === 'CODING' ? [] : [$target]);
        $includeCoding = $target === 'ALL' || $target === 'CODING';

        return $this->runAssessment('ipd', $target, $sectionCodes, $includeCoding, $context, $avail['model']);
    }

    public function assistOpd(string $vn, string $target = 'all'): array
    {
        $avail = $this->ensureAvailable();
        $target = strtoupper(trim($target ?: 'all'));
        $allowedTargets = array_merge(['ALL', 'CODING'], self::OPD_SECTIONS);
        if (!in_array($target, $allowedTargets, true)) {
            throw new RuntimeException('หัวข้อที่ขอให้ AI ช่วยประเมินไม่รองรับสำหรับ OPD');
        }

        $context = $this->hosxp->getOpdAiContext($vn);
        if (!$context) {
            throw new RuntimeException('ไม่พบข้อมูล VN นี้ใน HOSxP');
        }

        $sectionCodes = $target === 'ALL' ? self::OPD_SECTIONS : ($target === 'CODING' ? [] : [$target]);
        $includeCoding = $target === 'ALL' || $target === 'CODING';

        return $this->runAssessment('opd', $target, $sectionCodes, $includeCoding, $context, $avail['model']);
    }

    private function ensureAvailable(): array
    {
        $avail = $this->availability();
        if (!$avail['available']) {
            throw new RuntimeException($avail['reason']);
        }

        return $avail;
    }

    private function runAssessment(
        string $auditType,
        string $target,
        array $sectionCodes,
        bool $includeCoding,
        array $context,
        string $model,
    ): array {
        $criteria = $sectionCodes
            ? MraCriteria::type($auditType)->active()->whereIn('section_code', $sectionCodes)->ordered()->get()
            : collect();
        $sectionsMeta = $sectionCodes
            ? MraSection::type($auditType)->active()->whereIn('section_code', $sectionCodes)->ordered()->get()->keyBy('section_code')
            : collect();

        $prompt = $this->buildPrompt($auditType, $criteria, $sectionsMeta, $includeCoding, $context);

        $raw = $this->ai->complete([
            [
                'role' => 'system',
                'content' => 'คุณคือผู้เชี่ยวชาญการตรวจประเมินคุณภาพเวชระเบียน (MRA สปสช. 2563) และ Coding Audit (ICD-10/ICD-9-CM สนย.) '
                    . 'ตอบกลับเป็น JSON ที่ถูกต้องตามโครงสร้างที่กำหนดเท่านั้น ห้ามแต่งข้อมูลที่ไม่มีในบริบท '
                    . 'หากข้อใดต้องดูเอกสารกระดาษ/ลายเซ็นจริงและไม่สามารถตัดสินจากข้อมูล HOSxP ได้ ให้ตอบ result = "unknown" พร้อมเหตุผลสั้น ๆ ภาษาไทย',
            ],
            ['role' => 'user', 'content' => $prompt],
        ], [
            'temperature' => 0.1,
            'max_tokens'  => 2400,
        ]);

        $parsed = $this->decodeJson($raw);

        return $this->sanitizeOutput($parsed, $auditType, $target, $model, $criteria, $sectionsMeta, $includeCoding, $context);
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
        $lines[] = '=== รูปแบบคำตอบ (JSON เท่านั้น ห้ามมีข้อความอื่นนอก JSON) ===';
        $lines[] = json_encode([
            'summary' => 'สรุปข้อสังเกตสำคัญ 1-2 ประโยคภาษาไทย',
            'sections' => [
                '<SECTION_CODE>' => [
                    'bonus' => false,
                    'deduct' => false,
                    'note' => 'ข้อสังเกตของเรื่องนี้ (สั้น ๆ)',
                    'items' => [
                        '1' => ['result' => 'pass|fail|na|unknown', 'reason' => 'เหตุผลสั้น ๆ ภาษาไทย (ไม่เกิน 1 ประโยค)'],
                    ],
                ],
            ],
            'coding' => [
                ['original_code' => 'I10', 'code_type' => 'pdx', 'result' => 'correct|wrong|over', 'expected_code' => '', 'reason' => 'เหตุผลสั้น ๆ'],
            ],
            'missing_codes' => [
                ['code_type' => 'sdx', 'expected_code' => 'E119', 'reason' => 'เหตุผลสั้น ๆ'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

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
        string $model,
        $criteria,
        $sectionsMeta,
        bool $includeCoding,
        array $context,
    ): array {
        $sectionsOut = [];
        $rawSections = is_array($parsed['sections'] ?? null) ? $parsed['sections'] : [];

        foreach ($criteria->groupBy('section_code') as $code => $items) {
            $meta = $sectionsMeta->get($code);
            $rawSec = is_array($rawSections[$code] ?? null) ? $rawSections[$code] : [];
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
            'ok'            => true,
            'audit_type'    => $auditType,
            'target'        => $target,
            'model'         => $model,
            'summary'       => mb_substr(trim((string) ($parsed['summary'] ?? '')), 0, 500),
            'sections'      => $sectionsOut,
            'coding'        => $codingOut,
            'missing_codes' => $missingOut,
        ];
    }
}
