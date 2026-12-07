<?php

namespace App\Services\Ai;

use App\Services\Ai\Contracts\ModuleAgentInterface;

/**
 * Automatic Schema Catalog & Ground-Truth Schema Pack builder.
 *
 * Reads real table/column/index definitions directly from:
 *  - `database/docs/hosxp_schemas.md`      (for `hosxp`)
 *  - `database/docs/backoffice_schemas.md` (for `backoffice`)
 *  - `database/extracted_schemas.json`     (for `mysql` / SmartData)
 *
 * Strictly strips every PDPA sensitive column matching `config('schema_docs.sensitive_columns')`
 * or marked with 🔒 so sensitive columns never enter LLM prompts or schema vectors.
 */
class SchemaCatalogService
{
    /** @var array<string, array<string, array<string, mixed>>> */
    protected static array $parsedCache = [];

    /**
     * Build the full hybrid schema pack sent to Go AI (curated domain rules + verified real DB columns + few-shot SQL).
     */
    public function buildAgentSchemaPack(ModuleAgentInterface $agent, string $question = ''): string
    {
        $parts = [];

        $curated = trim($agent->schemaContext($question));
        if ($curated !== '') {
            $parts[] = $curated;
        }

        $tablesByDb = $agent->allowedTablesByDb();
        $catalogBlocks = [];
        foreach ($tablesByDb as $db => $tables) {
            if (empty($tables)) {
                continue;
            }
            // Keep compact when a module has many tables (e.g. hosxp has ~65 tables) so prompts stay sharp
            $maxCols = count($tables) > 25 ? 14 : 24;
            $rendered = $this->renderTables($db, $tables, $maxCols);
            if ($rendered !== '') {
                $catalogBlocks[] = $rendered;
            }
        }
        if (!empty($catalogBlocks)) {
            $parts[] = "--- โครงสร้างคอลัมน์จริงจากฐานข้อมูล (อัตโนมัติตามเวอร์ชัน รพ. — ตัดคอลัมน์ PDPA แล้ว) ---\n"
                . implode("\n\n", $catalogBlocks);
        }

        $examplesBlock = $this->renderExamples($agent->sqlExamples());
        if ($examplesBlock !== '') {
            $parts[] = $examplesBlock;
        }

        return implode("\n\n", $parts);
    }

    /**
     * Build granular per-table + domain-rule + few-shot sections for `php artisan ai:index-schemas`.
     *
     * @return array<int, array{key: string, domain: string, title: string, content: string}>
     */
    public function buildVectorSections(ModuleAgentInterface $agent): array
    {
        $sections = [];
        $tablesByDb = $agent->allowedTablesByDb();

        foreach ($tablesByDb as $db => $tables) {
            foreach ($tables as $table) {
                $def = $this->tableDefinition($db, $table);
                if ($def === null) {
                    continue;
                }
                $line = $this->formatTableCompact($def, 30);
                if ($line === '') {
                    continue;
                }
                $sections[] = [
                    'key' => "table_{$db}_{$table}",
                    'domain' => $db,
                    'title' => "ตาราง {$table} [DB: {$db}] ({$agent->shortName()})",
                    'content' => $line,
                ];
            }
        }

        $curated = trim($agent->schemaContext(''));
        if ($curated !== '') {
            $chunks = preg_split('/\n(?=(?:###|##|===|\d+\.\s|---))/u', $curated) ?: [$curated];
            foreach ($chunks as $i => $chunk) {
                $chunk = trim($chunk);
                if ($chunk === '' || mb_strlen($chunk) < 30) {
                    continue;
                }
                $firstLine = trim(ltrim((string) strtok($chunk, "\n"), "#=- \t"));
                $sections[] = [
                    'key' => 'rules_' . substr(sha1($firstLine), 0, 16),
                    'domain' => $agent->targetDb() ?: 'mysql',
                    'title' => mb_substr($firstLine ?: ($agent->shortName() . ' rules #' . ($i + 1)), 0, 200),
                    'content' => mb_substr($chunk, 0, 2000),
                ];
            }
        }

        foreach ($agent->sqlExamples() as $i => $ex) {
            $q = trim((string) ($ex['question'] ?? ''));
            $sql = trim((string) ($ex['sql'] ?? ''));
            if ($q === '' || $sql === '') {
                continue;
            }
            $db = (string) ($ex['db'] ?? $agent->targetDb() ?: 'mysql');
            $note = trim((string) ($ex['note'] ?? ''));
            $content = "คำถามตัวอย่าง: {$q}\nฐานข้อมูล: {$db}\n" . ($note !== '' ? "หมายเหตุ: {$note}\n" : '') . "```sql\n{$sql}\n```";
            $sections[] = [
                'key' => 'example_' . substr(sha1($q), 0, 16),
                'domain' => $db,
                'title' => "ตัวอย่าง SQL: {$q}",
                'content' => $content,
            ];
        }

        // หัวข้อชื่อซ้ำ (บรรทัดแรก/คำถามเดียวกัน) ต้องได้คีย์ไม่ชนกัน
        $seen = [];
        foreach ($sections as &$section) {
            $n = $seen[$section['key']] = ($seen[$section['key']] ?? 0) + 1;
            if ($n > 1) {
                $section['key'] .= '_' . $n;
            }
        }
        unset($section);

        return $sections;
    }

