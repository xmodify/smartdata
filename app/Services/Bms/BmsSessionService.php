<?php

namespace App\Services\Bms;

use Exception;
use Illuminate\Support\Facades\Http;

/**
 * ตรวจสอบ bms-session-id กับ BMS PasteJSON (hosxp.net) และให้ค่าคงที่ของ BMS Cloud AI Gateway
 */
class BmsSessionService
{
    public const PASTE_JSON_URL = 'https://hosxp.net/phapi/PasteJSON';
    public const AI_GATEWAY_URL = 'https://ai-api.kube.bmscloud.in.th/v1';

    /**
     * Resolve session สด (ไม่ cache) — คืน null หากหมดอายุ/ไม่ถูกต้อง, throw หากติดต่อเซิร์ฟเวอร์ไม่ได้
     */
    public function resolve(string $sessionId): ?array
    {
        $sessionId = trim($sessionId);
        if ($sessionId === '') {
            return null;
        }

        $response = Http::withoutVerifying()->timeout(10)->get(self::PASTE_JSON_URL, [
            'Action' => 'GET',
            'code' => $sessionId,
        ]);

        if ($response->serverError()) {
            throw new Exception("ติดต่อเซิร์ฟเวอร์ BMS ไม่ได้ (HTTP {$response->status()})");
        }
        if (!$response->successful()) {
            return null;
        }

        $data = $response->json();
        if (($data['MessageCode'] ?? null) !== 200 && ($data['Message'] ?? '') !== 'OK') {
            return null;
        }

        $result = $data['result'] ?? [];
        $u = $result['user_info'] ?? [];

        return [
            'session_id' => $sessionId,
            'bms_url' => $u['bms_url'] ?? null,
            'bms_session_code' => $u['bms_session_code'] ?? ($result['key_value'] ?? null),
            'hospital_code' => $u['hospital_code'] ?? null,
            'doctor_code' => $u['doctor_code'] ?? null,
            'name' => $u['name'] ?? null,
            'department' => $u['department'] ?? null,
            'expired_second' => (int) ($result['expired_second'] ?? 36000),
        ];
    }

    /**
     * โควตา token ของ session นี้จาก BMS AI Gateway (/v1/usage) — cache 60 วินาที
     * คืน ['hour_pct','day_pct','model'(ตัวที่ใช้มากสุด),'max_concurrent'] หรือ null ถ้าเรียกไม่ได้
     */
    public function usage(string $sessionId): ?array
    {
        return \Illuminate\Support\Facades\Cache::remember('bms_usage_' . md5($sessionId), 60, function () use ($sessionId) {
            try {
                $r = Http::withoutVerifying()->timeout(8)->withToken($sessionId)->get(self::AI_GATEWAY_URL . '/usage');
                if (!$r->successful()) {
                    return null;
                }
                $j = $r->json();
                $hour = 0;
                $day = 0;
                $top = null;
                foreach ((array) ($j['budget'] ?? []) as $model => $b) {
                    $h = (float) ($b['hour']['pct'] ?? 0);
                    $d = (float) ($b['day']['pct'] ?? 0);
                    if ($h >= $hour) {
                        $hour = $h;
                        $top = $model;
                    }
                    $day = max($day, $d);
                }

                return [
                    'hour_pct' => $hour,
                    'day_pct' => $day,
                    'model' => $top,
                    'max_concurrent' => $j['policy']['max_concurrent'] ?? null,
                    'exempt' => (bool) ($j['policy']['exempt'] ?? false),
                ];
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    /** ดึงชื่อ session id จาก query หลายรูปแบบที่ HOSxP อาจส่งมา */
    public function extractSessionId(array $query): ?string
    {
        foreach (['bms-session-id', 'bms_session_id', 'session_id', 'bms-session', 'session', 'code', 'bmsSessionId'] as $key) {
            $val = $query[$key] ?? null;
            if (is_string($val) && preg_match('/^[A-Za-z0-9\-]{8,100}$/', trim($val))) {
                return trim($val);
            }
        }

        return null;
    }
}
