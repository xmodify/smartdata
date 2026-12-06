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