    /**
     * ลายนิ้วมือของหัวข้อ — เนื้อหาเดิม = ไม่ต้องเรียก embed ใหม่ (ใช้ทั้งตอนสร้างและตอนแสดงสถานะ)
     *
     * @param array{domain: string, title: string, content: string} $section
     */
    public static function sectionHash(array $section): string
    {
        return hash('sha256', $section['domain'] . "\n" . $section['title'] . "\n" . $section['content']);
    }

    /**
     * จำนวนหัวข้อที่เป็นปัจจุบันแล้ว / ที่ควรมี ของดองกี้ 1 โมดูล ด้วยโมเดล embedding ที่ใช้อยู่
     *
     * @return array{ready: int, expected: int}
     */
    public function vectorCoverage(ModuleAgentInterface $agent, string $moduleCode, string $embedModel): array
    {
        $sections = $this->buildVectorSections($agent);
        $stored = \App\Models\AiKnowledgeVector::where('module_code', $moduleCode)->where('embed_model', $embedModel)
            ->where('embedding_dim', '>', 0)->get(['content_hash', 'domain', 'title', 'content'])
            ->keyBy(fn (\App\Models\AiKnowledgeVector $v) => $v->fingerprint());

        return [
            'ready' => count(array_filter($sections, fn ($s) => $stored->has(self::sectionHash($s)))),
            'expected' => count($sections),
        ];
    }

    /**
     * Render compact real column lists for a list of tables on a given DB connection.
     *
     * @param array<int, string> $tables
     */
    public function renderTables(string $db, array $tables, int $maxColsPerTable = 20): string
    {
        $lines = [];
        foreach ($tables as $table) {
            $def = $this->tableDefinition($db, $table);
            if ($def === null) {
                continue;
            }
            $formatted = $this->formatTableCompact($def, $maxColsPerTable);
            if ($formatted !== '') {
                $lines[] = $formatted;
            }
        }

        if (empty($lines)) {
            return '';
        }

        return "[Connection: {$db}]\n" . implode("\n", $lines);
    }

    /**
     * Return parsed definition for a single table (safe columns only, zero PDPA columns).
     *
     * @return array{table: string, db: string, columns: array<int, array{name: string, type: string, key: string, comment: string}>, date_indexes: array<int, string>, indexes: string}|null
     */
    public function tableDefinition(string $db, string $table): ?array
    {
        $db = strtolower(trim($db));
        $table = strtolower(trim($table));
        if ($db === '' || $table === '') {
            return null;
        }

        $catalog = $this->loadCatalog($db);

        return $catalog[$table] ?? null;
    }

