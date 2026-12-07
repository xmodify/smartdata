<?php

namespace Tests\Feature;

use App\Models\AiKnowledgeDoc;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * คลังความรู้ดองกี้: ขอบเขต = โมดูลที่มีดองกี้ + องค์กรส่วนกลาง, หมวดหมู่ = ประเภทเอกสาร
 */
class AiKnowledgeScopeTest extends TestCase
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

    private function admin(): User
    {
        return User::factory()->create(['username' => 'kb_admin', 'role' => 'admin', 'active' => 'Y']);
    }

    public function test_categories_are_a_seed_managed_standard(): void
    {
        // production ที่มีหมวดเดิมแต่คำอธิบายเก่า → ปุ่มอัปเกรดต้องเติมหมวดที่ขาดและอัปเดตคำอธิบายจาก JSON
        DB::table('ai_knowledge_categories')->insert(['name' => 'แนวทางการรักษา CPG', 'description' => 'เก่า', 'color' => '#000000', 'icon' => 'fa-folder']);
        (new DatabaseSeeder())->syncJsonSeeds();

        $rows = DB::table('ai_knowledge_categories')->get()->keyBy('name');
        foreach (['แนวทางการรักษา CPG', 'ระเบียบ / ประกาศ / คำสั่ง', 'คู่มือการใช้งานระบบ', 'SOP / WI', 'เกณฑ์ / ตัวชี้วัด', 'นโยบาย / แผนยุทธศาสตร์'] as $n) {
            $this->assertTrue($rows->has($n), "ขาดหมวด {$n}");
        }
        $this->assertCount(6, $rows);
        $this->assertNotSame('เก่า', $rows['แนวทางการรักษา CPG']->description);

        // ไม่มีหน้า/route จัดการหมวดหมู่แล้ว
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.ai.knowledge.categories.store'));
        $this->actingAs($this->admin())->get(route('admin.ai.knowledge'))->assertOk()->assertDontSee('จัดการหมวดหมู่');
    }

    public function test_upload_requires_a_valid_donkey_module_scope(): void
    {
        Storage::fake(AiKnowledgeDoc::DISK);
        Storage::fake('public');
        (new DatabaseSeeder())->syncJsonSeeds();
        $admin = $this->admin();
        $base = [
            'title' => 'คู่มือทดสอบ',
            'category' => 'คู่มือการใช้งานระบบ',
            'document' => UploadedFile::fake()->create('manual.txt', 1, 'text/plain'),
        ];

        // ไม่เลือก / โมดูลที่ไม่มีอยู่จริง → ไม่ผ่าน
        foreach ([null, 'not_a_module'] as $code) {
            $this->actingAs($admin)
                ->post(route('admin.ai.knowledge.upload'), $base + ($code ? ['module_code' => $code] : []))
                ->assertSessionHasErrors('module_code');
        }
        // หมวดหมู่ที่ไม่มีในมาตรฐาน → ไม่ผ่าน
        $this->actingAs($admin)
            ->post(route('admin.ai.knowledge.upload'), array_merge($base, ['module_code' => 'mra', 'category' => 'หมวดที่ไม่มี']))
            ->assertSessionHasErrors('category');
        $this->assertSame(0, AiKnowledgeDoc::count());

        // โมดูลที่มีดองกี้ / ส่วนกลาง → ผ่าน
        foreach (['mra', 'global'] as $code) {
            $this->actingAs($admin)
                ->post(route('admin.ai.knowledge.upload'), array_merge($base, [
                    'module_code' => $code,
                    'document' => UploadedFile::fake()->create("{$code}.txt", 1, 'text/plain'),
                ]))
                ->assertSessionHasNoErrors();
        }
        $this->assertEqualsCanonicalizing(['mra', 'global'], AiKnowledgeDoc::pluck('module_code')->all());
        $this->assertCount(2, Storage::disk(AiKnowledgeDoc::DISK)->allFiles('knowledge'));
        $this->assertSame([], Storage::disk('public')->allFiles('knowledge'));
    }

    public function test_upgrade_moves_old_public_files_to_private_storage(): void
    {
        Storage::fake(AiKnowledgeDoc::DISK);
        Storage::fake('public');
        // บัญชีผู้ดูแลโปรแกรมเท่านั้นที่กดอัปเกรดได้
        $super = User::factory()->create(['username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME, 'role' => 'admin', 'active' => 'Y']);
        Storage::disk('public')->put('knowledge/old.md', 'แผนยุทธศาสตร์');
        $doc = AiKnowledgeDoc::create([
            'title' => 'แผน', 'category' => 'นโยบาย / แผนยุทธศาสตร์', 'filename' => 'แผน.md',
            'file_path' => 'knowledge/old.md', 'file_size' => 10, 'file_type' => 'md',
            'status' => 'failed', 'uploaded_by' => $super->id, 'module_code' => 'global',
        ]);
        $this->assertSame('แผนยุทธศาสตร์', file_get_contents($doc->storage_path)); // ยังอ่านได้ก่อนย้าย

        $steps = $this->actingAs($super)->postJson(route('admin.upgrade_structure'), ['action' => 'get_steps'])->assertOk();
        $this->assertContains('secure_knowledge_files', array_column($steps->json('steps'), 'id'));
        $this->actingAs($super)->postJson(route('admin.upgrade_structure'), ['step' => 'secure_knowledge_files'])
            ->assertOk()->assertJsonPath('message', 'ย้ายไฟล์แล้ว 1 ไฟล์');

        Storage::disk('public')->assertMissing('knowledge/old.md');
        Storage::disk(AiKnowledgeDoc::DISK)->assertExists('knowledge/old.md');
        $this->assertSame('แผนยุทธศาสตร์', file_get_contents($doc->storage_path));
        $this->actingAs($super)->get(route('ai.knowledge.download', $doc->id))->assertOk();

        $doc->deleteWithFiles();
        Storage::disk(AiKnowledgeDoc::DISK)->assertMissing('knowledge/old.md');
    }

    public function test_embedding_resumes_after_rate_limit_and_keeps_old_vectors(): void
    {
        Storage::fake(AiKnowledgeDoc::DISK);
        Storage::fake('public');
        $admin = $this->admin();
        Storage::disk(AiKnowledgeDoc::DISK)->put('knowledge/long.txt', str_repeat('แผนยุทธศาสตร์ของโรงพยาบาล ', 80));
        $doc = AiKnowledgeDoc::create([
            'title' => 'แผน', 'category' => 'คู่มือการใช้งานระบบ', 'filename' => 'long.txt',
            'file_path' => 'knowledge/long.txt', 'file_size' => 10, 'file_type' => 'txt',
            'status' => 'unindexed', 'uploaded_by' => $admin->id, 'module_code' => 'global',
        ]);
        \App\Models\AiSetting::set('active_provider', 'gemini');

        $calls = 0;
        $failFrom = 3;
        $error = 'Quota exceeded: Embed content requests per minute. Please retry in 30.5s.';
        \Illuminate\Support\Facades\Http::fake(function () use (&$calls, &$failFrom, &$error) {
            return ++$calls >= $failFrom
                ? \Illuminate\Support\Facades\Http::response(['success' => false, 'message' => $error], 429)
                : \Illuminate\Support\Facades\Http::response(['success' => true, 'embedding' => [0.1, 0.2]]);
        });
        $embed = fn () => $this->actingAs($admin)->postJson(route('admin.ai.knowledge.embed', $doc->id))->assertOk();

        // ชนโควตาต่อนาทีที่ท่อนที่ 3 → พักไว้ บอกให้รอ
        $first = $embed()->assertJson(['success' => false, 'partial' => true, 'done' => 2, 'wait' => 32, 'kept_old' => false]);
        $total = $first->json('total');
        $this->assertGreaterThan(2, $total);
        $this->assertSame('unindexed', $doc->fresh()->status);

        // เรียกต่อ → แปลงเฉพาะท่อนที่เหลือ
        $failFrom = PHP_INT_MAX;
        $calls = 0;
        $embed()->assertJson(['success' => true, 'chunks_count' => $total]);
        $this->assertSame($total - 2, $calls);
        $this->assertSame($total, $doc->chunks()->count());

        // แปลงใหม่แล้วโควตารายวันเต็ม → ไม่รอ และของเดิมยังอยู่
        $calls = 0;
        $failFrom = 1;
        $error = 'Embed content requests per day limit exceeded. Please retry in 4h25m52s.';
        $embed()->assertJson(['success' => false, 'kept_old' => true])->assertJsonMissingPath('partial');
        $this->assertSame($total, $doc->chunks()->count());
        $this->assertSame('indexed', $doc->fresh()->status);
    }

    public function test_upload_with_immediate_embed_hands_over_to_progress_popup(): void
    {
        Storage::fake(AiKnowledgeDoc::DISK);
        \Illuminate\Support\Facades\Http::fake();
        (new DatabaseSeeder())->syncJsonSeeds();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.ai.knowledge.upload'), [
            'title' => 'เล่มหนา', 'category' => 'SOP / WI', 'module_code' => 'global', 'embed_immediately' => '1',
            'document' => UploadedFile::fake()->create('big.txt', 1, 'text/plain'),
        ])->assertSessionHas('embed_doc')->assertSessionMissing('success');

        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->actingAs($admin)->get(route('admin.ai.knowledge'))->assertOk()->assertSee('เพิ่งอัปโหลดและเลือก', false);
    }

    public function test_index_shows_per_module_stats_and_filters(): void
    {
        $admin = $this->admin();
        foreach (['mra' => 'indexed', 'hosxp' => 'unindexed'] as $code => $status) {
            AiKnowledgeDoc::create([
                'title' => "doc-{$code}", 'category' => 'คู่มือการใช้งานระบบ', 'filename' => "{$code}.txt",
                'file_path' => "knowledge/{$code}.txt", 'file_size' => 10, 'file_type' => 'txt',
                'status' => $status, 'uploaded_by' => $admin->id, 'module_code' => $code,
            ]);
        }

        $all = $this->actingAs($admin)->get(route('admin.ai.knowledge'))->assertOk();
        $stats = $all->viewData('moduleStats');
        $this->assertSame(['total' => 1, 'indexed' => 1], $stats['mra']);
        $this->assertSame(['total' => 1, 'indexed' => 0], $stats['hosxp']);
        $this->assertSame(['total' => 0, 'indexed' => 0], $stats['global']);
        $this->assertTrue($stats->has('welfare'), 'welfare มี WelfareAgent แล้ว ต้องเป็นขอบเขตความรู้ได้');
        $this->assertFalse($stats->has('not_a_module'), 'โมดูลที่ไม่มีดองกี้ต้องไม่เป็นขอบเขตความรู้');
        $all->assertSee('ความรู้ของดองกี้แต่ละโมดูล');

        $filtered = $this->actingAs($admin)->get(route('admin.ai.knowledge', ['module' => 'mra']))->assertOk();
        $this->assertSame(['doc-mra'], $filtered->viewData('docs')->pluck('title')->all());
    }
}
