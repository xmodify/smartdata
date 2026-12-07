<?php

namespace App\Services\Kpi;

use App\Models\KpiItem;
use App\Services\MophAlertService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * แจ้งเตือนตัวชี้วัดค้างส่งไปยังผู้รับผิดชอบผ่าน MOPH Alert (รวม 1 ข้อความต่อคน)
 */
class KpiAlertService
{
    /** วันที่ของเดือนที่ส่งแจ้งเตือนอัตโนมัติ: 1=เปิดรอบ, 8=ใกล้ครบกำหนด, 11=เกินกำหนด */
    public const SCHEDULE_DAYS = [
        1 => 'open',
        8 => 'upcoming',
        11 => 'overdue',
    ];

    private const MAX_LINES_PER_MESSAGE = 15;

    /**
     * รวบรวมรายการค้างส่งแยกตามผู้รับผิดชอบ (เฉพาะผู้ใช้ที่ยังใช้งานอยู่)
     *
     * @return array{
     *     by_user: Collection<int, array{user:\App\Models\User, cid:string, entries:array<int, array{item:KpiItem, missing:array<int, Carbon>, overdue:bool}>}>,
     *     items_with_users: int,
     *     unassigned_items: int
     * }
     */
    public function pendingByUser(?int $budgetYear = null, ?KpiItem $onlyItem = null): array
    {
        if ($onlyItem) {
            $onlyItem->loadMissing(['template', 'users', 'results']);
            $items = $onlyItem->active === 'Y' ? collect([$onlyItem]) : collect();
        } else {
            $current = KpiService::currentYear();
            $years = $budgetYear !== null ? [$budgetYear] : [$current - 1, $current];
            $items = KpiItem::with(['template', 'users', 'results'])
                ->where('active', 'Y')
                ->whereIn('budget_year', $years)
                ->orderBy('budget_year')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $byUser = [];
        $itemsWithUsers = 0;
        $unassignedItems = 0;

        foreach ($items as $item) {
            if (!$item->template) {
                continue;
            }
            $done = $item->results->map(fn ($r) => $r->period->format('Y-m-d'))->all();
            $missing = array_values(array_filter(
                KpiService::duePeriods($item->budget_year, $item->template->frequency),
                fn (Carbon $p) => !in_array($p->format('Y-m-d'), $done, true)
            ));
            if (!$missing) {
                continue;
            }

            $activeUsers = $item->users->filter(fn ($u) => ($u->active ?? 'Y') === 'Y');
            if ($activeUsers->isEmpty()) {
                $unassignedItems++;
                continue;
            }

            $itemsWithUsers++;
            $overdue = collect($missing)->contains(
                fn (Carbon $p) => KpiService::deadline($p, $item->template->frequency)->lt(today())
            );

            foreach ($activeUsers as $user) {
                if (!isset($byUser[$user->id])) {
                    $byUser[$user->id] = [
                        'user' => $user,
                        'cid' => trim((string) $user->username),
                        'entries' => [],
                    ];
                }
                $byUser[$user->id]['entries'][] = [
                    'item' => $item,
                    'missing' => $missing,
                    'overdue' => $overdue,
                ];
            }
        }

        return [
            'by_user' => collect(array_values($byUser)),
            'items_with_users' => $itemsWithUsers,
            'unassigned_items' => $unassignedItems,
        ];
    }

    /**
     * ส่งแจ้งเตือนค้างส่งผ่าน MOPH Alert รายบุคคล (รวมหลายตัวชี้วัดเป็น 1 ข้อความต่อคน)
     *
     * @return array{recipients:int, sent:int, failed:int, skipped_no_cid:int, skipped_already_sent:int, items_count:int, unassigned_items:int}
     */
    public function notifyPending(?int $budgetYear = null, ?KpiItem $onlyItem = null, string $mode = 'manual', bool $force = false): array
    {
        $pending = $this->pendingByUser($budgetYear, $onlyItem);
        $summary = [
            'recipients' => $pending['by_user']->count(),
            'sent' => 0,
            'failed' => 0,
            'skipped_no_cid' => 0,
            'skipped_already_sent' => 0,
            'items_count' => $pending['items_with_users'],
            'unassigned_items' => $pending['unassigned_items'],
        ];

        $todayKey = today()->format('Y-m-d');

        foreach ($pending['by_user'] as $row) {
            $user = $row['user'];
            $cid = $row['cid'];

            if (!preg_match('/^\d{13}$/', $cid)) {
                $summary['skipped_no_cid']++;
                continue;
            }

            $dedupeKey = "kpi_alert_sent:{$todayKey}:{$user->id}";
            if ($mode !== 'manual' && !$force && Cache::has($dedupeKey)) {
                $summary['skipped_already_sent']++;
                continue;
            }

            [$title, $text, $html] = $this->buildMessage($row['entries'], $mode);
            $result = MophAlertService::sendFreeForm($cid, $title, $text, $html);

            if ($result !== false) {
                $summary['sent']++;
                if ($mode !== 'manual') {
                    Cache::put($dedupeKey, true, now()->addHours(24));
                }
            } else {
                $summary['failed']++;
                Log::warning('Smart KPI MOPH Alert failed', [
                    'user_id' => $user->id,
                    'mode' => $mode,
                    'entries' => count($row['entries']),
                ]);
            }
        }

        return $summary;
    }

    /**
     * รันตามตารางเวลา (วันที่ 1, 8, 11 ของเดือน) หรือบังคับรันเมื่อ $force = true
     */
    public function runScheduled(bool $force = false, ?int $budgetYear = null): array
    {
        $day = today()->day;
        $mode = self::SCHEDULE_DAYS[$day] ?? null;

        if (!$mode && !$force) {
            return ['ran' => false, 'reason' => 'not_schedule_day', 'day' => $day];
        }

        $effectiveMode = $mode ?? 'manual';

        return ['ran' => true, 'mode' => $effectiveMode] + $this->notifyPending($budgetYear, null, $effectiveMode, $force);
    }

    /**
     * สร้างหัวข้อ ข้อความธรรมดา และ HTML สำหรับ MOPH Alert (ไม่ใส่ข้อมูลส่วนบุคคล/CID)
     *
     * @param  array<int, array{item:KpiItem, missing:array<int, Carbon>, overdue:bool}>  $entries
     * @return array{0:string, 1:string, 2:string}
     */
    private function buildMessage(array $entries, string $mode): array
    {
        $count = count($entries);
        $title = match ($mode) {
            'open' => 'Smart KPI: เปิดรอบบันทึกผลตัวชี้วัด',
            'upcoming' => 'Smart KPI: ใกล้ครบกำหนดส่งผลตัวชี้วัด (วันที่ ' . KpiService::DUE_DAY . ')',
            'overdue' => 'Smart KPI: แจ้งเตือนตัวชี้วัดเกินกำหนดส่งผล',
            default => 'Smart KPI: แจ้งเตือนตัวชี้วัดค้างส่งผล',
        };

        $intro = match ($mode) {
            'open' => "มีตัวชี้วัดที่ถึงรอบบันทึกผลแล้ว {$count} รายการ (กำหนดส่งภายในวันที่ " . KpiService::DUE_DAY . ')',
            'upcoming' => "คุณมีตัวชี้วัดที่รอส่งผล {$count} รายการ กรุณาบันทึกภายในวันที่ " . KpiService::DUE_DAY,
            'overdue' => "คุณมีตัวชี้วัดที่ค้างส่งผล {$count} รายการ กรุณาบันทึกผลโดยเร็ว",
            default => "คุณมีตัวชี้วัดที่ค้างส่งผล {$count} รายการ กรุณาเข้าบันทึกผลในระบบ SmartData",
        };

        $lines = [];
        foreach (array_slice($entries, 0, self::MAX_LINES_PER_MESSAGE) as $idx => $entry) {
            $item = $entry['item'];
            $periods = collect($entry['missing'])
                ->map(fn (Carbon $p) => KpiService::periodLabel($p, $item->template->frequency))
                ->implode(', ');
            $tag = $entry['overdue'] ? ' [เกินกำหนด]' : '';
            $lines[] = ($idx + 1) . '. ' . $item->template->name . " ({$periods}){$tag}";
        }
        if ($count > self::MAX_LINES_PER_MESSAGE) {
            $lines[] = '...และอีก ' . ($count - self::MAX_LINES_PER_MESSAGE) . ' รายการ';
        }

        $url = route('kpi.mine');
        $text = $intro . "\n" . implode("\n", $lines) . "\n\nบันทึกผลได้ที่: {$url}";

        $htmlItems = implode('', array_map(
            fn (string $line) => '<li style="margin-bottom:4px;">' . e(preg_replace('/^\d+\.\s*/', '', $line)) . '</li>',
            $lines
        ));
        $html = '<div style="font-family:sans-serif;line-height:1.6;">'
            . '<h4 style="margin:0 0 8px 0;color:#0e7490;">' . e($title) . '</h4>'
            . '<p style="margin:0 0 8px 0;">' . e($intro) . '</p>'
            . '<ol style="margin:0 0 10px 18px;padding:0;">' . $htmlItems . '</ol>'
            . '<p style="margin:0;">บันทึกผลได้ที่: <a href="' . e($url) . '">' . e($url) . '</a></p>'
            . '</div>';

        return [$title, $text, $html];
    }
}
