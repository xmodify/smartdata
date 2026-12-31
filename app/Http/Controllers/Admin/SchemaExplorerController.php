<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Schema Explorer (เฉพาะผู้ดูแลโปรแกรม super_admin):
 * ค้นหาโครงสร้างตารางและคอลัมน์จริงทั้ง 3 DB (hosxp / backoffice / mysql) แบบ Read-Only Metadata เท่านั้น
 * ไม่ query ข้อมูลแถวผู้ป่วย/เจ้าหน้าที่ และตัดคอลัมน์ PDPA/password/token ออกจากคำขอที่ส่งให้ AI
 */
class SchemaExplorerController extends Controller
{
    private const ALLOWED_DBS = [
        'hosxp' => 'HOSxP (Read-Only)',
        'backoffice' => 'Backoffice (Read-Only)',
        'mysql' => 'SmartData (MySQL)',
    ];

    public function __construct(
        private GoAiClient $goClient,
        private ModuleAgentRegistry $registry,
    ) {}

    public function index()
    {
        $this->authorizeSuperAdmin();

        $counts = [];
        foreach (array_keys(self::ALLOWED_DBS) as $conn) {
            $counts[$conn] = $this->tableCount($conn);
        }

        return view('admin.ai.schema_explorer', [
            'dbs' => self::ALLOWED_DBS,
            'counts' => $counts,
        ]);
    }

