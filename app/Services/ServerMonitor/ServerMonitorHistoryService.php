<?php

namespace App\Services\ServerMonitor;

use App\Models\ServerAlert;
use App\Models\ServerDiskDaily;
use App\Models\ServerHost;
use App\Models\ServerMetricDaily;
use App\Models\ServerMetricHourly;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * สถิติย้อนหลังของ Server Monitor
 * - รายนาที: ring buffer ใน Cache (60 จุด) สำหรับกราฟ 15/30/60 นาที (ไม่ลง DB)
 * - รายชั่วโมง: server_metric_hourly (สะสม sum/max ทุกรอบปกติ)
 * - รายวัน: server_metric_daily (รวมจากรายชั่วโมงวันละครั้ง) — รายเดือน/ปีงบคำนวณจากรายวันตอน query
 * - Disk แยก mount: server_disk_daily (อัปเดตชั่วโมงละครั้ง) + คาดการณ์วันเต็ม
 * รายละเอียด: docs/server_monitor/design.md
 */
class ServerMonitorHistoryService
{
    public const MINUTE_BUFFER_SIZE = 60;
    public const FORECAST_LOOKBACK_DAYS = 30;
    public const FORECAST_MIN_POINTS = 7;

    private const THAI_MONTHS = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    private const SKIP_FS_TYPES = ['tmpfs', 'devtmpfs', 'overlay', 'squashfs', 'proc', 'sysfs', 'cgroup', 'cgroup2', 'autofs', 'efivarfs'];
    private const SKIP_MOUNT_PREFIXES = ['/snap', '/run', '/sys', '/proc', '/dev/'];

    // ------------------------------------------------------------------
    // บันทึกข้อมูล (เรียกจาก ServerMonitorService::ingest รอบปกติ)
    // ------------------------------------------------------------------

    public function pushMinutePoint(ServerHost $host, Carbon $at, array $m): void
    {
        $key = "srv_mon_min_buf_{$host->id}";
        $buf = Cache::get($key, []);
        if (!is_array($buf)) {
            $buf = [];
        }
        $buf[] = [
            't' => $at->toIso8601String(),
            'label' => $at->format('H:i'),
            'cpu' => $m['cpu'],
            'mem' => $m['mem'],
            'disk' => $m['disk'],
            'load' => $m['load'],
            'rx' => $m['rx'],
            'tx' => $m['tx'],
            'io' => $m['io_busy'] ?? null,
            'io_read' => $m['io_read'] ?? null,
            'io_write' => $m['io_write'] ?? null,
        ];
        if (count($buf) > self::MINUTE_BUFFER_SIZE) {
            $buf = array_slice($buf, -self::MINUTE_BUFFER_SIZE);
        }
        Cache::put($key, $buf, now()->addHours(2));
    }

    /**
     * จุดรายนาทีย้อนหลัง N นาที (null = Cache ว่าง เช่นหลัง optimize:clear → ให้ผู้เรียก fallback ไป snapshots)
     */
    public function minutePoints(ServerHost $host, int $minutes): ?array
    {
        $buf = Cache::get("srv_mon_min_buf_{$host->id}");
        if (!is_array($buf) || empty($buf)) {
            return null;
        }
        $since = now()->subMinutes($minutes);

        return array_values(array_filter($buf, function ($p) use ($since) {
            try {
                return Carbon::parse($p['t'])->gte($since);
            } catch (\Throwable $e) {
                return false;
            }
        }));
    }

    /**
     * สะสมค่าลงแถวชั่วโมงปัจจุบัน (อ่าน-แล้ว-อัปเดต ใช้ได้ทั้ง MySQL และ sqlite)
     */
    public function recordHourly(ServerHost $host, Carbon $now, array $m): void
    {
        $hourAt = $now->copy()->startOfHour()->format('Y-m-d H:i:s');
        $row = ServerMetricHourly::where('host_id', $host->id)->where('hour_at', $hourAt)->first();

        if (!$row) {
            try {
                ServerMetricHourly::create([
                    'host_id' => $host->id,
                    'hour_at' => $hourAt,
                    'samples' => 1,
                    'cpu_sum' => $m['cpu'],
                    'cpu_max' => $m['cpu'],
                    'mem_sum' => $m['mem'],
                    'mem_max' => $m['mem'],
                    'disk_max' => $m['disk'],
                    'load_sum' => $m['load'],
                    'load_max' => $m['load'],
                    'rx_sum' => $m['rx'],
                    'rx_max' => $m['rx'],
                    'tx_sum' => $m['tx'],
                    'tx_max' => $m['tx'],
                    'temp_max' => $m['temp'],
                    'io_busy_sum' => $m['io_busy'] ?? null,
                    'io_busy_max' => $m['io_busy'] ?? null,
                    'io_read_sum' => $m['io_read'] ?? null,
                    'io_read_max' => $m['io_read'] ?? null,
                    'io_write_sum' => $m['io_write'] ?? null,
                    'io_write_max' => $m['io_write'] ?? null,
                ]);

                return;
            } catch (QueryException $e) {
                // ชน unique (ส่งพร้อมกัน 2 รอบ) → อ่านแถวที่เพิ่งสร้างแล้วอัปเดตต่อ
                $row = ServerMetricHourly::where('host_id', $host->id)->where('hour_at', $hourAt)->first();
                if (!$row) {
                    throw $e;
                }
            }
        }

        $row->fill([
            'samples' => $row->samples + 1,
            'cpu_sum' => $row->cpu_sum + $m['cpu'],
            'cpu_max' => max($row->cpu_max, $m['cpu']),
            'mem_sum' => $row->mem_sum + $m['mem'],
            'mem_max' => max($row->mem_max, $m['mem']),
            'disk_max' => max($row->disk_max, $m['disk']),
            'load_sum' => $this->addNullable($row->load_sum, $m['load']),
            'load_max' => $this->maxNullable($row->load_max, $m['load']),
            'rx_sum' => $this->addNullable($row->rx_sum, $m['rx']),
            'rx_max' => $this->maxNullable($row->rx_max, $m['rx']),
            'tx_sum' => $this->addNullable($row->tx_sum, $m['tx']),
            'tx_max' => $this->maxNullable($row->tx_max, $m['tx']),
            'temp_max' => $this->maxNullable($row->temp_max, $m['temp']),
            'io_busy_sum' => $this->addNullable($row->io_busy_sum, $m['io_busy'] ?? null),
            'io_busy_max' => $this->maxNullable($row->io_busy_max, $m['io_busy'] ?? null),
            'io_read_sum' => $this->addNullable($row->io_read_sum, $m['io_read'] ?? null),
            'io_read_max' => $this->maxNullable($row->io_read_max, $m['io_read'] ?? null),
            'io_write_sum' => $this->addNullable($row->io_write_sum, $m['io_write'] ?? null),
            'io_write_max' => $this->maxNullable($row->io_write_max, $m['io_write'] ?? null),
        ])->save();
    }

