<?php

namespace Tests\Feature;

use App\Models\AiKnowledgeChunk;
use App\Models\AiKnowledgeDoc;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\ChatOrchestrator;
use App\Services\Ai\Contracts\LlmProviderInterface;
use App\Services\Ai\VectorRagService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ดองกี้แต่ละโมดูลรู้จักเอกสารในคลัง: ค้นเฉพาะโมดูลตัวเอง + ส่วนกลาง และค้นคลังก่อนตอบคำถามทั่วไป
 */
class DonkeyKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    private LlmProviderInterface $fake;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleRegistrySeeder::class);
        \App\Services\PermissionService::clearAllCaches();

        // ผู้ให้บริการ LLM ปลอม: embedding คงที่ (ทุกท่อนได้คะแนน 1.0), chat ตอบข้อความตายตัว
        $this->fake = new class implements LlmProviderInterface {
            public int $embedCalls = 0;
            public function chat(array $messages, array $options = []): string { return 'คำตอบจากเอกสาร'; }
            public function embed(string $text): array { $this->embedCalls++; return [1.0, 0.0, 0.0]; }
            public function testConnection(): array { return ['success' => true]; }
            public function getProviderName(): string { return 'fake'; }
        };
        $this->app->instance(VectorRagService::class, new VectorRagService($this->fake));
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
        $mra = $this->doc('mra', 'คู่มือ MRA');
        $hos = $this->doc('hosxp', 'คู่มือ HOSxP');
        $this->doc('global', 'นโยบาย รพ.');
        $rag = app(VectorRagService::class);

        $titles = collect($rag->searchAndAnswer('ขั้นตอน', null, 'mra', ['mra'])['sources'])->pluck('title')->sort()->values()->all();
        $this->assertSame(['คู่มือ MRA', 'นโยบาย รพ.'], $titles);

        // ระบุ doc_id ของโมดูลอื่น → ต้องไม่ได้เนื้อหา
        $this->assertSame([], $rag->searchAndAnswer('ขั้นตอน', $hos->id, 'mra', ['mra'])['sources']);
        $this->assertSame('คู่มือ MRA', $rag->searchAndAnswer('ขั้นตอน', $mra->id, 'mra', ['mra'])['sources'][0]['title']);

        $this->assertTrue($rag->hasSearchableChunks('mra', ['mra']));
        $this->assertTrue($rag->hasSearchableChunks('lend', ['lend']), 'เอกสารส่วนกลางใช้ได้ทุกโมดูล');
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

    public function test_organization_questions_go_to_knowledge_in_every_module(): void
    {
        $router = app(\App\Services\Ai\IntentRouter::class);
        $registry = app(\App\Services\Ai\Modules\ModuleAgentRegistry::class);
        foreach (['hosxp', 'mra', 'lend', 'hr_payroll'] as $code) {
            foreach (['วิสัยทัศน์ของโรงพยาบาลคืออะไร', 'พันธกิจของ รพ. มีอะไรบ้าง', 'เป้าหมายยุทธศาสตร์ปีนี้', 'ค่านิยมองค์กร'] as $q) {
                $this->assertSame('rag', $router->route($q, $registry->resolve($code))['intent'], "{$code}: {$q}");
            }
        }
    }

    public function test_greeting_and_modules_without_knowledge_skip_embedding(): void
    {
        $this->doc('mra', 'คู่มือ MRA');
        $rag = app(VectorRagService::class);

        // โมดูลที่ไม่มีเอกสาร (และไม่มีเอกสารส่วนกลาง) → ไม่เรียก embed
        $this->assertFalse($rag->hasSearchableChunks('lend', ['lend']));

        $router = app(\App\Services\Ai\IntentRouter::class);
        $agent = app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->resolve('mra');
        $this->assertTrue($router->route('สวัสดีครับ', $agent)['skip_rag'] ?? false);
        $this->assertTrue($router->route('อะไรก็ได้', $agent, null, null, 'general')['skip_rag'] ?? false);
        $this->assertSame(0, $this->fake->embedCalls);
    }
}