    public function tables(Request $request)
    {
        $this->authorizeSuperAdmin();

        $conn = $this->normalizeDb((string) $request->input('db', 'hosxp'));
        $q = trim((string) $request->input('q', ''));
        $hideBak = $request->boolean('hide_bak', true);
        $limit = min(200, max(10, (int) $request->input('limit', 80)));

        $agentMap = $this->tableModuleMap($conn);

        try {
            $rows = $this->searchTables($conn, $q, $hideBak, $limit);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถอ่านรายชื่อตารางจาก ' . $conn . ': ' . $e->getMessage(),
                'tables' => [],
            ], 500);
        }

        $tables = array_map(function (array $row) use ($agentMap) {
            $name = (string) $row['name'];
            $lower = strtolower($name);

            return [
                'name' => $name,
                'rows_approx' => (int) ($row['rows_approx'] ?? 0),
                'comment' => (string) ($row['comment'] ?? ''),
                'modules' => $agentMap[$lower] ?? [],
            ];
        }, $rows);

        return response()->json([
            'success' => true,
            'db' => $conn,
            'tables' => $tables,
        ]);
    }

    public function columns(Request $request)
    {
        $this->authorizeSuperAdmin();

        $conn = $this->normalizeDb((string) $request->input('db', 'hosxp'));
        $table = trim((string) $request->input('table', ''));
        if (!$this->isValidIdentifier($table)) {
            return response()->json(['success' => false, 'message' => 'ชื่อตารางไม่ถูกต้อง'], 422);
        }

        $db = $this->connection($conn);
        if (!$this->tableExists($conn, $table)) {
            return response()->json(['success' => false, 'message' => "ไม่พบตาราง {$table} ในฐานข้อมูล {$conn}"], 404);
        }

        $sensitivePattern = $this->sensitivePattern();
        $rawCols = $this->fetchColumns($db, $conn, $table);

        $columns = [];
        $safeNames = [];
        $sensitiveCount = 0;
        foreach ($rawCols as $col) {
            $name = (string) $col['name'];
            $isSensitive = $this->isSensitiveColumn($name, $sensitivePattern);
            if ($isSensitive) {
                $sensitiveCount++;
            } else {
                $safeNames[] = $name;
            }
            $columns[] = [
                'name' => $name,
                'type' => (string) $col['type'],
                'nullable' => (string) $col['nullable'],
                'key' => (string) $col['key'],
                'default' => $col['default'],
                'extra' => (string) $col['extra'],
                'sensitive' => $isSensitive,
            ];
        }

        $indexes = $this->fetchIndexes($db, $conn, $table);
        $agentMap = $this->tableModuleMap($conn);

        $selectPreview = !empty($safeNames)
            ? 'SELECT ' . implode(', ', array_slice($safeNames, 0, 20)) . (count($safeNames) > 20 ? ', ...' : '') . "\nFROM {$table}\nLIMIT 20;"
            : '';

        return response()->json([
            'success' => true,
            'db' => $conn,
            'table' => $table,
            'modules' => $agentMap[strtolower($table)] ?? [],
            'sensitive_count' => $sensitiveCount,
            'columns' => $columns,
            'indexes' => $indexes,
            'select_preview' => $selectPreview,
        ]);
    }

    public function ask(Request $request)
    {
        $this->authorizeSuperAdmin();

        $request->validate([
            'db' => 'required|in:hosxp,backoffice,mysql',
            'question' => 'required|string|min:2|max:500',
        ]);

        $conn = $this->normalizeDb((string) $request->input('db'));
        $question = trim((string) $request->input('question'));
        $sensitivePattern = $this->sensitivePattern();

        try {
            // 1. Extract English table/column keywords using fast LLM (no patient/row data sent)
            $kwRaw = $this->goClient->complete([
                [
                    'role' => 'system',
                    'content' => "คุณคือผู้เชี่ยวชาญฐานข้อมูล {$conn} (MySQL/HOSxP/Backoffice) ตอบเป็นคำค้นภาษาอังกฤษสำหรับค้นชื่อตาราง (LIKE) คั่นด้วยจุลภาคเท่านั้น 3-6 คำ ห้ามมีคำอธิบายอื่น เช่น service_time, wait, queue, rx_stat",
                ],
                ['role' => 'user', 'content' => $question],
            ], ['temperature' => 0.1, 'max_tokens' => 80]);

            $keywords = $this->parseKeywords($kwRaw, $question);

            // 2. Search live INFORMATION_SCHEMA.TABLES with extracted keywords
            $matched = [];
            foreach ($keywords as $kw) {
                foreach ($this->searchTables($conn, $kw, true, 12) as $row) {
                    $matched[$row['name']] = $row;
                }
            }
            if (empty($matched)) {
                return response()->json([
                    'success' => true,
                    'answer' => "ไม่พบชื่อตารางที่ตรงกับคำค้น (" . implode(', ', $keywords) . ") ในฐานข้อมูล `{$conn}` ลองระบุคำสำคัญเป็นภาษาอังกฤษหรือชื่อบางส่วนของตารางครับ",
                    'keywords' => $keywords,
                    'tables' => [],
                ]);
            }

            // 3. Pick top 8 tables (prefer exact/short name match and Donkey-indexed tables) and gather safe metadata only
            $agentMap = $this->tableModuleMap($conn);
            uasort($matched, function ($a, $b) use ($agentMap, $keywords) {
                $aMod = !empty($agentMap[strtolower($a['name'])]) ? 1 : 0;
                $bMod = !empty($agentMap[strtolower($b['name'])]) ? 1 : 0;
                if ($aMod !== $bMod) {
                    return $bMod <=> $aMod;
                }
                return strlen($a['name']) <=> strlen($b['name']);
            });
            $topTables = array_slice(array_values($matched), 0, 8);
            $db = $this->connection($conn);

            $metaLines = [];
            $tableNames = [];
            foreach ($topTables as $t) {
                $tName = (string) $t['name'];
                if (!$this->isValidIdentifier($tName)) {
                    continue;
                }
                $tableNames[] = $tName;
                $cols = $this->fetchColumns($db, $conn, $tName);
                $safeDefs = [];
                foreach ($cols as $c) {
                    $cName = (string) $c['name'];
                    if ($this->isSensitiveColumn($cName, $sensitivePattern)) {
                        continue;
                    }
                    $keyMark = ($c['key'] ?? '') !== '' ? " [{$c['key']}]" : '';
                    $safeDefs[] = "{$cName}({$c['type']}{$keyMark})";
                }
                $metaLines[] = "- {$tName}: " . implode(', ', array_slice($safeDefs, 0, 35));
            }

            // 4. Ask fast LLM to explain matching tables & columns clearly in Thai
            $answer = $this->goClient->complete([
                [
                    'role' => 'system',
                    'content' => "คุณคือผู้ช่วย Schema Explorer สำหรับผู้ดูแลโปรแกรม (IT/Admin) ตอบเป็นภาษาไทยกระชับ ชัดเจน โดยอ้างอิงเฉพาะชื่อตารางและคอลัมน์จริงที่ให้มาด้านล่างเท่านั้น ห้ามแต่งชื่อตารางหรือคอลัมน์เอง และระบุโครงสร้าง SELECT ตัวอย่าง (Read-Only) เมื่อเหมาะสม",
                ],
                [
                    'role' => 'user',
                    'content' => "ฐานข้อมูล: {$conn}\nคำถาม: {$question}\n\nMetadata ตารางที่พบ (ซ่อนคอลัมน์ PDPA/รหัสผ่านแล้ว):\n" . implode("\n", $metaLines),
                ],
            ], ['temperature' => 0.15, 'max_tokens' => 1400]);

            return response()->json([
                'success' => true,
                'db' => $conn,
                'keywords' => $keywords,
                'tables' => $tableNames,
                'answer' => $answer,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถเรียก AI ช่วยค้นโครงสร้างตารางได้: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function authorizeSuperAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'admin' && PermissionService::isSuperAdminUser($user), 403);
    }

    private function normalizeDb(string $conn): string
    {
        $conn = strtolower(trim($conn));

        return array_key_exists($conn, self::ALLOWED_DBS) ? $conn : 'hosxp';
    }

    private function isValidIdentifier(string $name): bool
    {
        return preg_match('/^[A-Za-z0-9_]+$/', $name) === 1;
    }

    private function sensitivePattern(): string
    {
        return (string) config('schema_docs.sensitive_columns', '/^(cid|.*_cid|.*password.*|.*token.*|.*phone.*|.*tel|mobile.*|.*addr.*)$/i');
    }

    private function isSensitiveColumn(string $name, string $pattern): bool
    {
        return $pattern !== '' && @preg_match($pattern, $name) === 1;
    }

    private function connection(string $conn)
    {
        return $conn === 'mysql' ? DB::connection() : DB::connection($conn);
    }

    private function allTableNames(string $conn): array
    {
        $cacheKey = "schema_explorer_tables_{$conn}";

        return Cache::remember($cacheKey, 300, function () use ($conn) {
            try {
                $db = $this->connection($conn);
                if ($db->getDriverName() === 'sqlite') {
                    return array_map(
                        fn ($r) => (string) $r->name,
                        $db->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name ASC")
                    );
                }

                $names = array_map(
                    fn ($r) => (string) array_values((array) $r)[0],
                    $db->select('SHOW TABLES')
                );
                sort($names, SORT_NATURAL | SORT_FLAG_CASE);

                return $names;
            } catch (Throwable) {
                return [];
            }
        });
    }

    private function tableCount(string $conn): int
    {
        return count($this->allTableNames($conn));
    }

    private function searchTables(string $conn, string $q, bool $hideBak, int $limit): array
    {
        $all = $this->allTableNames($conn);
        $needle = strtolower(trim($q));
        $out = [];
        foreach ($all as $name) {
            $lower = strtolower($name);
            if ($hideBak && preg_match('/(_bak|_backup|bak\d{4,}|_old$)/', $lower) === 1) {
                continue;
            }
            if ($needle !== '' && !str_contains($lower, $needle)) {
                continue;
            }
            $out[] = [
                'name' => $name,
                'rows_approx' => 0,
                'comment' => '',
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    private function tableExists(string $conn, string $table): bool
    {
        return in_array($table, $this->allTableNames($conn), true);
    }

    private function fetchColumns($db, string $conn, string $table): array
    {
        if ($db->getDriverName() === 'sqlite') {
            return array_map(fn ($r) => [
                'name' => $r->name,
                'type' => $r->type,
                'nullable' => $r->notnull ? 'NO' : 'YES',
                'key' => $r->pk ? 'PRI' : '',
                'default' => $r->dflt_value,
                'extra' => '',
            ], $db->select("PRAGMA table_info(`{$table}`)"));
        }

        return array_map(fn ($r) => [
            'name' => $r->Field,
            'type' => $r->Type,
            'nullable' => $r->Null,
            'key' => $r->Key,
            'default' => $r->Default,
            'extra' => $r->Extra,
        ], $db->select("SHOW COLUMNS FROM `{$table}`"));
    }

    private function fetchIndexes($db, string $conn, string $table): array
    {
        if ($db->getDriverName() === 'sqlite') {
            return [];
        }
        $rows = $db->select("SHOW INDEX FROM `{$table}`");
        $grouped = [];
        foreach ($rows as $r) {
            $key = (string) $r->Key_name;
            $grouped[$key]['name'] = $key;
            $grouped[$key]['unique'] = ((int) $r->Non_unique) === 0;
            $grouped[$key]['columns'][] = (string) $r->Column_name;
        }

        return array_values($grouped);
    }

    private function tableModuleMap(string $conn): array
    {
        $map = [];
        foreach ($this->registry->allModuleAgents() as $agent) {
            foreach (($agent->allowedTablesByDb()[$conn] ?? []) as $t) {
                $map[strtolower($t)][] = $agent->code();
            }
        }

        return $map;
    }

    private function parseKeywords(string $raw, string $question): array
    {
        $candidates = preg_split('/[,;\n\r\s]+/', strtolower($raw)) ?: [];
        $clean = [];
        foreach ($candidates as $kw) {
            $kw = trim($kw, "`'\"()[]{} .:-");
            if (strlen($kw) >= 2 && preg_match('/^[a-z0-9_]+$/', $kw)) {
                $clean[$kw] = $kw;
            }
        }
        // Fallback: extract any English tokens from the user's question directly
        if (preg_match_all('/[a-z][a-z0-9_]{1,}/i', $question, $m)) {
            foreach ($m[0] as $tok) {
                $tok = strtolower($tok);
                $clean[$tok] = $tok;
            }
        }

        return array_slice(array_values($clean), 0, 6);
    }
}
