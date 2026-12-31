<?php

namespace Tests\Feature;

use App\Models\MraQueue;
use App\Models\User;
use App\Services\Mra\MraAiAssistService;
use Database\Seeders\MraCriteriaSeeder;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MraQueueAiScanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
        $this->seed(MraCriteriaSeeder::class);
    }

    public function test_summarize_prescreen_calculates_percent_and_risk(): void
    {
        $svc = $this->app->make(MraAiAssistService::class);

        // Low risk: 100% pass, no coding issue
        $low = $svc->summarizePrescreen([
            'summary' => 'ครบถ้วน',
            'sections' => ['PROFILE' => ['items' => [['result' => 'pass'], ['result' => 'pass'], ['result' => 'na']]]],
            'coding' => [['result' => 'correct']],
            'missing_codes' => [],
        ]);
        $this->assertSame('low', $low['risk']);
        $this->assertSame(100.0, $low['est_percent']);

        // Medium risk: 3/4 pass = 75%
        $med = $svc->summarizePrescreen([
            'summary' => 'ขาดแพ้ยา',
            'sections' => ['PROFILE' => ['items' => [['result' => 'pass'], ['result' => 'pass'], ['result' => 'pass'], ['result' => 'fail']]]],
            'coding' => [],
            'missing_codes' => [],
        ]);
        $this->assertSame('medium', $med['risk']);
        $this->assertSame(75.0, $med['est_percent']);

        // High risk: missing code even if checklist passes
        $high = $svc->summarizePrescreen([
            'summary' => 'เสี่ยงรหัสขาด',
            'sections' => ['PROFILE' => ['items' => [['result' => 'pass']]]],
            'coding' => [],
            'missing_codes' => [['expected_code' => 'E876']],
        ]);
        $this->assertSame('high', $high['risk']);
    }

    public function test_opd_queue_ai_scan_endpoint_updates_row(): void
    {
        $admin = User::factory()->create(['username' => 'mra_scan_admin', 'role' => 'admin', 'active' => 'Y']);
        $queue = MraQueue::create([
            'audit_type' => 'opd',
            'vn' => '691231000001',
            'hn' => '500000001',
            'patient_name' => 'ทดสอบ คิว',
            'status' => 'pending',
        ]);

        $mock = Mockery::mock(MraAiAssistService::class);
        $mock->shouldReceive('prescreenQueue')->once()->andReturnUsing(function (MraQueue $q) {
            $q->update([
                'ai_risk' => 'medium',
                'ai_est_percent' => 78.5,
                'ai_summary' => 'ขาดประวัติแพ้ยา',
                'ai_scanned_at' => now(),
            ]);
            return [
                'ok' => true,
                'id' => $q->id,
                'ai_risk' => 'medium',
                'ai_est_percent' => 78.5,
                'ai_summary' => 'ขาดประวัติแพ้ยา',
            ];
        });
        $this->app->instance(MraAiAssistService::class, $mock);

        $res = $this->actingAs($admin)
            ->postJson(route('mra.opd.queue.ai_scan', $queue));
        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ai_risk', 'medium')
            ->assertJsonPath('ai_est_percent', 78.5);

        $queue->refresh();
        $this->assertSame('medium', $queue->ai_risk);
        $this->assertSame(78.5, $queue->ai_est_percent);
        $this->assertNotNull($queue->ai_scanned_at);
    }
}