    /**
     * Disk แยก mount — เขียนชั่วโมงละครั้งต่อเครื่อง (Disk เปลี่ยนช้า)
     *
     * @param array $disks รายการจาก payload (mount, fs_type, device, used_gb, total_gb, used_percent)
     * @param array|null $fallback ใช้เมื่อ Agent ไม่ส่ง disks: ['mount','used_gb','total_gb','used_percent']
     */
    public function recordDisks(ServerHost $host, Carbon $now, array $disks, ?array $fallback = null, bool $force = false): void
    {
        $lockKey = "srv_mon_disk_daily_{$host->id}_" . $now->format('YmdH');
        if (!$force && !Cache::add($lockKey, 1, now()->addHours(2))) {
            return;
        }

        $items = [];
        foreach ($disks as $d) {
            if (!is_array($d)) {
                continue;
            }
            $mount = trim((string) ($d['mount'] ?? ''));
            $total = (float) ($d['total_gb'] ?? 0);
            if ($mount === '' || $total <= 0 || $this->shouldSkipMount($mount, (string) ($d['fs_type'] ?? ''), (string) ($d['device'] ?? ''))) {
                continue;
            }
            $items[] = [
                'mount' => mb_substr($mount, 0, 120),
                'total_gb' => round($total, 2),
                'used_gb' => round(max(0, (float) ($d['used_gb'] ?? 0)), 2),
                'used_percent' => round(max(0, min(100, (float) ($d['used_percent'] ?? 0))), 2),
            ];
            if (count($items) >= 30) {
                break;
            }
        }

        if (empty($items) && $fallback && (float) ($fallback['total_gb'] ?? 0) > 0) {
            $items[] = [
                'mount' => mb_substr((string) ($fallback['mount'] ?? '/'), 0, 120),
                'total_gb' => round((float) $fallback['total_gb'], 2),
                'used_gb' => round(max(0, (float) ($fallback['used_gb'] ?? 0)), 2),
                'used_percent' => round(max(0, min(100, (float) ($fallback['used_percent'] ?? 0))), 2),
            ];
        }

        $day = $now->toDateString();
        foreach ($items as $it) {
            $row = ServerDiskDaily::where('host_id', $host->id)->where('day', $day)->where('mount', $it['mount'])->first();
            if ($row) {
                $row->fill([
                    'total_gb' => $it['total_gb'],
                    'used_gb_last' => $it['used_gb'],
                    'used_gb_max' => max($row->used_gb_max, $it['used_gb']),
                    'used_percent_last' => $it['used_percent'],
                ])->save();
            } else {
                ServerDiskDaily::create([
                    'host_id' => $host->id,
                    'day' => $day,
                    'mount' => $it['mount'],
                    'total_gb' => $it['total_gb'],
                    'used_gb_last' => $it['used_gb'],
                    'used_gb_max' => $it['used_gb'],
                    'used_percent_last' => $it['used_percent'],
                ]);
            }
        }
    }

    // ------------------------------------------------------------------
    // รวมรายวัน + ลบข้อมูลเก่า (เรียกจาก checkOfflineHostsAndPrune วันละครั้ง)
    // ------------------------------------------------------------------

