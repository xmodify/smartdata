<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Self-service LINE 1:1 account linking for hospital staff who have SmartData Copilot access (`allow_copilot = 'Y'`).
 */
class LineLinkController extends Controller
{
    public function __construct(protected ModuleAgentRegistry $registry)
    {
    }

    public function status(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->hasAccessCopilot()) {
            return response()->json(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าใช้งานดองกี้ AI'], 403);
        }

        if (!Schema::hasTable('ai_line_users')) {
            return response()->json(['success' => false, 'message' => 'กรุณาอัปเกรดโครงสร้างฐานข้อมูลก่อนใช้งาน'], 503);
        }

        $rec = AiLineUser::where('user_id', $user->id)->first();
        $hasValidCode = $rec && $rec->link_code && $rec->link_expires_at && $rec->link_expires_at->isFuture();

        return response()->json([
            'success' => true,
            'line_enabled' => AiSetting::get('line_oa_enabled', 'N') === 'Y',
            'linked' => $rec ? $rec->isLinked() : false,
            'is_active' => $rec ? (bool) $rec->is_active : true,
            'line_display_name' => $rec?->line_display_name,
            'active_module_code' => $rec?->active_module_code,
            'linked_at' => $rec?->linked_at?->format('d/m/Y H:i'),
            'message_count' => (int) ($rec?->message_count ?? 0),
            'link_code' => $hasValidCode ? $rec->link_code : null,
            'link_command' => $hasValidCode ? 'link ' . $rec->link_code : null,
            'expires_in_sec' => $hasValidCode ? max(0, (int) now()->diffInSeconds($rec->link_expires_at, false)) : 0,
        ]);
    }

    public function generate(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->hasAccessCopilot()) {
            return response()->json(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าใช้งานดองกี้ AI'], 403);
        }

        if (!Schema::hasTable('ai_line_users')) {
            return response()->json(['success' => false, 'message' => 'ยังไม่มีตาราง ai_line_users กรุณากดอัปเกรดโครงสร้างระบบก่อน'], 503);
        }

        // Generate a collision-free 6-digit one-time code valid for 10 minutes
        $code = '';
        for ($i = 0; $i < 10; $i++) {
            $candidate = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            if (!AiLineUser::where('link_code', $candidate)->where('link_expires_at', '>', now())->exists()) {
                $code = $candidate;
                break;
            }
        }
        if ($code === '') {
            $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        }

        $defaultModule = collect(PermissionService::getAccessibleModuleCodes($user))
            ->first(fn ($c) => $this->registry->has($c));

        $rec = AiLineUser::firstOrNew(['user_id' => $user->id]);
        $rec->link_code = $code;
        $rec->link_expires_at = now()->addMinutes(10);
        if (empty($rec->active_module_code) && $defaultModule) {
            $rec->active_module_code = $defaultModule;
        }
        $rec->is_active = true;
        $rec->save();

        return response()->json([
            'success' => true,
            'link_code' => $code,
            'link_command' => 'link ' . $code,
            'expires_in_sec' => 600,
        ]);
    }

    public function unlink(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false], 401);
        }

        if (Schema::hasTable('ai_line_users')) {
            AiLineUser::where('user_id', $user->id)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'ยกเลิกการผูกบัญชี LINE เรียบร้อยแล้ว',
        ]);
    }
}
