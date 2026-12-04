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
    public const RESULTS = ['pass', 'fail', 'missing', 'na'];
    public const CODE_RESULTS = ['correct', 'wrong', 'under', 'over'];

    /**
     * @param Collection<MraCriteria> $criteria เกณฑ์ที่ active ของ audit_type นั้น
     * @param array $results [criteria_id => ['result' => ..., 'remark' => ...]]
     * @return array{details: array, full_score: int, sum_score: int, percent_score: float}
     */
    public function scoreCompleteness(Collection $criteria, array $results): array
    {
        $details = [];
        $errors = [];

        foreach ($criteria->groupBy('section_code') as $sectionCode => $items) {
            $sectionResults = [];
            foreach ($items as $c) {
                $result = $results[$c->id]['result'] ?? null;
                if (!in_array($result, self::RESULTS, true)) {
                    $errors["results.{$c->id}"] = "กรุณาประเมินให้ครบ: {$c->section_name} ข้อ {$c->item_no}";
                    continue;
                }
                $sectionResults[] = $result;
                $details[] = [
                    'criteria_id'  => $c->id,
                    'section_code' => $sectionCode,
                    'result'       => $result,
                    'score'        => $result === 'pass' ? (int) $c->max_score : 0,
                    'remark'       => $results[$c->id]['remark'] ?? null,
                ];
            }

            $first = $items->first();
            $allNa = $sectionResults && count(array_filter($sectionResults, fn ($r) => $r !== 'na')) === 0;
            if ($first->is_required_all && $allNa) {
                $errors["section.{$sectionCode}"] = "เรื่อง \"{$first->section_name}\" บังคับประเมินทุกราย ห้ามเป็น NA ทั้งเรื่อง";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        // คะแนนเต็ม = ผลรวม max_score ของเรื่องที่ไม่ใช่ NA ทั้งเรื่อง
        // ข้อที่เป็น NA ภายในเรื่องที่ประเมิน ไม่นำมาคิดคะแนนเต็มเช่นกัน
        $full = 0;
        $sum = 0;
        $maxById = $criteria->pluck('max_score', 'id');
        foreach ($details as $d) {
            if ($d['result'] === 'na') {
                continue;
            }
            $full += (int) $maxById[$d['criteria_id']];
            $sum += $d['score'];
        }

        return [
            'details'       => $details,
            'full_score'    => $full,
            'sum_score'     => $sum,
            'percent_score' => $full > 0 ? round($sum / $full * 100, 2) : 0,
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
