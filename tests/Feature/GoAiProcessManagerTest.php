<?php

namespace Tests\Feature;

use App\Services\Ai\GoAiClient;
use App\Services\Ai\GoAiProcessManager;
use Mockery;
use Tests\TestCase;

class GoAiProcessManagerTest extends TestCase
{
    /** Windows: Go AI ที่ HostLite/Windows Service รันอยู่ ต้องไม่ถูกเปิดซ้อน และไม่รายงานว่ารีสตาร์ตสำเร็จหลอกๆ */
    public function test_external_windows_service_is_never_spawned_over(): void
    {
        foreach ([true, false] as $versionMatches) {
            $client = Mockery::mock(GoAiClient::class);
            $client->shouldReceive('isWindows')->andReturn(true);
            $client->shouldReceive('statusReport')->andReturn([
                'binary_exists' => true, 'binary_path' => 'x', 'running' => true, 'ready' => $versionMatches,
                'running_version' => '1.0.0', 'expected_version' => '1.1.0', 'url' => 'http://127.0.0.1:8090',
            ]);

            $manager = Mockery::mock(GoAiProcessManager::class, [$client])->makePartial()->shouldAllowMockingProtectedMethods();
            $manager->shouldReceive('isManagedProcess')->andReturn(false);
            $manager->shouldNotReceive('spawnWindows');
            $manager->shouldNotReceive('stopManagedProcess');

            $result = $manager->ensureRunning(true);

            $this->assertSame('external_service', $result['action']);
            $this->assertSame($versionMatches, $result['success']);
        }
    }
}
