<?php

namespace Tests\Feature;

use App\Models\AiKnowledgeVector;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndexAiSchemasSkipUnchangedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
        \App\Services\PermissionService::clearAllCaches();
    }

    private function embedCalls(): int
    {
        return Http::recorded(fn (Request $r) => str_contains($r->url(), '/v1/embed'))->count();
    }

    public function test_reindex_endpoint_returns_real_failure_reason(): void
    {
        $admin = \App\Models\User::factory()->create(['username' => 'rx_admin', 'role' => 'admin', 'active' => 'Y', 'allow_copilot' => 'Y']);
        Http::fake(['*' => Http::response(['success' => false, 'message' => 'quota exceeded'], 429)]);

        $res = $this->actingAs($admin)->postJson(route('admin.ai.knowledge.schema_reindex', ['module' => 'hosxp']))->assertOk();

        $this->assertFalse($res->json('success'));
        $this->assertStringContainsString('quota exceeded', $res->json('message'));
        $this->assertStringContainsString('quota exceeded', $res->json('reason'));
    }

    public function test_quota_failure_keeps_progress_and_next_run_finishes_the_rest(): void
    {
        $calls = 0;
        $limit = 3;
        Http::fake(function () use (&$calls, &$limit) {
            return ++$calls <= $limit
                ? Http::response(['success' => true, 'embedding' => [0.1, 0.2, 0.3]], 200)
                : Http::response(['success' => false, 'message' => 'quota exceeded'], 429);
        });

        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(1);
        $this->assertSame(3, AiKnowledgeVector::where('module_code', 'complain')->count());

        $limit = PHP_INT_MAX;
        $calls = 0;
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $total = AiKnowledgeVector::where('module_code', 'complain')->count();
        $this->assertSame($total - 3, $calls);
    }

    public function test_moved_sections_are_reused_and_web_button_does_not_force(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'embedding' => [0.1, 0.2, 0.3]], 200)]);
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $total = AiKnowledgeVector::where('module_code', 'complain')->count();

        // ชุดที่เก็บด้วยคีย์แบบเดิม (ตามลำดับ) ต้องใช้ vector เดิมได้ ไม่เรียก embed ซ้ำ
        AiKnowledgeVector::where('module_code', 'complain')->get()->each(fn ($v, $i) => $v->update(['source_key' => 'example_' . ($i + 1)]));
        $before = $this->embedCalls();
        $admin = \App\Models\User::factory()->create(['username' => 'btn_admin', 'role' => 'admin', 'active' => 'Y']);

        $this->actingAs($admin)->postJson(route('admin.ai.knowledge.schema_reindex', ['module' => 'complain']))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSame($before, $this->embedCalls());
        $this->assertSame($total, AiKnowledgeVector::where('module_code', 'complain')->count());
        $this->actingAs($admin)->get(route('admin.ai.knowledge'))->assertOk()
            ->assertDontSee('สร้างไม่ครบ')
            ->assertDontSee('ใหม่กว่า vector')
            ->assertSee(DateThai(now()->toDateString()));
    }

    public function test_indexing_is_counted_in_embedding_quota_and_survives_cache_clear(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'embedding' => [0.1, 0.2, 0.3]], 200)]);
        \App\Models\AiSetting::set('active_provider', 'gemini');
        \App\Models\AiSetting::set('gemini_embed_model', 'embed-model');

        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        \Illuminate\Support\Facades\Cache::flush(); // เหมือน optimize:clear ตอน Update Version

        $quota = app(\App\Services\Ai\GeminiQuota::class);
        $this->assertSame($this->embedCalls(), $quota->usedToday('embed-model'));
        $this->assertGreaterThan(0, $quota->usedToday('embed-model'));
    }

    public function test_vectors_built_before_content_hash_existed_are_not_embedded_again(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'embedding' => [0.1, 0.2, 0.3]], 200)]);
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $total = AiKnowledgeVector::where('module_code', 'complain')->count();
        AiKnowledgeVector::where('module_code', 'complain')->update(['content_hash' => null]);
        $before = $this->embedCalls();
        $admin = \App\Models\User::factory()->create(['username' => 'old_admin', 'role' => 'admin', 'active' => 'Y']);

        // หน้าเว็บต้องนับเป็นปัจจุบันได้เลย ยังไม่ต้องกดอะไร
        $this->actingAs($admin)->get(route('admin.ai.knowledge'))->assertOk()->assertDontSee('สร้างไม่ครบ');

        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $this->assertSame($before, $this->embedCalls());
        $this->assertSame($total, AiKnowledgeVector::where('module_code', 'complain')->whereNotNull('content_hash')->count());
    }

    public function test_changing_embed_model_warns_and_upgrade_waits_for_the_admin(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'embedding' => [0.1, 0.2, 0.3]], 200)]);
        $programmer = \App\Models\User::factory()->create([
            'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME, 'role' => 'admin', 'active' => 'Y',
        ]);
        \App\Models\AiSetting::set('active_provider', 'gemini');
        \App\Models\AiSetting::set('gemini_embed_model', 'embed-old');
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $total = AiKnowledgeVector::where('module_code', 'complain')->count();

        // บันทึกโดยไม่เปลี่ยนโมเดล → ไม่เตือน
        $this->actingAs($programmer)->post(route('admin.ai.settings.update'), ['gemini_embed_model' => 'embed-old'])
            ->assertSessionMissing('warning');
        $this->actingAs($programmer)->post(route('admin.ai.settings.update'), ['gemini_embed_model' => 'embed-new'])
            ->assertSessionHas('warning');

        $this->actingAs($programmer)->get(route('admin.ai.knowledge'))->assertOk()->assertSee('โมเดล Embedding เปลี่ยนเป็น');

        // Update Version ต้องไม่สร้างใหม่เอง ทั้งโมดูลที่ค้างโมเดลเก่าและโมดูลที่ยังไม่เคยสร้าง
        $before = $this->embedCalls();
        foreach (['complain', 'lend'] as $module) {
            $this->actingAs($programmer)
                ->postJson(route('admin.upgrade_structure'), ['step' => "index_ai_schemas_{$module}"])
                ->assertOk()->assertJsonPath('success', true);
        }
        $this->assertSame($before, $this->embedCalls());

        // ผู้ดูแลกดอัปเดตเอง → สร้างด้วยโมเดลใหม่ ลบของเก่า และคำเตือนหายไป
        $this->actingAs($programmer)->postJson(route('admin.ai.knowledge.schema_reindex', ['module' => 'complain']))
            ->assertJsonPath('success', true);
        $this->assertSame($before + $total, $this->embedCalls());
        $this->assertSame(0, AiKnowledgeVector::where('embed_model', 'embed-old')->count());
        $this->actingAs($programmer)->get(route('admin.ai.knowledge'))->assertDontSee('โมเดล Embedding เปลี่ยนเป็น');
    }

    public function test_second_run_skips_unchanged_sections_and_force_reembeds_all(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'embedding' => [0.1, 0.2, 0.3]], 200)]);

        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $total = AiKnowledgeVector::where('module_code', 'complain')->count();
        $this->assertGreaterThan(0, $total);
        $this->assertSame($total, $this->embedCalls());
        $this->assertSame(0, AiKnowledgeVector::where('module_code', 'complain')->whereNull('content_hash')->count());

        // รันซ้ำโดยไม่มีอะไรเปลี่ยน → ไม่เรียก embed เพิ่ม
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $this->assertSame($total, $this->embedCalls());
        $this->assertSame($total, AiKnowledgeVector::where('module_code', 'complain')->count());

        // หัวข้อหนึ่งเปลี่ยนเนื้อหา (hash ไม่ตรง) → embed เฉพาะหัวข้อนั้น
        AiKnowledgeVector::where('module_code', 'complain')->orderBy('id')->first()->update(['content_hash' => str_repeat('0', 64)]);
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $this->assertSame($total + 1, $this->embedCalls());

        // หัวข้อที่ไม่มีในชุดใหม่แล้วต้องถูกลบ
        $embedModel = AiKnowledgeVector::where('module_code', 'complain')->value('embed_model');
        AiKnowledgeVector::create([
            'module_code' => 'complain', 'domain' => 'mysql', 'source_key' => 'stale_section', 'title' => 'stale',
            'content' => 'x', 'embedding' => [0.1], 'embedding_dim' => 1, 'embed_model' => $embedModel,
        ]);
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(0);
        $this->assertSame(0, AiKnowledgeVector::where('source_key', 'stale_section')->count());

        // --force → embed ใหม่ทุกหัวข้อ
        $before = $this->embedCalls();
        $this->artisan('ai:index-schemas', ['--module' => 'complain', '--force' => true])->assertExitCode(0);
        $this->assertSame($before + $total, $this->embedCalls());
    }
}
