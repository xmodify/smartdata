<?php

namespace App\Console\Commands;

use App\Services\Ai\Modules\ModuleAgentRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * สร้างเอกสารโครงสร้างตาราง (เฉพาะตารางที่ระบบใช้) ของฐานภายนอกแบบอ่านอย่างเดียว
 * → database/docs/hosxp_schemas.md, database/docs/backoffice_schemas.md
 *
 * อ่านเฉพาะ information_schema + SELECT MAX(<คอลัมน์วันที่ที่มี index>) — ไม่เขียนฐานภายนอก
 * ตั้งค่าได้ที่ config/schema_docs.php
 */
class SchemaDocsCommand extends Command
{
    protected $signature = 'schema:docs
                            {--connection= : เลือกฐานเดียว (hosxp หรือ backoffice) ค่าเริ่มต้น = ทุกฐานใน config}
                            {--no-stats : ไม่นับแถว/ไม่หาวันที่ข้อมูลล่าสุด (เร็วขึ้น)}
                            {--out= : ใส่ storage เพื่อเขียนไป storage/app/schema_docs/ (ไม่ติด git — ใช้บนเซิร์ฟเวอร์) ค่าเริ่มต้น = database/docs/}';

    protected $description = 'สร้างเอกสารโครงสร้างตาราง HOSxP / Backoffice ที่ระบบใช้จริง ลง database/docs/*_schemas.md';

    private const SQL_WORDS = ['the', 'a', 'an', 'this', 'request', 'json', 'dual', 'select', 'where', 'set', 'values'];

    public function handle(): int
    {
        $config = config('schema_docs.connections', []);
        $only = $this->option('connection');
        if ($only && !isset($config[$only])) {
            $this->error("ไม่รู้จัก connection: {$only} (มี: " . implode(', ', array_keys($config)) . ')');
            return self::FAILURE;
        }

        $codeUsage = $this->scanCodeUsage();
        $agentTables = $this->agentTables();

        foreach ($config as $conn => $meta) {
            if ($only && $only !== $conn) {
                continue;
            }
            try {
                DB::connection($conn)->getPdo();
            } catch (\Throwable $e) {
                $this->warn("ข้าม {$conn}: เชื่อมต่อไม่ได้ ({$e->getMessage()})");
                continue;
            }
            $this->buildDoc($conn, $meta, $codeUsage[$conn] ?? [], $agentTables[$conn] ?? []);
        }

        return self::SUCCESS;
    }

