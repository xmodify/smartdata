<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AiKnowledgeDoc;
use App\Models\AiKnowledgeChunk;
use App\Models\AiKnowledgeCategory;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\VectorRagService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Exception;

class AiKnowledgeController extends Controller
{
    protected VectorRagService $ragService;

    public function __construct(VectorRagService $ragService)
    {
        $this->ragService = $ragService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $allDocs = AiKnowledgeDoc::withCount('chunks')
            ->orderBy('created_at', 'desc')
            ->get();

        $categories = AiKnowledgeCategory::withCount('docs')
            ->orderBy('name', 'asc')
            ->get();

        // ขอบเขตความรู้ = โมดูลที่มีดองกี้ประจำโมดูล (1 โมดูลหลัก = 1 ดองกี้) + องค์กรส่วนกลาง
        $modules = $this->knowledgeModules();
        $moduleMap = $modules->keyBy('code');

        // จำนวนเอกสารต่อขอบเขต — ใช้ดูว่าดองกี้โมดูลไหนยังไม่มีความรู้
        $scopeOf = fn ($doc) => $doc->module_code ?: 'global';
        $moduleStats = collect(['global' => null])->merge($moduleMap)->map(function ($mod, $code) use ($allDocs, $scopeOf) {
            $docs = $allDocs->filter(fn ($d) => $scopeOf($d) === $code);
            return ['total' => $docs->count(), 'indexed' => $docs->where('status', 'indexed')->count()];
        });

        $filterModule = (string) $request->query('module', '');
        $docs = $filterModule !== '' && $moduleStats->has($filterModule)
            ? $allDocs->filter(fn ($d) => $scopeOf($d) === $filterModule)->values()
            : $allDocs;
        if (!$moduleStats->has($filterModule)) {
            $filterModule = '';
        }

        $stats = [
            'total_docs' => $allDocs->count(),
            'indexed_docs' => $allDocs->where('status', 'indexed')->count(),
            'total_chunks' => AiKnowledgeChunk::count(),
            'total_categories' => $categories->count(),
            'active_provider' => app(GoAiClient::class)->activeProviderLabel(),
        ];

        $schemaVectors = $this->schemaVectorStats();

        // เปลี่ยนโมเดล embedding → ของเดิมค้นไม่เจอ ต้องเตือนให้สร้างใหม่
        $modelChange = [
            'modules' => collect($schemaVectors['rows'])->where('other', '>', 0)->count(),
            'docs' => $schemaVectors['embed_model'] === '' ? 0 : $allDocs->where('status', 'indexed')
                ->filter(fn ($d) => $d->embedded_model && $d->embedded_model !== $schemaVectors['embed_model'])->count(),
        ];

        return view('admin.ai.knowledge', compact('docs', 'stats', 'categories', 'modules', 'moduleMap', 'moduleStats', 'filterModule', 'schemaVectors', 'modelChange'));
    }

    /**
     * สถานะ Vector ของ schema/ตัวอย่าง SQL ต่อโมดูล (ตาราง ai_knowledge_vectors) — แยกจากเอกสารความรู้
     * ดองกี้ค้นเฉพาะ vector ที่ embed_model ตรงกับโมเดลที่ตั้งอยู่ตอนนี้
     *
     * @return array{embed_model: string, rows: array<int, array<string, mixed>>}
     */
    protected function schemaVectorStats(): array
    {
        $embedModel = (string) (app(GoAiClient::class)->buildLlmConfig()['embed_model'] ?? '');
        $rows = [];
        $hasTable = \Illuminate\Support\Facades\Schema::hasTable('ai_knowledge_vectors');

        $byModule = $hasTable
            ? \App\Models\AiKnowledgeVector::query()
                ->selectRaw('module_code, embed_model, COUNT(*) AS cnt, MAX(updated_at) AS last_at')
                ->groupBy('module_code', 'embed_model')
                ->get()
                ->groupBy('module_code')
            : collect();

        foreach (app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->allModuleAgents() as $code => $agent) {
            if (empty($agent->allowedTables())) {
                continue; // เช่น ข้อมูล รพ. — ไม่ใช้ SQL จึงไม่มี schema vector
            }
            $groups = $byModule->get($code, collect());
            $current = $groups->firstWhere('embed_model', $embedModel);
            $other = $groups->where('embed_model', '!=', $embedModel);

            // ตรวจโครงสร้างจริงเทียบเอกสาร schema (cache 5 นาที — ไม่ให้หน้านี้ถ่วงฐาน HOSxP)
            $drift = \Illuminate\Support\Facades\Cache::remember(
                "ai_schema_drift_{$code}",
                300,
                fn () => app(\App\Services\Ai\SchemaCatalogService::class)->driftReport($agent)
            );
            // เทียบจากเนื้อหาจริง ไม่ใช่เวลาแก้ไฟล์ (git pull เปลี่ยนเวลาไฟล์แม้เนื้อหาเดิม)
            $sections = app(\App\Services\Ai\SchemaCatalogService::class)->buildVectorSections($agent);
            $stored = $hasTable
                ? \App\Models\AiKnowledgeVector::where('module_code', $code)->where('embed_model', $embedModel)
                    ->where('embedding_dim', '>', 0)->get(['content_hash', 'domain', 'title', 'content'])
                    ->keyBy(fn (\App\Models\AiKnowledgeVector $v) => $v->fingerprint())
                : collect();
            $ready = count(array_filter($sections, fn ($s) => $stored->has(\App\Services\Ai\SchemaCatalogService::sectionHash($s))));

            $rows[] = [
                'expected' => count($sections),
                'ready' => $ready,
                'drift' => $drift,
                'code' => $code,
                'name' => $agent->shortName(),
                'current' => (int) ($current->cnt ?? 0),
                'other' => (int) $other->sum('cnt'),
                'other_models' => $other->pluck('embed_model')->implode(', '),
                'last_at' => $current->last_at ?? null,
            ];
        }

        return ['embed_model' => $embedModel, 'rows' => $rows, 'has_table' => $hasTable];
    }