    /**
     * Format verified few-shot SQL examples for LLM prompt injection.
     *
     * @param array<int, array{question: string, sql: string, db?: string, note?: string}> $examples
     */
    public function renderExamples(array $examples): string
    {
        if (empty($examples)) {
            return '';
        }

        $lines = ['--- ตัวอย่างคำถามและคำสั่ง SQL ที่ผ่านการทดสอบแล้ว (Few-Shot Examples) ---'];
        foreach ($examples as $idx => $ex) {
            $q = trim((string) ($ex['question'] ?? ''));
            $sql = trim((string) ($ex['sql'] ?? ''));
            if ($q === '' || $sql === '') {
                continue;
            }
            $dbTag = !empty($ex['db']) ? " [Connection: {$ex['db']}]" : '';
            $note = !empty($ex['note']) ? " ({$ex['note']})" : '';
            $num = $idx + 1;
            $lines[] = "{$num}. คำถาม: \"{$q}\"{$dbTag}{$note}\n```sql\n{$sql}\n```";
        }

        return count($lines) > 1 ? implode("\n", $lines) : '';
    }

    /**
     * เทียบโครงสร้างจริงใน DB กับเอกสาร schema ที่ดองกี้ใช้ (md / extracted_schemas.json) เฉพาะตารางใน whitelist ของโมดูล
     * คืน null เมื่อเช็กไม่ได้ (เช่น ต่อ DB ไม่ได้ / ไม่ใช่ MySQL) — ไม่ throw
     *
     * @return array{new_tables: array<int,string>, new_columns: array<string,array<int,string>>, removed_columns: array<string,array<int,string>>, doc_mtime: int}|null
     */
    public function driftReport(ModuleAgentInterface $agent): ?array
    {
        $report = ['new_tables' => [], 'new_columns' => [], 'removed_columns' => [], 'doc_mtime' => 0];

        foreach ($agent->allowedTablesByDb() as $db => $tables) {
            $tables = array_values(array_unique(array_map('strtolower', $tables)));
            if (empty($tables)) {
                continue;
            }

            try {
                $conn = \Illuminate\Support\Facades\DB::connection($db);
                if ($conn->getDriverName() !== 'mysql') {
                    return null;
                }
                $in = implode(',', array_fill(0, count($tables), '?'));
                $rows = $conn->select(
                    "SELECT LOWER(TABLE_NAME) AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) IN ($in)",
                    $tables
                );
            } catch (\Throwable $e) {
                return null;
            }

            $actual = [];
            foreach ($rows as $r) {
                if (!$this->isSensitiveColumn($r->c)) {
                    $actual[$r->t][] = strtolower($r->c);
                }
            }

            $catalog = $this->loadCatalog($db);
            foreach ($tables as $t) {
                if (!isset($actual[$t])) {
                    continue; // ตารางไม่มีใน DB นี้ (ไม่ใช่เรื่อง drift ของ schema)
                }
                if (!isset($catalog[$t])) {
                    $report['new_tables'][] = $t;
                    continue;
                }
                $documented = array_map(fn ($c) => strtolower($c['name']), $catalog[$t]['columns'] ?? []);
                $new = array_values(array_diff($actual[$t], $documented));
                $removed = array_values(array_diff($documented, $actual[$t]));
                if ($new) {
                    $report['new_columns'][$t] = $new;
                }
                if ($removed) {
                    $report['removed_columns'][$t] = $removed;
                }
            }

            $file = match ($db) {
                'mysql' => database_path('extracted_schemas.json'),
                'hosxp', 'backoffice' => $this->schemaDocPath($db),
                default => null,
            };
            if ($file && is_file($file)) {
                $report['doc_mtime'] = max($report['doc_mtime'], (int) filemtime($file));
            }
        }

        return $report;
    }

