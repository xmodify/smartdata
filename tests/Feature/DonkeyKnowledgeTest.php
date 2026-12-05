<?php

namespace Tests\Feature;

use App\Models\AiKnowledgeChunk;
use App\Models\AiKnowledgeDoc;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\ChatOrchestrator;
use App\Services\Ai\VectorRagService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ดองกี้แต่ละโมดูลรู้จักเอกสารในคลัง: ค้นเฉพาะโมดูลตัวเอง + ข้อมูล รพ. ผ่าน Go AI Service ล้วน
 */
class DonkeyKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleRegistrySeeder::class);
        \App\Services\PermissionService::clearAllCaches();
    }

    private function doc(string $module, string $title): AiKnowledgeDoc
    {
        $doc = AiKnowledgeDoc::create([
            'title' => $title, 'category' => 'คู่มือการใช้งานระบบ', 'module_code' => $module,
            'filename' => "{$title}.txt", 'file_path' => "knowledge/{$title}.txt", 'file_size' => 1,
            'file_type' => 'txt', 'status' => 'indexed',
        ]);
        AiKnowledgeChunk::create(['doc_id' => $doc->id, 'chunk_index' => 1, 'content' => "เนื้อหา {$title}", 'embedding' => [1.0, 0.0, 0.0], 'embedding_dim' => 3]);

        return $doc;
    }

    private function userWith(array $codes): User
    {
        $user = User::factory()->create(['username' => 'kb_' . implode('_', $codes), 'role' => 'user', 'active' => 'Y', 'allow_copilot' => 'Y']);
        foreach ($codes as $code) {
            DB::table('sys_user_modules')->insert(['user_id' => $user->id, 'module_id' => SysModule::where('code', $code)->value('id')]);
        }
        \App\Services\PermissionService::clearAllCaches();

        return $user;
    }

    public function test_search_never_crosses_modules_even_with_doc_id(): void
    {
        Http::fake([
            '*/v1/embed' => Http::response(['success' => true, 'embedding' => [1.0, 0.0, 0.0]], 200),
            '*/v1/complete' => Http::response(['success' => true, 'content' => 'คำตอบจากเอกสาร'], 200),
        ]);

        $mra = $this->doc('mra', 'คู่มือ MRA');
        $hos = $this->doc('hosxp', 'คู่มือ HOSxP');
        $this->doc('global', 'นโยบาย รพ.');
        $rag = app(VectorRagService::class);

        $res = $rag->searchAndAnswer('ขั้นตอน', null, 'mra', ['mra']);
        $titles = collect($res['sources'])->pluck('title')->sort()->values()->all();
        $this->assertSame(['คู่มือ MRA', 'นโยบาย รพ.'], $titles);
        $this->assertSame('คำตอบจากเอกสาร', $res['answer']);

        // ระบุ doc_id ของโมดูลอื่น → ต้องไม่ได้เนื้อหา
        $this->assertSame([], $rag->searchAndAnswer('ขั้นตอน', $hos->id, 'mra', ['mra'])['sources']);
        $this->assertSame('คู่มือ MRA', $rag->searchAndAnswer('ขั้นตอน', $mra->id, 'mra', ['mra'])['sources'][0]['title']);

        $this->assertTrue($rag->hasSearchableChunks('mra', ['mra']));
        $this->assertTrue($rag->hasSearchableChunks('lend', ['lend']), 'เอกสารข้อมูล รพ. ใช้ได้ทุกโมดูล');
    }

    public function test_general_question_uses_module_knowledge_first(): void
    {
        $doc = $this->doc('mra', 'คู่มือ MRA');
        $user = $this->userWith(['mra']);

        Http::fake([
            '*/v1/chat' => Http::response([
                'success' => true,
                'mode' => 'rag',
                'content' => 'คำตอบจากเอกสาร',
                'sources' => [[
                    'doc_id' => $doc->id,
                    'title' => 'คู่มือ MRA',
                    'chunk_index' => 1,
                    'score' => 1.0,
                    'snippet' => 'เนื้อหา คู่มือ MRA...',
                ]],
            ], 200),
        ]);

        // ไม่มีคำว่า คู่มือ/ระเบียบ แต่โมดูลมีเอกสาร → Go ค้นคลังของโมดูลแล้วตอบจากคลัง
        $res = app(ChatOrchestrator::class)->handleMessage($user, 'sess-kb-1', 'Missing กับ No ต่างกันอย่างไร', 'mra');
        $this->assertSame('rag', $res['mode']);
        $this->assertSame('คู่มือ MRA', $res['sources'][0]['title']);
    }

    public function test_modules_without_knowledge_skip_embedding(): void
    {
        Http::fake();

        $this->doc('mra', 'คู่มือ MRA');
        $rag = app(VectorRagService::class);

        // โมดูลที่ไม่มีเอกสาร (และไม่มีเอกสารข้อมูล รพ.) → ไม่เรียก Go /v1/embed
        $this->assertFalse($rag->hasSearchableChunks('lend', ['lend']));
        Http::assertNothingSent();
    }
}
