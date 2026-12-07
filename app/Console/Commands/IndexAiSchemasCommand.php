<?php

namespace App\Console\Commands;

use App\Models\AiKnowledgeVector;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\Ai\SchemaCatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Embed each module's real per-table schemas (via SchemaCatalogService), domain rules, and few-shot SQL examples
 * into `ai_knowledge_vectors` using the configured `hospital-embed` alias via Go ai-service (/v1/embed).
 */
class IndexAiSchemasCommand extends Command
{
    protected $signature = 'ai:index-schemas {--module= : Index only a single module_code} {--force : embed ใหม่ทุกหัวข้อ แม้เนื้อหาไม่เปลี่ยน} {--fresh : (คงไว้เพื่อความเข้ากันได้) ปัจจุบันสลับชุดใหม่แทนชุดเดิมแบบปลอดภัยเสมอ}';

    protected $description = 'สร้าง Vector ของโครงสร้างตารางจริง (SchemaCatalog) และตัวอย่าง SQL แยกตามโมดูลลงตาราง ai_knowledge_vectors ผ่าน Go AI Service (hospital-embed)';

    public function handle(ModuleAgentRegistry $registry, GoAiClient $go, SchemaCatalogService $catalog): int
    {
        if (!Schema::hasTable('ai_knowledge_vectors')) {
            $this->error('ยังไม่มีตาราง ai_knowledge_vectors กรุณารัน php artisan migrate หรือกดอัปเกรดโครงสร้างก่อน');

            return self::FAILURE;
        }

        $llm = $go->buildLlmConfig();
        $embedModel = $llm['embed_model'];
        $onlyModule = trim((string) $this->option('module'));
        $force = (bool) $this->option('force');

        $agents = $registry->allModuleAgents();
        if ($onlyModule !== '') {
            if (!isset($agents[$onlyModule])) {
                $this->error("ไม่พบโมดูลเอเจนต์: {$onlyModule}");

                return self::FAILURE;
            }
            $agents = [$onlyModule => $agents[$onlyModule]];
        }

        $this->info("กำลังสร้าง Schema Vectors ด้วยโมเดล: {$embedModel} ผ่าน {$go->baseUrl()}");

        $totalSaved = 0;
        foreach ($agents as $code => $agent) {
            if (empty($agent->allowedTables())) {
                continue;
            }

            $sections = $catalog->buildVectorSections($agent);
            if (empty($sections)) {
                continue;
            }
            $domainsLabel = implode('+', array_keys($agent->allowedTablesByDb()) ?: [$agent->targetDb() ?: 'mysql']);
            $this->line("• [{$code}] ({$domainsLabel}) — " . count($sections) . ' sections');

            $scope = fn () => AiKnowledgeVector::where('module_code', $code)->where('embed_model', $embedModel);

            // หัวข้อเดิมใน DB (โมเดล embed เดียวกัน) — จับคู่ด้วยเนื้อหา ไม่ใช่ลำดับ (ประหยัดโควตา)
            $existing = $force ? collect() : $scope()
                ->where('embedding_dim', '>', 0)
                ->get(['id', 'source_key', 'content_hash', 'domain', 'title', 'content'])
                ->keyBy(fn (AiKnowledgeVector $v) => $v->fingerprint());

            $pending = [];
            foreach ($sections as $sec) {
                $hash = SchemaCatalogService::sectionHash($sec);
                $old = $existing->get($hash);
                if (!$old) {
                    $pending[] = [$sec, $hash];
                } elseif ($old->source_key !== $sec['key'] || $old->content_hash !== $hash) {
                    // เนื้อหาเดิมแต่ย้ายตำแหน่ง หรือยังไม่มี hash — ปรับแถวเดิม ใช้ vector เดิม
                    $scope()->where('source_key', $sec['key'])->where('id', '!=', $old->id)->delete();
                    AiKnowledgeVector::whereKey($old->id)->update(['source_key' => $sec['key'], 'content_hash' => $hash]);
                }
            }
            $skipped = count($sections) - count($pending);

            // บันทึกทีละหัวข้อทันที — ถ้าล้มกลางทาง (เช่น โควตา) รอบถัดไปทำต่อจากเดิม ชุดเก่ายังไม่ถูกลบ
            foreach ($pending as $done => [$sec, $hash]) {
                try {
                    $vec = $go->embed($sec['title'] . "\n" . $sec['content']);
                } catch (\Throwable $e) {
                    $this->error("  ✗ {$sec['key']}: {$e->getMessage()}");
                    $this->warn('  บันทึกไว้แล้ว ' . ($skipped + $done) . '/' . count($sections) . ' หัวข้อ — สั่งอีกครั้งจะทำต่อเฉพาะที่เหลือ');

                    return self::FAILURE;
                }
                AiKnowledgeVector::updateOrCreate(
                    [
                        'module_code' => $code,
                        'source_key' => $sec['key'],
                        'embed_model' => $embedModel,
                    ],
                    [
                        'domain' => $sec['domain'],
                        'title' => mb_substr($sec['title'], 0, 250),
                        'content' => $sec['content'],
                        'embedding' => $vec,
                        'embedding_dim' => count($vec),
                        'content_hash' => $hash,
                    ]
                )->touch();
            }
            $this->line('  embed ใหม่ ' . count($pending) . " · ข้าม (ไม่เปลี่ยน) {$skipped}");

            // ครบแล้วจึงลบหัวข้อที่ไม่มีในชุดใหม่ (เช่น ตารางที่เอาออกจาก whitelist)
            $scope()->whereNotIn('source_key', array_column($sections, 'key'))->delete();
            // ของโมเดลเก่าค้นไม่ได้แล้ว ลบเมื่อชุดใหม่ครบ
            AiKnowledgeVector::where('module_code', $code)->where('embed_model', '!=', $embedModel)->delete();
            $totalSaved += count($sections);
        }

        $this->info("เสร็จสิ้น! บันทึก Schema Vectors ทั้งหมด {$totalSaved} รายการ ({$embedModel})");

        return self::SUCCESS;
    }

    /**
     * Split a module's schema text into logical per-table/section blocks (~1,500 chars max).
     *
     * @return array<int, array{key: string, title: string, content: string}>
     */
    protected function splitSchemaSections(string $schemaText, string $defaultTitle): array
    {
        $parts = preg_split('/\n(?=(?:###|##|===|\d+\.\s*ตาราง|ตาราง\s+[a-z0-9_]+|\[))/u', $schemaText) ?: [$schemaText];
        $sections = [];

        foreach ($parts as $i => $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            $firstLine = trim(strtok($chunk, "\n") ?: $defaultTitle);
            $title = trim(ltrim($firstLine, "#= \t"));
            $key = 'section_' . ($i + 1);
            if (preg_match('/\b([a-z][a-z0-9_]{2,40})\b/i', $firstLine, $m)) {
                $key = strtolower($m[1]) . '_' . ($i + 1);
            }
            $sections[] = [
                'key' => mb_substr($key, 0, 100),
                'title' => $title ?: $defaultTitle,
                'content' => $chunk,
            ];
        }

        return $sections;
    }
}
