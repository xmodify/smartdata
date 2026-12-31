<?php

namespace Tests\Feature;

use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\GoAiClient;
use App\Services\PermissionService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Mockery;
use Tests\TestCase;

class SchemaExplorerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
    }

    private function createUser(string $username, string $role = 'user'): User
    {
        return User::factory()->create([
            'username' => $username,
            'role' => $role,
            'active' => 'Y',
        ]);
    }

    public function test_schema_explorer_is_super_admin_only(): void
    {
        $super = $this->createUser(PermissionService::superAdminUsername(), 'admin');
        $admin = $this->createUser('second_admin', 'admin');
        $staff = $this->createUser('regular_staff', 'user');

        // Only the configured super admin account passes isSuperAdminUser()
        $this->assertTrue(PermissionService::isSuperAdminUser($super));
        $this->assertFalse(PermissionService::isSuperAdminUser($admin));

        $adminMod = SysModule::where('code', 'admin')->firstOrFail();
        DB::table('sys_user_modules')->insert([
            ['user_id' => $super->id, 'module_id' => $adminMod->id],
            ['user_id' => $admin->id, 'module_id' => $adminMod->id],
        ]);

        $this->actingAs($staff)->get(route('admin.ai.schema_explorer'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.ai.schema_explorer'))->assertStatus(403);
        $this->actingAs($admin)->getJson(route('admin.ai.schema_explorer.tables', ['db' => 'mysql']))->assertStatus(403);
        $this->actingAs($super)->get(route('admin.ai.schema_explorer'))
            ->assertOk()
            ->assertSee('Schema Explorer');
    }

    public function test_tables_columns_and_ai_ask_strip_sensitive_columns(): void
    {
        $super = $this->createUser(PermissionService::superAdminUsername(), 'admin');

        $capturedPrompts = [];
        $mockGo = Mockery::mock(GoAiClient::class);
        $mockGo->shouldReceive('complete')
            ->twice()
            ->andReturnUsing(function (array $messages) use (&$capturedPrompts) {
                $capturedPrompts[] = $messages;
                if (count($capturedPrompts) === 1) {
                    return 'users';
                }

                return 'พบตาราง users ใช้เก็บข้อมูลผู้ใช้งานครับ';
            });
        $this->app->instance(GoAiClient::class, $mockGo);

        $this->actingAs($super)
            ->getJson(route('admin.ai.schema_explorer.tables', ['db' => 'mysql', 'q' => 'users']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['name' => 'users']);

        $colResp = $this->actingAs($super)
            ->getJson(route('admin.ai.schema_explorer.columns', ['db' => 'mysql', 'table' => 'users']))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGreaterThan(0, (int) $colResp->json('sensitive_count'));
        $this->assertStringNotContainsString('password', (string) $colResp->json('select_preview'));

        $this->actingAs($super)
            ->postJson(route('admin.ai.schema_explorer.ask'), [
                'db' => 'mysql',
                'question' => 'ตาราง users มีคอลัมน์อะไรบ้าง',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['users']);

        $metaPrompt = (string) ($capturedPrompts[1][1]['content'] ?? '');
        $this->assertStringNotContainsString('password(', $metaPrompt);
        $this->assertStringNotContainsString('remember_token(', $metaPrompt);
    }

    public function test_invalid_table_identifier_is_rejected(): void
    {
        $super = $this->createUser(PermissionService::superAdminUsername(), 'admin');

        $this->actingAs($super)
            ->getJson(route('admin.ai.schema_explorer.columns', ['db' => 'mysql', 'table' => 'users; DROP TABLE users']))
            ->assertStatus(422);
    }
}
