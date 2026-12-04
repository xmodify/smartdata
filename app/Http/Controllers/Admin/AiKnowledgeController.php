<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AiKnowledgeDoc;
use App\Models\AiKnowledgeChunk;
use App\Models\AiKnowledgeCategory;
use App\Services\Ai\VectorRagService;
use App\Services\Ai\AiManager;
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
            'active_provider' => AiManager::getActiveProvider()->getProviderName()
        ];

        return view('admin.ai.knowledge', compact('docs', 'stats', 'categories', 'modules', 'moduleMap', 'moduleStats', 'filterModule'));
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
            'module_code.in' => 'ขอบเขตโมดูลไม่ถูกต้อง (ต้องเป็นองค์กรส่วนกลาง หรือโมดูลที่มีดองกี้)',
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