    /**
     * สร้างเอกสารโครงสร้างตาราง HOSxP/Backoffice ใหม่จากฐานข้อมูลจริง ลง storage (ไม่ชนกับ git) — อ่านโครงสร้างเท่านั้น ไม่ดึงข้อมูลผู้ป่วย
     */
    public function refreshSchemaDocs(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        @set_time_limit(300);
        try {
            $output = new \Symfony\Component\Console\Output\BufferedOutput();
            $exit = \Illuminate\Support\Facades\Artisan::call('schema:docs', ['--out' => 'storage', '--no-stats' => true], $output);
            \App\Services\Ai\SchemaCatalogService::clearCache();
            foreach (array_keys(app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->allModuleAgents()) as $code) {
                \Illuminate\Support\Facades\Cache::forget("ai_schema_drift_{$code}");
            }

            return response()->json([
                'success' => $exit === 0,
                'message' => $exit === 0 ? 'อัปเดตเอกสารโครงสร้างจากฐานข้อมูลจริงแล้ว — กด "อัปเดตทั้งหมด" เพื่ออัปเดตความรู้ดองกี้' : 'อัปเดตเอกสารไม่สำเร็จ',
                'output' => trim($output->fetch()),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * สร้าง Vector ของ schema ให้ดองกี้ 1 โมดูลใหม่ (เรียก ai:index-schemas) — ตอบ JSON ให้ปุ่มเรียกต่อทีละโมดูลได้
     */
    public function reindexSchema(Request $request, string $module)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }
        if (!app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->has($module)) {
            return response()->json(['success' => false, 'message' => 'ไม่พบดองกี้ของโมดูลนี้'], 404);
        }

        @set_time_limit(300);
        try {
            $output = new \Symfony\Component\Console\Output\BufferedOutput();
            $exit = \Illuminate\Support\Facades\Artisan::call('ai:index-schemas', ['--module' => $module], $output);
            $text = trim($output->fetch());

            // สาเหตุจริงอยู่ในบรรทัดที่ขึ้นต้นด้วย ✗ / error ของคำสั่ง — ส่งกลับให้หน้าเว็บแสดงใต้แถว
            $reason = '';
            if ($exit !== 0) {
                $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: [])));
                $errs = array_values(array_filter($lines, fn ($l) => str_contains($l, '✗') || stripos($l, 'error') !== false || stripos($l, 'ไม่พบ') !== false || stripos($l, 'ยังไม่มี') !== false || str_contains($l, 'บันทึกไว้แล้ว')));
                $reason = trim(ltrim(implode(' | ', $errs ?: array_slice($lines, -2)), '✗ '));
            }

            return response()->json([
                'success' => $exit === 0,
                'message' => $exit === 0 ? 'อัปเดตความรู้ของโมดูลนี้เรียบร้อย' : 'สร้างไม่สำเร็จ' . ($reason !== '' ? ' — ' . $reason : ' — ตรวจว่า Go AI Service เปิดอยู่'),
                'reason' => $reason,
                'output' => $text,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * โมดูลที่เลือกเป็นขอบเขตความรู้ได้ = sys_modules ที่ active และมีดองกี้ประจำโมดูล
     */
    protected function knowledgeModules()
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('sys_modules')) {
            return collect();
        }
        $registry = app(\App\Services\Ai\Modules\ModuleAgentRegistry::class);

        return \App\Models\SysModule::where('is_active', true)->orderBy('sort_order')->get()
            ->filter(fn ($m) => $registry->has($m->code))
            ->values();
    }

    public function upload(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            // หมวดหมู่ = มาตรฐานกลางจาก default_seeds.json (ไม่มีหน้าจัดการ) — ต้องเป็นหมวดที่มีในตาราง
            'category' => ['required', 'string', \Illuminate\Validation\Rule::exists('ai_knowledge_categories', 'name')],
            'module_code' => ['required', \Illuminate\Validation\Rule::in($this->knowledgeModules()->pluck('code')->push('global')->all())],
            'document' => 'required|file|max:51200|mimes:pdf,docx,txt,md',
        ], [
            'title.required' => 'กรุณากรอกชื่อเอกสาร',
            'category.required' => 'กรุณาระบุหมวดหมู่',
            'category.exists' => 'หมวดหมู่ไม่ถูกต้อง',
            'module_code.required' => 'กรุณาเลือกขอบเขตโมดูล',
            'module_code.in' => 'ขอบเขตโมดูลไม่ถูกต้อง (ต้องเป็นข้อมูล รพ. หรือโมดูลที่มีดองกี้)',
            'document.required' => 'กรุณาเลือกไฟล์เอกสาร',
            'document.max' => 'ขนาดไฟล์ต้องไม่เกิน 50 MB',
            'document.mimes' => 'รองรับเฉพาะไฟล์ PDF, DOCX, TXT, MD เท่านั้น',
        ]);

