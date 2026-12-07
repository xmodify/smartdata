<?php

namespace App\Services\Mra;

use App\Models\MraCriteria;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * คำนวณคะแนน MRA (ความสมบูรณ์) และ Coding Audit (ความถูกต้องรหัส)
 * คำนวณที่ server เสมอ ไม่เชื่อค่าคะแนนจาก client
 */
class MraScoringService
{
    public const RESULTS = ['pass', 'fail', 'na'];
    public const SECTION_STATUSES = ['assessed', 'na', 'missing', 'no'];
    public const SECTION_STATUSES_BY_TYPE = [
        'ipd' => ['assessed', 'na', 'missing', 'no'],
        'opd' => ['assessed', 'na', 'missing'],
    ];
    public const CODE_RESULTS = ['correct', 'wrong', 'under', 'over'];

    /** คะแนนเต็มขั้นต่ำตามคู่มือ MRA สปสช. 2563 */
    public const MIN_FULL_SCORE = [
        'ipd'         => 56,
        'opd'         => 14,
        'opd:general' => 14,
        'opd:chronic' => 18,
    ];

    /**
     * คิดคะแนนความสมบูรณ์ตามคู่มือ MRA (สปสช. 2563)
     *  - สถานะรายเรื่อง: assessed = ประเมินรายข้อ | na = ไม่มีบริการ (เฉพาะเรื่องที่ไม่บังคับ)
     *    | missing = ไม่มีเอกสารให้ตรวจ | no = มีเอกสารแต่ไม่มีการบันทึก (เฉพาะ IPD; missing/no ได้ 0 แต่นับคะแนนเต็ม)
     *  - รายข้อ: pass = 1, fail = 0, na = ไม่นับคะแนนเต็ม (เฉพาะข้อที่คู่มือระบุให้ NA ได้)
     *  - เพิ่มคะแนนรายเรื่อง (เช่น OPD History 5W2H / Treatment / Follow up ระบุเหตุผลยานอกบัญชี +1)
     *  - หักคะแนนรายเรื่อง (เช่น IPD Nurses' note หัก 1 เมื่อบันทึกไม่ต่อเนื่องทุกวันทุกเวร)
     *
     * @param Collection<MraCriteria> $criteria เกณฑ์ที่ active ของ audit_type นั้น
     * @param Collection|null $sections mra_sections keyBy section_code (อาจว่างได้)
     * @param array $results [criteria_id => ['result' => ..., 'remark' => ...]]
     * @param array $sectionInputs [section_code => ['status' => ..., 'bonus' => 0|1, 'deduct' => 0|1, 'remark' => ...]]
     * @param string|null $caseType ประเภทผู้ป่วยนอก ('general' / 'chronic')
     * @return array{details: array, sections: array, full_score: int, sum_score: int, percent_score: float}
     */
    public function scoreCompleteness(
        Collection $criteria,
        array $results,
        array $sectionInputs = [],
        ?Collection $sections = null,
        ?string $caseType = null,
    ): array {
        $details = [];
        $sectionRows = [];
        $errors = [];
        $sections ??= collect();
        $auditType = $criteria->first()->audit_type ?? null;
        $allowedStatuses = self::SECTION_STATUSES_BY_TYPE[$auditType] ?? self::SECTION_STATUSES;

        foreach ($criteria->groupBy('section_code') as $sectionCode => $items) {
            $first = $items->first();
            $meta = $sections->get($sectionCode);
            $name = $meta->section_name ?? $first->section_name;
            $required = (bool) ($meta->is_required_all ?? $first->is_required_all);
            $maxBonus = (int) ($meta->max_bonus ?? 0);
            $maxDeduct = (int) ($meta->max_deduct ?? 0);

            $input = $sectionInputs[$sectionCode] ?? [];
            $status = $input['status'] ?? 'assessed';
            if (!in_array($status, $allowedStatuses, true)) {
                $errors["sections.{$sectionCode}.status"] = "สถานะเรื่อง \"{$name}\" ไม่ถูกต้อง";
                continue;
            }
            if ($status === 'na' && $required) {
                $errors["sections.{$sectionCode}.status"] = "เรื่อง \"{$name}\" บังคับประเมินทุกราย ห้ามเป็น NA ทั้งเรื่อง";
                continue;
            }

            $full = 0;
            $raw = 0;
            $bonus = 0;
            $deduct = 0;

            if ($status === 'missing' || $status === 'no') {
                $full = (int) $items->sum('max_score');
            } elseif ($status === 'assessed') {
                $byItemNo = [];
                foreach ($items as $c) {
                    $byItemNo[$c->item_no] = $results[$c->id]['result'] ?? null;
                }

                foreach ($items as $c) {
                    $result = $byItemNo[$c->item_no];
                    if (!in_array($result, self::RESULTS, true)) {
                        $errors["results.{$c->id}"] = "กรุณาประเมินให้ครบ: {$name} ข้อ {$c->item_no}";
                        continue;
                    }
                    if ($result === 'na') {
                        if (!$c->allow_na) {
                            $errors["results.{$c->id}"] = "{$name} ข้อ {$c->item_no} คู่มือไม่อนุญาตให้ระบุ NA";
                            continue;
                        }
                        if ($c->na_requires_item && ($byItemNo[$c->na_requires_item] ?? null) !== 'pass') {
                            $errors["results.{$c->id}"] = "{$name} ข้อ {$c->item_no} ระบุ NA ได้เมื่อผ่านเกณฑ์ข้อ {$c->na_requires_item} เท่านั้น";
                            continue;
                        }
                    }

                    $score = $result === 'pass' ? (int) $c->max_score : 0;
                    if ($result !== 'na') {
                        $full += (int) $c->max_score;
                        $raw += $score;
                    }
                    $details[] = [
                        'criteria_id'  => $c->id,
                        'section_code' => $sectionCode,
                        'result'       => $result,
                        'score'        => $score,
                        'remark'       => $results[$c->id]['remark'] ?? null,
                    ];
                }

                if ($maxBonus > 0 && !empty($input['bonus'])) {
                    $bonus = $maxBonus;
                }
                if ($maxDeduct > 0 && !empty($input['deduct'])) {
                    $deduct = min($maxDeduct, $raw + $bonus);
                }
            }

            $sectionRows[] = [
                'section_code' => $sectionCode,
                'status'       => $status,
                'full_score'   => $full,
                'raw_score'    => $raw,
                'bonus'        => $bonus,
                'deduct'       => $deduct,
                'score'        => $raw + $bonus - $deduct,
                'remark'       => $input['remark'] ?? null,
            ];
        }

        // กรณี OPD Chronic case ต้องประเมิน Follow up อย่างน้อย 1 ครั้ง (ตามคู่มือ สปสช. 2563 หน้า 28)
        if ($auditType === 'opd' && $caseType === 'chronic') {
            $hasFollowup = collect($sectionRows)
                ->filter(fn ($r) => str_starts_with($r['section_code'], 'FOLLOWUP'))
                ->contains(fn ($r) => $r['status'] !== 'na');
            if (!$hasFollowup) {
                $errors['sections.FOLLOWUP_1.status'] = 'ผู้ป่วยนอกโรคเรื้อรัง (Chronic case) ต้องประเมิน Follow up อย่างน้อย 1 ครั้ง';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $fullScore = array_sum(array_column($sectionRows, 'full_score'));
        $sumScore = array_sum(array_column($sectionRows, 'score'));

        $minKey = ($auditType === 'opd' && $caseType) ? "opd:{$caseType}" : $auditType;
        $min = self::MIN_FULL_SCORE[$minKey] ?? self::MIN_FULL_SCORE[$auditType] ?? 0;
        if ($fullScore < $min) {
            throw ValidationException::withMessages([
                'full_score' => "คะแนนเต็มรวม {$fullScore} คะแนน ต่ำกว่าขั้นต่ำตามคู่มือ ({$min} คะแนน) — ตรวจสอบการระบุ NA",
            ]);
        }

        return [
            'details'       => $details,
            'sections'      => $sectionRows,
            'full_score'    => $fullScore,
            'sum_score'     => $sumScore,
            'percent_score' => $fullScore > 0 ? round($sumScore / $fullScore * 100, 2) : 0,
        ];
    }

    /**
     * @param array $codes [['code_type','original_code','expected_code','result','remark'], ...]
     */
    public function scoreCoding(array $codes): array
    {
        $rows = [];
        foreach ($codes as $i => $c) {
            $result = $c['result'] ?? null;
            $type = $c['code_type'] ?? null;
            if (!in_array($result, self::CODE_RESULTS, true) || !in_array($type, ['pdx', 'sdx', 'proc'], true)) {
                throw ValidationException::withMessages([
                    "codes.{$i}" => 'กรุณาระบุผลการตรวจรหัสให้ครบทุกแถว',
                ]);
            }
            $rows[] = [
                'code_type'     => $type,
                'original_code' => strtoupper(trim($c['original_code'] ?? '')) ?: null,
                'expected_code' => strtoupper(trim($c['expected_code'] ?? '')) ?: null,
                'result'        => $result,
                'remark'        => $c['remark'] ?? null,
            ];
        }

        $total = count($rows);
        $correct = count(array_filter($rows, fn ($r) => $r['result'] === 'correct'));

        return [
            'codes'        => $rows,
            'code_total'   => $total,
            'code_correct' => $correct,
            'code_percent' => $total > 0 ? round($correct / $total * 100, 2) : null,
        ];
    }
}
