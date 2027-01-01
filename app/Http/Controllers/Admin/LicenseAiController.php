<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseAiDoc;
use App\Models\LicenseProgram;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\LicenseAiKnowledgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * จัดการ AI & Key และคลังเอกสาร/Vector กลาง แยกตามโปรแกรมในระบบ License (super_admin)
 * พร้อม API สาธารณะ POST /license/ai/search ให้โปรแกรมลูกค้าค้นหา Vector ของโปรแกรมตนเอง
 */
class LicenseAiController extends Controller
{
    public function __construct(
        protected LicenseAiKnowledgeService $knowledge,
        protected GoAiClient $go
    ) {
    }

    protected function denyIfNotSuperAdmin(): void
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }
    }

    /** บันทึกค่ากลาง AI ของโปรแกรม (ไม่ทับคีย์เดิมถ้าเว้นว่าง ยกเว้นติ๊ก clear_ai_key) */
    public function saveProgramAi(Request $request, $id)
    {
        $this->denyIfNotSuperAdmin();
        $program = LicenseProgram::findOrFail($id);

        $data = $request->validate([
            'ai_provider' => 'nullable|string|in:openai_compatible,onprem',
            'ai_api_url' => 'nullable|string|max:255',
            'ai_api_key' => 'nullable|string|max:1000',
            'ai_model_fast' => 'nullable|string|max:120',
            'ai_model_deep' => 'nullable|string|max:120',
            'clear_ai_key' => 'nullable|in:1',
        ]);

        $program->ai_api_url = rtrim(trim((string) ($data['ai_api_url'] ?? '')), '/') ?: null;
        $program->ai_model_fast = trim((string) ($data['ai_model_fast'] ?? '')) ?: null;
        $program->ai_model_deep = trim((string) ($data['ai_model_deep'] ?? '')) ?: null;
        // Default safe provider for external hospitals; each hospital picks its own mode in the table below.
        $program->ai_provider = 'openai_compatible';

        if (!empty($data['clear_ai_key'])) {
            $program->ai_api_key = null;
        } elseif (trim((string) ($data['ai_api_key'] ?? '')) !== '') {
            $program->ai_api_key = trim((string) $data['ai_api_key']);
        }

        $program->save();

        return redirect(route('license.index', ['ai_program_id' => $program->id]) . '#ai-hub')
            ->with('success', "บันทึกค่ากลาง AI สำหรับโปรแกรม {$program->name} เรียบร้อยแล้ว");
    }

    /** ดึงรายชื่อโมเดล Chat (Fast / Deep) จาก URL + Key (ใช้คีย์จากฟอร์มก่อน ถ้าว่างใช้คีย์ที่บันทึกไว้) */
    public function listProgramModels(Request $request, $id)
    {
        $this->denyIfNotSuperAdmin();
        $program = LicenseProgram::findOrFail($id);

        $url = rtrim(trim((string) ($request->input('ai_api_url') ?: $program->ai_api_url)), '/');
        $key = trim((string) $request->input('ai_api_key', ''));
        if ($key === '') {
            try {
                $key = trim((string) ($program->ai_api_key ?? ''));
            } catch (\Throwable) {
                $key = '';
            }
        }

        if ($url === '') {
            return response()->json([
                'success' => false,
                'message' => 'กรุณากรอก AI Base URL ก่อนกดดึงโมเดล',
            ], 422);
        }

        try {
            $res = $this->go->listModels([
                'active_provider' => 'gb10',
                'gb10_base_url' => $url,
                'gb10_api_key' => $key,
            ]);
            $chatModels = array_values(array_map(fn ($m) => [
                'id' => (string) ($m['id'] ?? $m['name'] ?? ''),
                'name' => (string) ($m['name'] ?? $m['id'] ?? ''),
            ], (array) ($res['chat_models'] ?? [])));
            $chatModels = array_values(array_filter($chatModels, fn ($m) => $m['id'] !== ''));

            if (empty($chatModels)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบโมเดล Chat จาก endpoint นี้',
                ]);
            }

            return response()->json([
                'success' => true,
                'models' => $chatModels,
                'message' => 'พบ ' . count($chatModels) . ' โมเดล (เลือก Fast / Deep แล้วกดบันทึกได้เลย)',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ดึงรายชื่อโมเดลไม่สำเร็จ: ' . $e->getMessage(),
            ]);
        }
    }

    /** ทดสอบการเชื่อมต่อ Fast & Deep ของโปรแกรมที่เลือก (รองรับค่าจากฟอร์มหรือค่าที่บันทึกไว้) */
    public function testProgramAi(Request $request, $id)
    {
        $this->denyIfNotSuperAdmin();
        $program = LicenseProgram::findOrFail($id);

        $url = rtrim(trim((string) ($request->input('ai_api_url') ?: $program->ai_api_url)), '/');
        $fast = trim((string) ($request->input('ai_model_fast') ?: $program->ai_model_fast));
        $deep = trim((string) ($request->input('ai_model_deep') ?: $program->ai_model_deep ?: $fast));
        $key = trim((string) $request->input('ai_api_key', ''));
        if ($key === '') {
            try {
                $key = trim((string) ($program->ai_api_key ?? ''));
            } catch (\Throwable) {
                $key = '';
            }
        }

        if ($url === '' || $fast === '') {
            return response()->json([
                'success' => false,
                'message' => 'กรุณากรอก AI Base URL และเลือก Fast Model ของโปรแกรมนี้ก่อนทดสอบ',
            ]);
        }

        try {
            $res = $this->go->testConnection([
                'active_provider' => 'gb10',
                'gb10_base_url' => $url,
                'gb10_api_key' => $key,
                'gb10_model_fast' => $fast,
                'gb10_model_deep' => $deep,
            ], true, false);

            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ทดสอบเชื่อมต่อไม่สำเร็จ: ' . $e->getMessage(),
            ]);
        }
    }

    /** บันทึก AI Provider / Key เฉพาะหน่วยงาน (เว้นว่าง = ใช้ค่ากลางโปรแกรม) */
    public function saveLicenseAi(Request $request, $id)
    {
        $this->denyIfNotSuperAdmin();
        $license = License::findOrFail($id);

        $data = $request->validate([
            'ai_provider' => 'nullable|string|in:openai_compatible,onprem',
            'ai_api_key' => 'nullable|string|max:1000',
            'clear_ai_key' => 'nullable|in:1',
        ]);

        $license->ai_provider = trim((string) ($data['ai_provider'] ?? '')) ?: null;
        if (!empty($data['clear_ai_key'])) {
            $license->ai_api_key = null;
        } elseif (trim((string) ($data['ai_api_key'] ?? '')) !== '') {
            $license->ai_api_key = trim((string) $data['ai_api_key']);
        }
        $license->save();

        return response()->json([
            'success' => true,
            'message' => "บันทึกการตั้งค่า AI เฉพาะ {$license->customer_name} สำเร็จ",
            'ai_provider' => $license->ai_provider,
            'masked_key' => $license->masked_ai_key,
        ]);
    }

    /** อัปโหลดเอกสารกลางสำหรับทำ Vector ของโปรแกรมนั้น (เก็บใน private disk) */
    public function uploadDoc(Request $request, $id)
    {
        $this->denyIfNotSuperAdmin();
        $program = LicenseProgram::findOrFail($id);

        $request->validate([
            'document' => 'required|file|max:51200',
            'title' => 'nullable|string|max:255',
        ], [
            'document.required' => 'กรุณาเลือกไฟล์เอกสาร',
            'document.max' => 'ขนาดไฟล์ต้องไม่เกิน 50 MB',
        ]);

        $file = $request->file('document');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'docx', 'txt', 'md'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'รองรับเฉพาะไฟล์ .pdf, .docx, .txt, .md เท่านั้น',
            ], 422);
        }

        $origName = $file->getClientOriginalName();
        $title = trim((string) $request->input('title')) ?: pathinfo($origName, PATHINFO_FILENAME);
        $safeFile = Str::uuid()->toString() . '.' . $ext;
        $relPath = $file->storeAs("license_ai_docs/{$program->code}", $safeFile, 'local');

        $doc = LicenseAiDoc::create([
            'program_id' => $program->id,
            'title' => $title,
            'filename' => $origName,
            'file_path' => $relPath,
            'file_type' => $ext,
            'file_size' => (int) $file->getSize(),
            'status' => 'pending',
            'uploaded_by' => auth()->id(),
        ]);

        $idx = $this->knowledge->indexDocument($doc);

        return response()->json(array_merge($idx, ['doc_id' => $doc->id]));
    }

    /** Re-Embed เอกสารกลางของโปรแกรม */
    public function reindexDoc($docId)
    {
        $this->denyIfNotSuperAdmin();
        $doc = LicenseAiDoc::findOrFail($docId);

        return response()->json($this->knowledge->indexDocument($doc));
    }

    /** ลบเอกสารและ Vector ของเอกสารนั้น */
    public function deleteDoc($docId)
    {
        $this->denyIfNotSuperAdmin();
        $doc = LicenseAiDoc::findOrFail($docId);

        if ($doc->file_path && Storage::disk('local')->exists($doc->file_path)) {
            Storage::disk('local')->delete($doc->file_path);
        }
        $doc->delete();

        return response()->json(['success' => true, 'message' => 'ลบเอกสารและ Vector เรียบร้อยแล้ว']);
    }

    /** ทดสอบค้นหาเอกสารกลางจากหน้า Admin */
    public function testSearch(Request $request, $id)
    {
        $this->denyIfNotSuperAdmin();
        $program = LicenseProgram::findOrFail($id);
        $q = trim((string) $request->input('query', ''));
        if ($q === '') {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกคำค้น'], 422);
        }
        if (!$this->knowledge->isSafeQuery($q)) {
            return response()->json(['success' => false, 'message' => 'คำค้นมีข้อมูลส่วนบุคคล (PDPA) ไม่อนุญาตให้ค้นหา'], 422);
        }

        return response()->json([
            'success' => true,
            'results' => $this->knowledge->search($program->id, $q, 5),
        ]);
    }

    /**
     * Public API (License-authenticated, throttled):
     * POST /license/ai/search
     * ให้โปรแกรมลูก (RiMS / MySQL Manage / NursePlus) ค้นหา Vector กลางของโปรแกรมตนเองโดยไม่เปิด /v1/embeddings
     */
    public function publicSearch(Request $request)
    {
        $programCode = trim((string) $request->input('program_code', 'rims_license'));
        $licenseKey = trim((string) $request->input('license_key', ''));
        $hcode = trim((string) $request->input('hcode', $request->input('hospcode', '')));
        $hardwareId = trim((string) $request->input('hardware_id', ''));
        $question = trim((string) $request->input('question', ''));
        $topK = max(1, min((int) $request->input('top_k', 5), 10));
        $scope = strtolower(trim((string) $request->input('scope', 'docs'))); // docs | hosxp_schema | all

        if ($programCode === '' || $licenseKey === '') {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }
        if ($question === '' || mb_strlen($question) > 500) {
            return response()->json(['success' => false, 'message' => 'Invalid question.'], 422);
        }
        if (!in_array($scope, ['docs', 'hosxp_schema', 'all'], true)) {
            $scope = 'docs';
        }

        $program = LicenseProgram::where('code', $programCode)->first();
        if (!$program) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        // Strict authentication: NEVER allow hcode-only fallback (prevents CWE-287 auth bypass)
        $license = License::where('program_id', $program->id)
            ->where('license_key', $licenseKey)
            ->first();

        if (!$license || !hash_equals((string) $license->license_key, $licenseKey) || $license->status !== 'active' || $license->isExpired()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }
        // When a license is bound to an hcode, require the caller to send the exact matching hcode
        if (!empty($license->hcode) && ($hcode === '' || !hash_equals((string) $license->hcode, $hcode))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }
        if (!empty($license->hardware_id) && $hardwareId !== '' && !hash_equals((string) $license->hardware_id, $hardwareId)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        // ถ้าโปรแกรมนี้มีโมดูล ai_knowledge ต้องตรวจว่าสิทธิ์โมดูลยัง Active อยู่
        if ($program->modules()->where('code', 'ai_knowledge')->exists() && ($license->license_type ?? 'full') !== 'full') {
            $modActive = $license->activatedModules()
                ->where('code', 'ai_knowledge')
                ->wherePivot('status', 'active')
                ->get()
                ->contains(fn ($m) => !$m->pivot->expired_at || !Carbon::parse($m->pivot->expired_at)->isPast());
            if (!$modActive) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
        }

        if (!$this->knowledge->isSafeQuery($question)) {
            return response()->json(['success' => false, 'message' => 'PDPA: ห้ามส่งข้อมูลส่วนบุคคล (HN/AN/VN/CID/เบอร์โทร/อีเมล) เพื่อค้นหาเอกสารกลาง'], 422);
        }

        try {
            $results = match ($scope) {
                'hosxp_schema' => $this->knowledge->searchHosxpSchema($question, $topK),
                'all' => (function () use ($program, $question, $topK) {
                    $merged = array_merge(
                        $this->knowledge->search($program->id, $question, $topK),
                        $this->knowledge->searchHosxpSchema($question, $topK)
                    );
                    usort($merged, fn ($a, $b) => ($b['score'] ?? 0) <=> ($a['score'] ?? 0));
                    return array_slice($merged, 0, max(1, min($topK, 10)));
                })(),
                default => $this->knowledge->search($program->id, $question, $topK),
            };
            return response()->json([
                'success' => true,
                'program_code' => $program->code,
                'scope' => $scope,
                'results' => $results,
            ]);
        } catch (\Throwable $e) {
            Log::warning('license.ai.search failed: ' . $e->getMessage(), ['program' => $programCode]);
            return response()->json(['success' => false, 'message' => 'Search unavailable.'], 500);
        }
    }
}