    /**
     * คำนวณสรุปรายวันจากรายชั่วโมง (ไม่บันทึก) — key = "{host_id}|{Y-m-d}"
     */
    public function computeDays(?array $hostIds, string $fromDay, string $toDay): Collection
    {
        $q = ServerMetricHourly::query()
            ->where('hour_at', '>=', "{$fromDay} 00:00:00")
            ->where('hour_at', '<=', "{$toDay} 23:59:59")
            ->orderBy('host_id')
            ->orderBy('hour_at');
        if ($hostIds !== null) {
            $q->whereIn('host_id', $hostIds);
        }
        $rows = $q->get();
        if ($rows->isEmpty()) {
            return collect();
        }

        $ids = $rows->pluck('host_id')->unique()->values()->all();
        $firstHour = ServerMetricHourly::whereIn('host_id', $ids)
            ->groupBy('host_id')
            ->select('host_id', DB::raw('MIN(hour_at) as first_hour'))
            ->pluck('first_hour', 'host_id');

        $alertCounts = [];
        ServerAlert::whereIn('host_id', $ids)
            ->where('first_triggered_at', '>=', "{$fromDay} 00:00:00")
            ->where('first_triggered_at', '<=', "{$toDay} 23:59:59")
            ->get(['host_id', 'first_triggered_at'])
            ->each(function ($a) use (&$alertCounts) {
                $k = $a->host_id . '|' . $a->first_triggered_at->toDateString();
                $alertCounts[$k] = ($alertCounts[$k] ?? 0) + 1;
            });

        $out = collect();
        foreach ($rows->groupBy(fn ($r) => $r->host_id . '|' . substr((string) $r->hour_at, 0, 10)) as $key => $hours) {
            [$hostId, $day] = explode('|', $key);
            $agg = $this->aggregateHours($hours);
            $agg['host_id'] = (int) $hostId;
            $agg['day'] = $day;
            $agg['expected_minutes'] = max($agg['online_minutes'], $this->expectedMinutes($day, $firstHour[$hostId] ?? null));
            $agg['alert_count'] = $alertCounts[$key] ?? 0;
            $out->put($key, $agg);
        }

        return $out;
    }

    /**
     * รวมรายชั่วโมงที่ยังไม่ได้สรุปเป็นรายวัน ถึงเมื่อวาน (รันซ้ำได้ — updateOrCreate)
     */
    public function rollupDaily(): int
    {
        $firstHourly = ServerMetricHourly::min('hour_at');
        if (!$firstHourly) {
            return 0;
        }
        $yesterday = now()->subDay()->toDateString();
        $lastDaily = ServerMetricDaily::max('day');
        $from = $lastDaily ? substr((string) $lastDaily, 0, 10) : substr((string) $firstHourly, 0, 10);
        $from = max($from, substr((string) $firstHourly, 0, 10));
        if ($from > $yesterday) {
            return 0;
        }

        $count = 0;
        $cursor = Carbon::parse($from);
        $end = Carbon::parse($yesterday);
        while ($cursor->lte($end)) {
            $chunkEnd = $cursor->copy()->addDays(30)->min($end);
            foreach ($this->computeDays(null, $cursor->toDateString(), $chunkEnd->toDateString()) as $agg) {
                ServerMetricDaily::updateOrCreate(
                    ['host_id' => $agg['host_id'], 'day' => $agg['day']],
                    collect($agg)->except(['host_id', 'day'])->all()
                );
                $count++;
            }
            $cursor = $chunkEnd->copy()->addDay();
        }

        return $count;
    }

    public function prune(array $settings): int
    {
        $hourlyDays = max(30, (int) ($settings['hourly_retention_days'] ?? 400));
        $dailyDays = max(90, (int) ($settings['daily_retention_days'] ?? 1095));

        $pruned = ServerMetricHourly::where('hour_at', '<', now()->subDays($hourlyDays)->startOfDay()->format('Y-m-d H:i:s'))->delete();
        $dailyCut = now()->subDays($dailyDays)->toDateString();
        $pruned += ServerMetricDaily::where('day', '<', $dailyCut)->delete();
        $pruned += ServerDiskDaily::where('day', '<', $dailyCut)->delete();

        return $pruned;
    }

    // ------------------------------------------------------------------
    // คาดการณ์ Disk เต็ม
    // ------------------------------------------------------------------

