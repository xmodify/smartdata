<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServerHost;
use App\Services\ServerMonitor\ServerMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServerMonitorIngestController extends Controller
{
    public function ingest(Request $request, ServerMonitorService $service): JsonResponse
    {
        $rawBody = $request->getContent();
        if (strlen($rawBody) > 512 * 1024) {
            return response()->json(['ok' => false, 'message' => 'Payload too large'], 413);
        }

        $token = trim((string) $request->bearerToken());
        if ($token === '' || strlen($token) < 20) {
            return response()->json(['ok' => false, 'message' => 'Missing bearer token'], 401);
        }

        $tokenHash = hash('sha256', $token);
        $host = ServerHost::where('token_hash', $tokenHash)->where('is_active', true)->first();
        if (!$host) {
            return response()->json(['ok' => false, 'message' => 'Invalid or inactive host token'], 401);
        }

        // ตรวจ IP Allowlist หากผู้ดูแลตั้งค่าไว้
        $allowedIps = $host->allowedIpList();
        if (!empty($allowedIps) && !in_array((string) $request->ip(), $allowedIps, true)) {
            Log::warning("ServerMonitor ingest blocked by IP allowlist for host [{$host->code}] from {$request->ip()}");
            return response()->json(['ok' => false, 'message' => 'Source IP not allowed'], 403);
        }

        // ตรวจ HMAC-SHA256 + Timestamp กัน replay และปลอมแปลงข้อมูล
        $timestamp = trim((string) $request->header('X-Timestamp', ''));
        $signature = trim((string) $request->header('X-Signature', ''));
        if ($timestamp === '' || $signature === '' || !ctype_digit($timestamp)) {
            return response()->json(['ok' => false, 'message' => 'Missing signature headers'], 401);
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return response()->json(['ok' => false, 'message' => 'Timestamp expired'], 401);
        }

        $expectedSig = hash_hmac('sha256', $timestamp . '.' . $rawBody, $token);
        if (!hash_equals($expectedSig, strtolower($signature))) {
            return response()->json(['ok' => false, 'message' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return response()->json(['ok' => false, 'message' => 'Invalid JSON payload'], 400);
        }

        try {
            $result = $service->ingest($host, $payload);
            return response()->json($result);
        } catch (\Throwable $e) {
            Log::error("ServerMonitor ingest failed for host [{$host->code}]: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'Internal error'], 500);
        }
    }

    /**
     * ดาวน์โหลดไฟล์ Agent / Install Script ด้วย Bearer Token ของเครื่องนั้น (สำหรับติดตั้งคำสั่งเดียวบน VM อื่น)
     */
    public function downloadAgent(Request $request, string $target)
    {
        $token = trim((string) ($request->bearerToken() ?: $request->query('token', '')));
        if ($token === '' || strlen($token) < 20) {
            return response()->json(['ok' => false, 'message' => 'Missing bearer token'], 401);
        }

        $host = ServerHost::where('token_hash', hash('sha256', $token))->where('is_active', true)->first();
        if (!$host) {
            return response()->json(['ok' => false, 'message' => 'Invalid or inactive host token'], 401);
        }

        $map = [
            'linux' => ['path' => base_path('bin/smartdata-agent-linux-amd64'), 'name' => 'smartdata-agent-linux-amd64', 'type' => 'application/octet-stream'],
            'windows' => ['path' => base_path('bin/smartdata-agent-windows-amd64.exe'), 'name' => 'smartdata-agent-windows-amd64.exe', 'type' => 'application/octet-stream'],
            'install-sh' => ['path' => base_path('deploy/install-server-agent.sh'), 'name' => 'install-server-agent.sh', 'type' => 'text/x-shellscript; charset=UTF-8'],
            'install-ps1' => ['path' => base_path('deploy/install-server-agent.ps1'), 'name' => 'install-server-agent.ps1', 'type' => 'text/plain; charset=UTF-8'],
            'service' => ['path' => base_path('deploy/smartdata-agent.service'), 'name' => 'smartdata-agent.service', 'type' => 'text/plain; charset=UTF-8'],
        ];

        if (!isset($map[$target]) || !is_file($map[$target]['path'])) {
            return response()->json(['ok' => false, 'message' => 'Agent artifact not found'], 404);
        }

        return response()->download($map[$target]['path'], $map[$target]['name'], [
            'Content-Type' => $map[$target]['type'],
        ]);
    }
}