    /**
     * สแกน app/ หาตารางที่ถูกอ้างในไฟล์ที่ใช้ connection นั้น
     *
     * @return array<string, array<string, array<string, true>>> conn => table => [file => true]
     */
    private function scanCodeUsage(): array
    {
        $conns = array_keys(config('schema_docs.connections', []));
        $usage = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        $pattern = '/\b(?:from|join|into|update)\s+`?([a-z_][\w]*)`?(?:\.`?([a-z_]\w*)`?)?'
            . '|->(?:table|from|(?:left|right|inner)?join)\(\s*[\'"]([\w.]+)/i';

        foreach ($files as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            $src = file_get_contents($f->getPathname());
            $rel = str_replace('\\', '/', Str::after($f->getPathname(), base_path() . DIRECTORY_SEPARATOR));
            $fileConns = array_filter($conns, fn ($c) => preg_match("/connection\(\s*['\"]{$c}['\"]/", $src)
                || preg_match("/\\\$connection\s*=\s*['\"]{$c}['\"]/", $src));
            if (!$fileConns || !preg_match_all($pattern, $src, $m, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($m as $x) {
                $name = !empty($x[3]) ? preg_replace('/^\w+\./', '', $x[3]) : (!empty($x[2]) ? $x[2] : $x[1]);
                $name = strtolower($name);
                if (in_array($name, self::SQL_WORDS, true)) {
                    continue;
                }
                foreach ($fileConns as $c) {
                    $usage[$c][$name][$rel] = true;
                }
            }
        }

        return $usage;
    }

    /**
     * @return array<string, array<string, array<int, string>>> conn => table => [agent codes]
     */
    private function agentTables(): array
    {
        $result = [];
        try {
            foreach (app(ModuleAgentRegistry::class)->allModuleAgents() as $code => $agent) {
                // agent ที่ใช้หลายฐาน (เช่น mra: mysql + hosxp) ต้องจัดตารางตามฐานของมันเอง
                foreach ($agent->allowedTablesByDb() as $db => $tables) {
                    foreach ($tables as $t) {
                        $result[$db][strtolower($t)][] = $code;
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->warn('อ่านรายการตารางของดองกี้ไม่ได้: ' . $e->getMessage());
        }

        return $result;
    }

    private function buildDoc(string $conn, array $meta, array $codeUsage, array $agentTables): void
    {
        $db = DB::connection($conn);
        $schema = $db->getDatabaseName();

        // ตารางที่ดองกี้อธิบายไว้ใน Context Service (บรรทัด "- table: ...")
        $contextTables = [];
        $ctxFile = base_path($meta['context_service'] ?? '');
        if (is_file($ctxFile) && preg_match_all('/^\s*-\s+([a-z_][a-z0-9_]*)\s*:/mi', file_get_contents($ctxFile), $m)) {
            $contextTables = array_fill_keys(array_map('strtolower', $m[1]), true);
        }
        $extra = array_fill_keys(array_map('strtolower', config("schema_docs.extra_tables.{$conn}", [])), true);

        $info = [];
        foreach ($db->select('SELECT TABLE_NAME t, TABLE_COMMENT c, TABLE_ROWS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?', [$schema, 'BASE TABLE']) as $r) {
            $info[strtolower($r->t)] = $r;
        }

        $wanted = array_keys($codeUsage + $agentTables + $contextTables + $extra);
        $tables = array_values(array_filter($wanted, fn ($t) => isset($info[$t])));
        sort($tables);
        // ชื่อที่ดองกี้/config อ้าง แต่ไม่มีในฐานนี้ (ชื่อจากการสแกนโค้ดอาจเป็น alias/ตารางของฐานอื่น จึงไม่นับ)
        $missing = array_keys(array_diff_key($agentTables + $contextTables + $extra, $info));
        sort($missing);

        $this->info("{$conn}: {$schema} — ถอด " . count($tables) . ' ตาราง');

        $cols = [];
        $idx = [];
        if ($tables) {
            $in = implode(',', array_fill(0, count($tables), '?'));
            foreach ($db->select("SELECT TABLE_NAME t, COLUMN_NAME c, COLUMN_TYPE ty, IS_NULLABLE n, COLUMN_KEY k, COLUMN_DEFAULT d, EXTRA e, COLUMN_COMMENT cm
                    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ({$in}) ORDER BY TABLE_NAME, ORDINAL_POSITION", array_merge([$schema], $tables)) as $r) {
                $cols[strtolower($r->t)][] = $r;
            }
            foreach ($db->select("SELECT TABLE_NAME t, INDEX_NAME i, NON_UNIQUE u, SEQ_IN_INDEX s, COLUMN_NAME c
                    FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ({$in}) ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX", array_merge([$schema], $tables)) as $r) {
                $idx[strtolower($r->t)][$r->i]['unique'] = !$r->u;
                $idx[strtolower($r->t)][$r->i]['cols'][] = $r->c;
            }
        }

        $sensitive = config('schema_docs.sensitive_columns');
        $preferred = config('schema_docs.preferred_date_columns', []);
        $withStats = !$this->option('no-stats');

        $rows = [];
        $bar = $this->output->createProgressBar(count($tables));
        foreach ($tables as $t) {
            $rows[$t] = ['latest' => null, 'date_col' => null];
            if ($withStats) {
                [$rows[$t]['date_col'], $rows[$t]['latest']] = $this->latestDate($db, $info[$t]->t, $cols[$t] ?? [], $idx[$t] ?? [], $preferred);
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();

        $now = now();
        $stale = $now->copy()->subMonths(6)->toDateString();
        $md = "# โครงสร้างตาราง {$meta['title']} ที่ SmartData ใช้\n\n";
        $md .= "> **สร้างอัตโนมัติ — ห้ามแก้ด้วยมือ** · `php artisan schema:docs --connection={$conn}` · ตั้งค่า `config/schema_docs.php`\n";
        $md .= "> ฐาน `{$schema}` (connection `{$conn}`) · สร้างเมื่อ " . DateThai($now->toDateTimeString()) . ' · ' . count($tables) . ' จาก ' . count($info) . " ตาราง\n";
        $md .= "> **ที่มาของรายการ:** 💻 โค้ดใน app/ · 🫏 ดองกี้ (allowedTables / Context Service) · ➕ extra_tables ใน config\n";
        $md .= "> 🔒 = ข้อมูลส่วนบุคคล **ห้าม SELECT ออกมาแสดง** (ใช้ JOIN/WHERE ได้ เช่น `HR_CID`; คัดกรองแบบเผื่อไว้ จึงรวมเบอร์หน่วยงาน/ผู้ขายด้วย) · จำนวนแถวเป็นค่าประมาณจาก information_schema · \"ข้อมูลล่าสุด\" = MAX ของคอลัมน์วันที่ที่มี index\n";
        $md .= "> ⚠ = ไม่มีข้อมูล หรือข้อมูลล่าสุดเก่ากว่า 6 เดือน · ความสัมพันธ์ระหว่างตารางดูที่ `{$conn}_relations.md`\n";
        $md .= "> คอลัมน์ต่างกันตามเวอร์ชัน — ติดตั้งที่ รพ. อื่นให้รันคำสั่งนี้ใหม่แล้วเทียบ `git diff`\n\n";

        $md .= "## สารบัญ\n\n| ตาราง | ที่มา | แถว (ประมาณ) | ข้อมูลล่าสุด | คำอธิบาย |\n|---|---|--:|---|---|\n";
        foreach ($tables as $t) {
            $src = (isset($codeUsage[$t]) ? '💻' : '') . (isset($agentTables[$t]) || isset($contextTables[$t]) ? '🫏' : '') . (isset($extra[$t]) ? '➕' : '');
            $n = (int) $info[$t]->n;
            $latest = $rows[$t]['latest'];
            $warn = $withStats && ($n === 0 || ($latest && $latest < $stale)) ? ' ⚠' : '';
            $md .= "| [`{$info[$t]->t}`](#" . strtolower($info[$t]->t) . ") | {$src} | " . number_format($n) . " | "
                . ($latest ? DateThai($latest) : '-') . "{$warn} | " . $this->cell($info[$t]->c) . " |\n";
        }
        if ($missing) {
            $md .= "\n**ชื่อที่ดองกี้/config อ้าง แต่ไม่มีในฐานนี้** (ตรวจเวอร์ชัน HOSxP หรือแก้ชื่อใน Agent): `" . implode('`, `', $missing) . "`\n";
        }

        foreach ($tables as $t) {
            $md .= "\n---\n\n### {$info[$t]->t}\n\n";
            if ($info[$t]->c) {
                $md .= $this->cell($info[$t]->c) . "\n\n";
            }
            $facts = ['แถว ~' . number_format((int) $info[$t]->n)];
            if ($rows[$t]['latest']) {
                $facts[] = "ข้อมูลล่าสุด ({$rows[$t]['date_col']}) " . DateThai($rows[$t]['latest']);
            }
            if (isset($agentTables[$t])) {
                $facts[] = '🫏 ' . implode(', ', array_unique($agentTables[$t]));
            }
            $md .= '* ' . implode(' · ', $facts) . "\n";
            if (isset($codeUsage[$t])) {
                $files = array_map(fn ($f) => '`' . Str::after($f, 'app/') . '`', array_keys($codeUsage[$t]));
                $md .= '* ใช้ใน: ' . implode(', ', array_slice($files, 0, 8)) . (count($files) > 8 ? ' และอีก ' . (count($files) - 8) . ' ไฟล์' : '') . "\n";
            }
            $idxLines = [];
            foreach ($idx[$t] ?? [] as $name => $i) {
                if ($name === 'PRIMARY') {
                    continue;
                }
                $idxLines[] = ($i['unique'] ? 'UNIQUE ' : '') . '(' . implode(', ', $i['cols']) . ')';
            }
            if (!empty($idxLines)) {
                $md .= '* Index: ' . implode(' · ', $idxLines) . "\n";
            }

            $md .= "\n| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |\n|---|---|---|---|\n";
            foreach ($cols[$t] ?? [] as $c) {
                $lock = preg_match($sensitive, $c->c) ? '🔒 ' : '';
                $key = trim($c->k . ($c->e === 'auto_increment' ? ' AI' : ''));
                $md .= "| {$lock}`{$c->c}` | {$c->ty}" . ($c->n === 'NO' ? ' NOT NULL' : '') . " | {$key} | " . $this->cell($c->cm) . " |\n";
            }
        }

        if ($this->option('out') === 'storage') {
            $dir = storage_path('app' . DIRECTORY_SEPARATOR . 'schema_docs');
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $path = $dir . DIRECTORY_SEPARATOR . $meta['file'];
        } else {
            $path = database_path('docs' . DIRECTORY_SEPARATOR . $meta['file']);
        }
        file_put_contents($path, $md);
        $this->line('เขียน ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path) . ' (' . number_format(strlen($md) / 1024, 1) . ' KB)'
            . ($missing ? ' · ชื่อที่ไม่มีในฐาน: ' . implode(', ', $missing) : ''));
    }

    /**
     * หาวันที่ข้อมูลล่าสุดจากคอลัมน์ date/datetime ที่เป็นคอลัมน์แรกของ index (MAX ใช้ index — เร็ว)
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function latestDate($db, string $table, array $cols, array $indexes, array $preferred): array
    {
        $dateCols = [];
        foreach ($cols as $c) {
            if (preg_match('/^(date|datetime|timestamp)/i', $c->ty)) {
                $dateCols[] = $c->c;
            }
        }
        $leading = array_map(fn ($i) => $i['cols'][0], $indexes);
        $candidates = array_values(array_intersect($dateCols, $leading));
        if (!$candidates) {
            return [null, null];
        }
        // ลำดับ: preferred_date_columns → คอลัมน์อื่น → ignored_date_columns (ใช้เมื่อไม่มีตัวอื่น เช่น death.death_date)
        $ignored = config('schema_docs.ignored_date_columns', []);
        $rank = function ($col) use ($preferred, $ignored) {
            $p = array_search(strtolower($col), $preferred, true);
            return $p !== false ? $p : (in_array(strtolower($col), $ignored, true) ? 2000 : 1000);
        };
        usort($candidates, fn ($a, $b) => $rank($a) <=> $rank($b));
        $col = $candidates[0];
        try {
            // ตัดวันที่อนาคตผิดปกติ (เช่น 2600-01-01) ออก
            $max = $db->selectOne("SELECT MAX(`{$col}`) m FROM `{$table}` WHERE `{$col}` <= ?", [now()->addDay()->toDateString()])->m ?? null;
        } catch (\Throwable $e) {
            return [$col, null];
        }

        return [$col, $max ? substr((string) $max, 0, 10) : null];
    }

    private function cell(?string $text): string
    {
        return str_replace(['|', "\r", "\n"], ['\\|', ' ', ' '], trim((string) $text));
    }
}