    /**
     * ต่อ mount: ขนาด, ใช้ล่าสุด, โต GB/วัน (regression 30 วันล่าสุด, ตัดช่วงก่อนขยาย Disk) และอีกกี่วันเต็ม
     */
    public function diskForecast(ServerHost $host): array
    {
        $rows = ServerDiskDaily::where('host_id', $host->id)
            ->where('day', '>=', now()->subDays(self::FORECAST_LOOKBACK_DAYS)->toDateString())
            ->orderBy('day')
            ->get(['day', 'mount', 'total_gb', 'used_gb_last', 'used_percent_last']);

        $out = [];
        foreach ($rows->groupBy('mount') as $mount => $list) {
            $list = $list->values();
            $latest = $list->last();
            // เริ่มนับใหม่ตั้งแต่วันที่ขนาด Disk เปลี่ยน (ขยาย/เปลี่ยน Disk)
            $tol = max(1.0, $latest->total_gb * 0.01);
            $startIdx = 0;
            for ($i = $list->count() - 1; $i >= 0; $i--) {
                if (abs($list[$i]->total_gb - $latest->total_gb) > $tol) {
                    $startIdx = $i + 1;
                    break;
                }
            }
            $series = $list->slice($startIdx)->values();

            $growth = null;
            $daysLeft = null;
            if ($series->count() >= self::FORECAST_MIN_POINTS) {
                $origin = Carbon::parse($series->first()->day);
                $xs = $series->map(fn ($r) => (float) $origin->diffInDays(Carbon::parse($r->day)))->all();
                $ys = $series->map(fn ($r) => (float) $r->used_gb_last)->all();
                $growth = $this->slope($xs, $ys);
                if ($growth !== null && $growth > 0.01) {
                    $daysLeft = (int) floor(max(0, $latest->total_gb - $latest->used_gb_last) / $growth);
                }
            }

            $out[] = [
                'mount' => (string) $mount,
                'total_gb' => round($latest->total_gb, 1),
                'used_gb' => round($latest->used_gb_last, 1),
                'used_percent' => round($latest->used_percent_last, 1),
                'growth_gb_per_day' => $growth !== null ? round($growth, 2) : null,
                'days_left' => $daysLeft,
                'points' => $series->count(),
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------
    // ปีงบประมาณ
    // ------------------------------------------------------------------

    public function currentFiscalYear(): int
    {
        return $this->fiscalYearOf(now()->toDateString());
    }

    public function fiscalYearOf(string $date): int
    {
        if ($this->hasBudgetYearTable()) {
            $by = DB::table('budget_year')
                ->where('DATE_BEGIN', '<=', $date)
                ->where('DATE_END', '>=', $date)
                ->value('LEAVE_YEAR_ID');
            if ($by) {
                return (int) $by;
            }
        }
        $c = Carbon::parse($date);

        return $c->month >= 10 ? $c->year + 544 : $c->year + 543;
    }

    /**
     * @return array{0:string,1:string} [Y-m-d เริ่ม, Y-m-d สิ้นสุด]
     */
    public function fiscalRange(int $by): array
    {
        if ($this->hasBudgetYearTable()) {
            $row = DB::table('budget_year')->where('LEAVE_YEAR_ID', $by)->first(['DATE_BEGIN', 'DATE_END']);
            if ($row && $row->DATE_BEGIN && $row->DATE_END) {
                return [substr((string) $row->DATE_BEGIN, 0, 10), substr((string) $row->DATE_END, 0, 10)];
            }
        }
        $ce = $by - 543;

        return [($ce - 1) . '-10-01', "{$ce}-09-30"];
    }

    /**
     * ปีงบที่มีข้อมูลของเครื่องนี้ (ใหม่ → เก่า) อย่างน้อยมีปีงบปัจจุบัน
     */
    public function availableFiscalYears(ServerHost $host): array
    {
        $current = $this->currentFiscalYear();
        $first = ServerMetricDaily::where('host_id', $host->id)->min('day')
            ?? ServerMetricHourly::where('host_id', $host->id)->min('hour_at');
        $oldest = $first ? $this->fiscalYearOf(substr((string) $first, 0, 10)) : $current;

        return range($current, min($current, $oldest));
    }

    // ------------------------------------------------------------------
    // สรุปสำหรับแท็บ "ย้อนหลัง" (ปีงบ → เดือน → วัน)
    // ------------------------------------------------------------------

    public function todaySummary(ServerHost $host): ?array
    {
        $today = now()->toDateString();
        $agg = $this->computeDays([$host->id], $today, $today)->first();
        if (!$agg) {
            return null;
        }

        return [
            'cpu_avg' => $agg['cpu_avg'],
            'cpu_max' => $agg['cpu_max'],
            'cpu_max_at' => $agg['cpu_max_at'] ? substr($agg['cpu_max_at'], 11, 5) : null,
            'mem_avg' => $agg['mem_avg'],
            'mem_max' => $agg['mem_max'],
            'mem_max_at' => $agg['mem_max_at'] ? substr($agg['mem_max_at'], 11, 5) : null,
            'uptime_percent' => $this->uptimePercent($agg['online_minutes'], $agg['expected_minutes']),
            'io_busy_avg' => $agg['io_busy_avg'],
            'io_busy_max' => $agg['io_busy_max'],
        ];
    }

    public function summary(ServerHost $host, string $level, array $params): array
    {
        $today = now()->toDateString();

        if ($level === 'day') {
            $date = $this->validDate($params['date'] ?? null) ?? $today;
            return $this->daySummary($host, $date);
        }

        if ($level === 'month') {
            $ym = preg_match('/^\d{4}-\d{2}$/', (string) ($params['ym'] ?? '')) ? $params['ym'] : now()->format('Y-m');
            $start = "{$ym}-01";
            $end = Carbon::parse($start)->endOfMonth()->toDateString();
            $days = $this->dailyRows($host, $start, min($end, $today));

            $rows = [];
            for ($d = Carbon::parse($start); $d->toDateString() <= min($end, $today); $d->addDay()) {
                $key = $d->toDateString();
                $rows[] = $this->formatRow($days[$key] ?? null, [
                    'key' => $key,
                    'label' => DateThai($key),
                    'sort' => $key,
                    'drill' => ['level' => 'day', 'date' => $key],
                ]);
            }

            $by = $this->fiscalYearOf($start);

            return [
                'level' => 'month',
                'title' => 'รายวัน · ' . $this->thaiMonth($ym),
                'period_label' => $this->thaiMonth($ym),
                'breadcrumb' => [
                    ['label' => "ปีงบ {$by}", 'level' => 'year', 'by' => $by],
                    ['label' => $this->thaiMonth($ym), 'level' => 'month', 'ym' => $ym],
                ],
                'selected' => ['by' => $by, 'ym' => $ym, 'date' => null],
                'unit_label' => 'วันที่',
                'rows' => $rows,
                'cards' => $this->cards($host, array_values($days), $start, min($end, $today)),
                'disks' => $this->diskTable($host, $start, min($end, $today)),
                'alerts' => [],
            ];
        }

        // year (ปีงบ)
        $by = (int) ($params['by'] ?? 0) ?: $this->currentFiscalYear();
        [$start, $end] = $this->fiscalRange($by);
        $days = $this->dailyRows($host, $start, min($end, $today));

        $byMonth = [];
        foreach ($days as $day => $agg) {
            $byMonth[substr($day, 0, 7)][] = $agg;
        }

        $rows = [];
        for ($m = Carbon::parse($start)->startOfMonth(); $m->toDateString() <= $end; $m->addMonth()) {
            $ym = $m->format('Y-m');
            $rows[] = $this->formatRow(
                isset($byMonth[$ym]) ? $this->mergeAggregates($byMonth[$ym]) : null,
                [
                    'key' => $ym,
                    'label' => $this->thaiMonth($ym),
                    'sort' => $ym,
                    'drill' => $ym <= substr($today, 0, 7) ? ['level' => 'month', 'ym' => $ym] : null,
                ]
            );
        }

        return [
            'level' => 'year',
            'title' => "รายเดือน · ปีงบประมาณ {$by}",
            'period_label' => "ปีงบประมาณ {$by}",
            'breadcrumb' => [['label' => "ปีงบ {$by}", 'level' => 'year', 'by' => $by]],
            'selected' => ['by' => $by, 'ym' => null, 'date' => null],
            'unit_label' => 'เดือน',
            'rows' => $rows,
            'cards' => $this->cards($host, array_values($days), $start, min($end, $today)),
            'disks' => $this->diskTable($host, $start, min($end, $today)),
            'alerts' => [],
        ];
    }

    protected function daySummary(ServerHost $host, string $date): array
    {
        $hours = ServerMetricHourly::where('host_id', $host->id)
            ->where('hour_at', '>=', "{$date} 00:00:00")
            ->where('hour_at', '<=', "{$date} 23:59:59")
            ->orderBy('hour_at')
            ->get()
            ->keyBy(fn ($h) => substr((string) $h->hour_at, 11, 2));

        $isToday = $date === now()->toDateString();
        $lastHour = $isToday ? (int) now()->format('G') : 23;
        $rows = [];
        for ($h = 0; $h <= $lastHour; $h++) {
            $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $row = $hours->get($hh);
            $agg = null;
            if ($row) {
                $agg = $this->aggregateHours(collect([$row]));
                $agg['expected_minutes'] = ($isToday && $h === $lastHour) ? max(1, (int) now()->format('i') + 1) : 60;
                $agg['alert_count'] = 0;
            }
            $rows[] = $this->formatRow($agg, [
                'key' => "{$date} {$hh}:00",
                'label' => "{$hh}:00–{$hh}:59",
                'sort' => "{$date} {$hh}:00",
                'drill' => null,
            ]);
        }

        $dayAgg = $this->computeDays([$host->id], $date, $date)->first();
        $daily = $dayAgg ? [$dayAgg] : [];

        $alerts = ServerAlert::where('host_id', $host->id)
            ->where('first_triggered_at', '<=', "{$date} 23:59:59")
            ->where(function ($q) use ($date) {
                $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', "{$date} 00:00:00");
            })
            ->where('first_triggered_at', '>=', Carbon::parse($date)->subDays(30)->toDateString())
            ->orderBy('first_triggered_at')
            ->limit(100)
            ->get()
            ->map(fn ($a) => [
                'severity' => $a->severity,
                'status' => $a->status,
                'title' => $a->title,
                'first_triggered_at' => $a->first_triggered_at?->format('Y-m-d H:i:s'),
                'resolved_at' => $a->resolved_at?->format('Y-m-d H:i:s'),
            ])
            ->all();

        // นับ Alert ที่เริ่มในแต่ละชั่วโมงของวันนั้น
        foreach ($rows as &$r) {
            if ($r['has_data']) {
                $prefix = substr($r['key'], 0, 13); // "Y-m-d HH"
                $r['alert_count'] = count(array_filter($alerts, fn ($a) => str_starts_with((string) $a['first_triggered_at'], $prefix)));
            }
        }
        unset($r);

        $ym = substr($date, 0, 7);
        $by = $this->fiscalYearOf($date);

        return [
            'level' => 'day',
            'title' => 'รายชั่วโมง · ' . DateThai($date),
            'period_label' => DateThai($date),
            'breadcrumb' => [
                ['label' => "ปีงบ {$by}", 'level' => 'year', 'by' => $by],
                ['label' => $this->thaiMonth($ym), 'level' => 'month', 'ym' => $ym],
                ['label' => DateThai($date), 'level' => 'day', 'date' => $date],
            ],
            'selected' => ['by' => $by, 'ym' => $ym, 'date' => $date],
            'unit_label' => 'ชั่วโมง',
            'rows' => $rows,
            'cards' => $this->cards($host, $daily, $date, $date),
            'disks' => $this->diskTable($host, $date, $date),
            'alerts' => $alerts,
        ];
    }

    /**
     * แถวรายวันของช่วง (จาก server_metric_daily + คำนวณสดจากรายชั่วโมงสำหรับวันที่ยังไม่ได้ rollup เช่นวันนี้)
     *
     * @return array<string, array> key = Y-m-d
     */
    protected function dailyRows(ServerHost $host, string $start, string $end): array
    {
        if ($start > $end) {
            return [];
        }
        $days = [];
        ServerMetricDaily::where('host_id', $host->id)
            ->where('day', '>=', $start)
            ->where('day', '<=', $end)
            ->orderBy('day')
            ->get()
            ->each(function ($r) use (&$days) {
                $arr = $r->only([
                    'samples', 'online_minutes', 'expected_minutes', 'cpu_avg', 'cpu_max', 'cpu_max_at',
                    'mem_avg', 'mem_max', 'mem_max_at', 'disk_max', 'load_avg', 'load_max',
                    'rx_avg', 'rx_max', 'tx_avg', 'tx_max', 'temp_max', 'alert_count',
                    'io_busy_avg', 'io_busy_max', 'io_read_avg', 'io_read_max', 'io_write_avg', 'io_write_max',
                ]);
                $arr['day'] = substr((string) $r->day, 0, 10);
                $days[$arr['day']] = $arr;
            });

        $lastRolled = $days ? max(array_keys($days)) : null;
        $liveFrom = $lastRolled ? Carbon::parse($lastRolled)->addDay()->toDateString() : $start;
        $liveFrom = max($liveFrom, $start, now()->subDays(400)->toDateString());
        if ($liveFrom <= $end) {
            foreach ($this->computeDays([$host->id], $liveFrom, $end) as $agg) {
                $days[$agg['day']] = $agg;
            }
        }
        ksort($days);

        return $days;
    }

    protected function cards(ServerHost $host, array $aggs, string $start, string $end): array
    {
        $merged = $aggs ? $this->mergeAggregates($aggs) : null;
        $disks = $this->diskTable($host, $start, $end);
        $growth = null;
        foreach ($disks as $d) {
            if ($d['growth_gb'] !== null) {
                $growth = ($growth ?? 0) + $d['growth_gb'];
            }
        }
        $forecasts = array_filter(array_column($disks, 'days_left'), fn ($v) => $v !== null);

        return [
            'uptime_percent' => $merged ? $this->uptimePercent($merged['online_minutes'], $merged['expected_minutes']) : null,
            'online_minutes' => $merged['online_minutes'] ?? 0,
            'cpu_avg' => $merged['cpu_avg'] ?? null,
            'cpu_max' => $merged['cpu_max'] ?? null,
            'cpu_max_at' => $merged['cpu_max_at'] ?? null,
            'mem_avg' => $merged['mem_avg'] ?? null,
            'mem_max' => $merged['mem_max'] ?? null,
            'mem_max_at' => $merged['mem_max_at'] ?? null,
            'alert_count' => $merged['alert_count'] ?? 0,
            'io_busy_avg' => $merged['io_busy_avg'] ?? null,
            'io_busy_max' => $merged['io_busy_max'] ?? null,
            'disk_growth_gb' => $growth !== null ? round($growth, 1) : null,
            'disk_days_left' => $forecasts ? min($forecasts) : null,
        ];
    }

    /**
     * ตาราง Disk แยก mount ของช่วง: ขนาด, ใช้ต้นช่วง/ปลายช่วง, โต GB + คาดการณ์ปัจจุบัน
     */
    protected function diskTable(ServerHost $host, string $start, string $end): array
    {
        $rows = ServerDiskDaily::where('host_id', $host->id)
            ->where('day', '>=', $start)
            ->where('day', '<=', $end)
            ->orderBy('day')
            ->get(['day', 'mount', 'total_gb', 'used_gb_last', 'used_percent_last']);
        $forecast = collect($this->diskForecast($host))->keyBy('mount');

        $out = [];
        foreach ($rows->groupBy('mount') as $mount => $list) {
            $first = $list->first();
            $last = $list->last();
            $f = $forecast->get($mount);
            $out[] = [
                'mount' => (string) $mount,
                'total_gb' => round($last->total_gb, 1),
                'used_start_gb' => round($first->used_gb_last, 1),
                'used_end_gb' => round($last->used_gb_last, 1),
                'growth_gb' => $list->count() > 1 ? round($last->used_gb_last - $first->used_gb_last, 1) : null,
                'used_percent' => round($last->used_percent_last, 1),
                'growth_gb_per_day' => $f['growth_gb_per_day'] ?? null,
                'days_left' => $f['days_left'] ?? null,
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    /**
     * รวมแถวรายชั่วโมงหลายแถว → สรุปเดียว (ใช้ทั้งรายวันและรายชั่วโมงเดี่ยว)
     */
    protected function aggregateHours(Collection $hours): array
    {
        $samples = (int) $hours->sum('samples');
        $div = max(1, $samples);
        $cpuPeak = $hours->sortByDesc('cpu_max')->first();
        $memPeak = $hours->sortByDesc('mem_max')->first();
        $hasLoad = $hours->whereNotNull('load_max')->isNotEmpty();
        $hasRx = $hours->whereNotNull('rx_max')->isNotEmpty();
        $hasTx = $hours->whereNotNull('tx_max')->isNotEmpty();
        $hasTemp = $hours->whereNotNull('temp_max')->isNotEmpty();
        $hasIo = $hours->whereNotNull('io_busy_max')->isNotEmpty();
        $hasIoRw = $hours->whereNotNull('io_read_max')->isNotEmpty();
        // Disk Activity มีเฉพาะ Agent v1.3.0+ → ค่าเฉลี่ยหารด้วย samples ของชั่วโมงที่มีค่า (ไม่ให้ชั่วโมงก่อนอัปเดต Agent ดึงค่าลง)
        $ioDiv = max(1, (int) $hours->whereNotNull('io_busy_max')->sum('samples'));
        $ioRwDiv = max(1, (int) $hours->whereNotNull('io_read_max')->sum('samples'));

        return [
            'samples' => $samples,
            'online_minutes' => (int) $hours->sum(fn ($h) => min(60, (int) $h->samples)),
            'expected_minutes' => 0,
            'cpu_avg' => round($hours->sum('cpu_sum') / $div, 2),
            'cpu_max' => round((float) $hours->max('cpu_max'), 2),
            'cpu_max_at' => $cpuPeak ? (string) $cpuPeak->hour_at : null,
            'mem_avg' => round($hours->sum('mem_sum') / $div, 2),
            'mem_max' => round((float) $hours->max('mem_max'), 2),
            'mem_max_at' => $memPeak ? (string) $memPeak->hour_at : null,
            'disk_max' => round((float) $hours->max('disk_max'), 2),
            'load_avg' => $hasLoad ? round($hours->sum('load_sum') / $div, 2) : null,
            'load_max' => $hasLoad ? round((float) $hours->max('load_max'), 2) : null,
            'rx_avg' => $hasRx ? round($hours->sum('rx_sum') / $div, 2) : null,
            'rx_max' => $hasRx ? round((float) $hours->max('rx_max'), 2) : null,
            'tx_avg' => $hasTx ? round($hours->sum('tx_sum') / $div, 2) : null,
            'tx_max' => $hasTx ? round((float) $hours->max('tx_max'), 2) : null,
            'temp_max' => $hasTemp ? round((float) $hours->max('temp_max'), 2) : null,
            'io_busy_avg' => $hasIo ? round($hours->sum('io_busy_sum') / $ioDiv, 2) : null,
            'io_busy_max' => $hasIo ? round((float) $hours->max('io_busy_max'), 2) : null,
            'io_read_avg' => $hasIoRw ? round($hours->sum('io_read_sum') / $ioRwDiv, 2) : null,
            'io_read_max' => $hasIoRw ? round((float) $hours->max('io_read_max'), 2) : null,
            'io_write_avg' => $hasIoRw ? round($hours->sum('io_write_sum') / $ioRwDiv, 2) : null,
            'io_write_max' => $hasIoRw ? round((float) $hours->max('io_write_max'), 2) : null,
            'alert_count' => 0,
        ];
    }

    /**
     * รวมสรุปรายวันหลายวัน → สรุปเดียว (ค่าเฉลี่ยถ่วงน้ำหนักด้วย samples)
     */
    protected function mergeAggregates(array $aggs): array
    {
        $samples = array_sum(array_column($aggs, 'samples'));
        $div = max(1, $samples);
        // ค่าเฉลี่ยถ่วงน้ำหนักด้วย samples เฉพาะวันที่มีค่า (เช่น Disk Activity มีเฉพาะหลังอัปเดต Agent)
        $weighted = function (string $field) use ($aggs) {
            $vals = array_filter($aggs, fn ($a) => ($a[$field] ?? null) !== null);
            if (!$vals) {
                return null;
            }
            $w = max(1, array_sum(array_map(fn ($a) => (int) $a['samples'], $vals)));
            return round(array_sum(array_map(fn ($a) => (float) $a[$field] * (int) $a['samples'], $vals)) / $w, 2);
        };
        $peak = function (string $field) use ($aggs) {
            $best = null;
            foreach ($aggs as $a) {
                if ($a[$field] !== null && ($best === null || $a[$field] > $best[$field])) {
                    $best = $a;
                }
            }
            return $best;
        };
        $maxOf = function (string $field) use ($aggs) {
            $vals = array_filter(array_map(fn ($a) => $a[$field] ?? null, $aggs), fn ($v) => $v !== null);
            return $vals ? round((float) max($vals), 2) : null;
        };
        $cpuPeak = $peak('cpu_max');
        $memPeak = $peak('mem_max');

        return [
            'samples' => $samples,
            'online_minutes' => array_sum(array_column($aggs, 'online_minutes')),
            'expected_minutes' => array_sum(array_column($aggs, 'expected_minutes')),
            'cpu_avg' => $weighted('cpu_avg') ?? 0,
            'cpu_max' => $cpuPeak['cpu_max'] ?? 0,
            'cpu_max_at' => $cpuPeak['cpu_max_at'] ?? null,
            'mem_avg' => $weighted('mem_avg') ?? 0,
            'mem_max' => $memPeak['mem_max'] ?? 0,
            'mem_max_at' => $memPeak['mem_max_at'] ?? null,
            'disk_max' => $maxOf('disk_max') ?? 0,
            'load_avg' => $weighted('load_avg'),
            'load_max' => $maxOf('load_max'),
            'rx_avg' => $weighted('rx_avg'),
            'rx_max' => $maxOf('rx_max'),
            'tx_avg' => $weighted('tx_avg'),
            'tx_max' => $maxOf('tx_max'),
            'temp_max' => $maxOf('temp_max'),
            'io_busy_avg' => $weighted('io_busy_avg'),
            'io_busy_max' => $maxOf('io_busy_max'),
            'io_read_avg' => $weighted('io_read_avg'),
            'io_read_max' => $maxOf('io_read_max'),
            'io_write_avg' => $weighted('io_write_avg'),
            'io_write_max' => $maxOf('io_write_max'),
            'alert_count' => array_sum(array_column($aggs, 'alert_count')),
        ];
    }

    protected function formatRow(?array $agg, array $meta): array
    {
        if (!$agg) {
            return $meta + ['has_data' => false];
        }

        return $meta + [
            'has_data' => true,
            'cpu_avg' => (float) $agg['cpu_avg'],
            'cpu_max' => (float) $agg['cpu_max'],
            'cpu_max_at' => $agg['cpu_max_at'] ? (string) $agg['cpu_max_at'] : null,
            'mem_avg' => (float) $agg['mem_avg'],
            'mem_max' => (float) $agg['mem_max'],
            'mem_max_at' => $agg['mem_max_at'] ? (string) $agg['mem_max_at'] : null,
            'disk_max' => (float) $agg['disk_max'],
            'load_avg' => $agg['load_avg'],
            'rx_avg' => $agg['rx_avg'],
            'tx_avg' => $agg['tx_avg'],
            'io_busy_avg' => $agg['io_busy_avg'] ?? null,
            'io_busy_max' => $agg['io_busy_max'] ?? null,
            'io_read_avg' => $agg['io_read_avg'] ?? null,
            'io_write_avg' => $agg['io_write_avg'] ?? null,
            'online_minutes' => (int) $agg['online_minutes'],
            'uptime_percent' => $this->uptimePercent((int) $agg['online_minutes'], (int) ($agg['expected_minutes'] ?: 60)),
            'alert_count' => (int) $agg['alert_count'],
        ];
    }

    /**
     * นาทีที่ควร online ของวันนั้น: นับตั้งแต่ข้อมูลแรกของเครื่อง จนถึงสิ้นวัน (หรือ "ตอนนี้" ถ้าเป็นวันนี้)
     */
    protected function expectedMinutes(string $day, ?string $firstHour): int
    {
        $start = Carbon::parse("{$day} 00:00:00");
        if ($firstHour && Carbon::parse($firstHour)->gt($start)) {
            $start = Carbon::parse($firstHour);
        }
        $end = Carbon::parse("{$day} 00:00:00")->addDay();
        if ($end->gt(now())) {
            $end = now();
        }

        return max(0, (int) $start->diffInMinutes($end));
    }

    protected function uptimePercent(int $online, int $expected): ?float
    {
        if ($expected <= 0) {
            return null;
        }

        return round(min(100, $online / $expected * 100), 2);
    }

    protected function thaiMonth(string $ym): string
    {
        [$y, $m] = array_map('intval', explode('-', $ym));

        return self::THAI_MONTHS[$m] . ' ' . ($y + 543);
    }

    protected function validDate(?string $date): ?string
    {
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $date)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function shouldSkipMount(string $mount, string $fsType, string $device): bool
    {
        if (in_array(strtolower($fsType), self::SKIP_FS_TYPES, true) || str_starts_with($device, '/dev/loop')) {
            return true;
        }
        foreach (self::SKIP_MOUNT_PREFIXES as $p) {
            if (str_starts_with($mount, $p)) {
                return true;
            }
        }

        return false;
    }

    private function slope(array $xs, array $ys): ?float
    {
        $n = count($xs);
        if ($n < 2) {
            return null;
        }
        $mx = array_sum($xs) / $n;
        $my = array_sum($ys) / $n;
        $num = 0.0;
        $den = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $num += ($xs[$i] - $mx) * ($ys[$i] - $my);
            $den += ($xs[$i] - $mx) ** 2;
        }

        return $den > 0 ? $num / $den : null;
    }

    private function addNullable(?float $a, ?float $b): ?float
    {
        if ($b === null) {
            return $a;
        }

        return ($a ?? 0) + $b;
    }

    private function maxNullable(?float $a, ?float $b): ?float
    {
        if ($b === null) {
            return $a;
        }

        return $a === null ? $b : max($a, $b);
    }

    private function hasBudgetYearTable(): bool
    {
        static $has = null;
        if ($has === null) {
            try {
                $has = Schema::hasTable('budget_year');
            } catch (\Throwable $e) {
                $has = false;
            }
        }

        return $has;
    }
}