    /**
     * ไฟล์เอกสาร schema ที่ใช้อยู่จริง — storage/app/schema_docs/ (สร้างจากปุ่มบนหน้า admin, ไม่ติด git) ชนะไฟล์ที่ commit ไว้ใน database/docs/
     */
    public function schemaDocPath(string $db): string
    {
        $file = $db . '_schemas.md';
        $override = storage_path('app/schema_docs/' . $file);

        return is_file($override) ? $override : database_path('docs/' . $file);
    }

    /**
     * Clear in-memory cache (helpful in tests).
     */
    public static function clearCache(): void
    {
        self::$parsedCache = [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function loadCatalog(string $db): array
    {
        if (isset(self::$parsedCache[$db])) {
            return self::$parsedCache[$db];
        }

        if ($db === 'mysql') {
            return self::$parsedCache[$db] = $this->parseExtractedJson(database_path('extracted_schemas.json'));
        }

        if ($db === 'hosxp' || $db === 'backoffice') {
            return self::$parsedCache[$db] = $this->parseSchemaMarkdown($db, $this->schemaDocPath($db));
        }

        return self::$parsedCache[$db] = [];
    }

    /**
     * Parse `database/docs/{hosxp,backoffice}_schemas.md` generated by `php artisan schema:docs`.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function parseSchemaMarkdown(string $db, string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $raw = (string) file_get_contents($path);
        $blocks = preg_split('/\R###\s+([a-zA-Z0-9_]+)\R/', $raw, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!$blocks || count($blocks) < 3) {
            return [];
        }

        $tables = [];
        for ($i = 1; $i + 1 < count($blocks); $i += 2) {
            $tableName = strtolower(trim($blocks[$i]));
            $body = $blocks[$i + 1];

            $indexSummary = '';
            if (preg_match('/^\*\s*Index:\s*(.+)$/mu', $body, $im)) {
                $indexSummary = trim($im[1]);
            }

            $columns = [];
            $dateIndexes = [];
            foreach (preg_split('/\R/', $body) ?: [] as $line) {
                if (!str_starts_with(trim($line), '| `')) {
                    continue;
                }
                // Format: | `col_name` 🔒 | type | key | comment |
                if (str_contains($line, '🔒')) {
                    continue;
                }
                // ตัดเฉพาะขอบ '|' ซ้าย/ขวา — ห้ามตัดช่องว่างท้ายทิ้ง ไม่งั้นคอลัมน์ที่ไม่มีคีย์/คำอธิบายจะหาย
                $cells = array_map('trim', explode('|', substr(trim($line), 1, -1)));
                if (count($cells) < 2) {
                    continue;
                }
                $colName = trim($cells[0], "` \t");
                if ($colName === '' || $this->isSensitiveColumn($colName)) {
                    continue;
                }
                $type = $cells[1] ?? '';
                $key = $cells[2] ?? '';
                $comment = $cells[3] ?? '';

                $columns[] = [
                    'name' => $colName,
                    'type' => $type,
                    'key' => $key,
                    'comment' => $comment,
                ];

                if (preg_match('/\b(date|datetime|timestamp)\b/i', $type) && ($key !== '' || str_contains(strtolower($indexSummary), strtolower($colName)))) {
                    $dateIndexes[] = $colName;
                }
            }

            $tables[$tableName] = [
                'table' => $tableName,
                'db' => $db,
                'columns' => $columns,
                'date_indexes' => array_values(array_unique($dateIndexes)),
                'indexes' => $indexSummary,
            ];
        }

        return $tables;
    }

    /**
     * Parse `database/extracted_schemas.json` for SmartData (`mysql`) tables.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function parseExtractedJson(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return [];
        }

        $tables = [];
        foreach ($decoded as $tableName => $spec) {
            if (!is_array($spec) || empty($spec['columns']) || !is_array($spec['columns'])) {
                continue;
            }
            $tLower = strtolower((string) $tableName);

            $indexedCols = [];
            $indexParts = [];
            foreach ((array) ($spec['indexes'] ?? []) as $idxName => $idxSpec) {
                $cols = (array) ($idxSpec['columns'] ?? []);
                foreach ($cols as $c) {
                    $indexedCols[strtolower((string) $c)] = strtoupper((string) $idxName) === 'PRIMARY' ? 'PRI' : 'MUL';
                }
                if (!empty($cols)) {
                    $indexParts[] = '(' . implode(', ', $cols) . ')';
                }
            }

            $columns = [];
            $dateIndexes = [];
            foreach ($spec['columns'] as $colName => $colSpec) {
                $colStr = (string) $colName;
                if ($this->isSensitiveColumn($colStr)) {
                    continue;
                }
                $type = (string) ($colSpec['type'] ?? '');
                $key = $indexedCols[strtolower($colStr)] ?? '';
                $comment = (string) ($colSpec['comment'] ?? '');

                $columns[] = [
                    'name' => $colStr,
                    'type' => $type,
                    'key' => $key,
                    'comment' => $comment,
                ];

                if (preg_match('/\b(date|datetime|timestamp)\b/i', $type) && $key !== '') {
                    $dateIndexes[] = $colStr;
                }
            }

            $tables[$tLower] = [
                'table' => $tLower,
                'db' => 'mysql',
                'columns' => $columns,
                'date_indexes' => array_values(array_unique($dateIndexes)),
                'indexes' => implode(' · ', array_slice($indexParts, 0, 8)),
            ];
        }

        return $tables;
    }

    protected function formatTableCompact(array $def, int $maxCols): string
    {
        $cols = $def['columns'] ?? [];
        if (empty($cols)) {
            return '';
        }

        // Prioritize PK, indexed, and key clinical/operational columns first so truncation never drops essential columns
        usort($cols, function (array $a, array $b): int {
            $score = static function (array $c): int {
                $s = 0;
                if (($c['key'] ?? '') === 'PRI') {
                    $s += 100;
                } elseif (($c['key'] ?? '') !== '') {
                    $s += 50;
                }
                if (preg_match('/\b(date|datetime|timestamp)\b/i', (string) ($c['type'] ?? ''))) {
                    $s += 25;
                }
                if (preg_match('/(name|status|type|code|pdx|drg|adjrw|amount|price|qty|score|percent|ward|dept|clinic|hn|an|vn)/i', (string) ($c['name'] ?? ''))) {
                    $s += 20;
                }

                return $s;
            };

            return $score($b) <=> $score($a);
        });

        $shown = array_slice($cols, 0, $maxCols);
        $colTokens = [];
        foreach ($shown as $c) {
            $tok = $c['name'];
            if (!empty($c['key'])) {
                $tok .= '[' . $c['key'] . ']';
            }
            $colTokens[] = $tok;
        }
        $more = count($cols) > $maxCols ? ' ...+' . (count($cols) - $maxCols) . ' cols' : '';
        $dateIdx = !empty($def['date_indexes'])
            ? ' | DateIdx: ' . implode(', ', array_slice($def['date_indexes'], 0, 4))
            : '';

        return "• {$def['table']}: " . implode(', ', $colTokens) . $more . $dateIdx;
    }

    protected function isSensitiveColumn(string $colName): bool
    {
        $pattern = (string) config('schema_docs.sensitive_columns', '');
        if ($pattern !== '' && @preg_match($pattern, $colName) === 1) {
            return true;
        }

        return (bool) preg_match('/^(cid|hr_cid|requester_cid|borrower_cid|recipient_cid|hometel|informtel|phone|mobile|email|passport|addrpart|informaddr|address|house_address|account_no)$/i', $colName);
    }
}