        try {
            $file = $request->file('document');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            $size = $file->getSize();

            // Store in storage/app/public/knowledge
            $storedName = Str::uuid() . '.' . $ext;
            $path = $file->storeAs('knowledge', $storedName, 'public');

            $docData = [
                'title' => $request->input('title'),
                'category' => $request->input('category'),
                'filename' => $origName,
                'file_path' => $path,
                'file_size' => $size,
                'file_type' => $ext,
                'status' => 'unindexed',
                'uploaded_by' => auth()->id(),
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('ai_knowledge_docs', 'module_code')) {
                $docData['module_code'] = $request->input('module_code');
            }

            $doc = AiKnowledgeDoc::create($docData);

            // If user checked "Embed Immediately"
            if ($request->boolean('embed_immediately')) {
                $res = $this->ragService->indexDocument($doc);
                if (!$res['success']) {
                    return redirect()->route('admin.ai.knowledge')
                        ->with('warning', 'อัปโหลดเอกสารสำเร็จ แต่การแปลง Vector ล้มเหลว: ' . $res['message']);
                }
                return redirect()->route('admin.ai.knowledge')
                    ->with('success', "อัปโหลดและแปลง Vector เอกสาร \"{$doc->title}\" สำเร็จเรียบร้อย ({$res['chunks_count']} Chunks)");
            }

            return redirect()->route('admin.ai.knowledge')
                ->with('success', "อัปโหลดเอกสาร \"{$doc->title}\" เข้าสู่คลังเรียบร้อย (ยังไม่ได้แปลง Vector)");
        } catch (Exception $e) {
            return redirect()->route('admin.ai.knowledge')
                ->with('error', 'เกิดข้อผิดพลาดในการอัปโหลด: ' . $e->getMessage());
        }
    }

    public function embed(int $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $doc = AiKnowledgeDoc::findOrFail($id);
        $res = $this->ragService->indexDocument($doc);

        if (request()->wantsJson()) {
            return response()->json($res);
        }

        if ($res['success']) {
            return redirect()->route('admin.ai.knowledge')
                ->with('success', "แปลง Vector สำหรับ \"{$doc->title}\" สำเร็จ! ({$res['chunks_count']} Chunks)");
        }

        return redirect()->route('admin.ai.knowledge')
            ->with('error', "แปลง Vector ล้มเหลว: " . $res['message']);
    }

    public function reEmbedAll()
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $result = $this->ragService->reEmbedAll();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Re-Embed เอกสารทั้งหมดเรียบร้อย (สำเร็จ {$result['success_count']} / {$result['total']} เล่ม)",
                'details' => $result
            ]);
        }

        return redirect()->route('admin.ai.knowledge')
            ->with('success', "Re-Embed สำเร็จ {$result['success_count']} จากทั้งหมด {$result['total']} เอกสาร");
    }

    public function destroy(int $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $doc = AiKnowledgeDoc::findOrFail($id);
        $title = $doc->title;
        $doc->deleteWithFiles();

        return redirect()->route('admin.ai.knowledge')
            ->with('success', "ลบเอกสาร \"{$title}\" พร้อมไฟล์และ Vector เรียบร้อยแล้ว (Cascade Delete สะอาด 100%)");
    }

    public function testSearch(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $query = $request->input('query', '');
        if (empty(trim($query))) {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความค้นหา']);
        }

        $result = $this->ragService->searchAndAnswer($query);
        return response()->json($result);
    }
}
