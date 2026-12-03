<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModuleAccess
{
    /**
     * Check access against sys_sub_modules & RBAC permissions.
     *
     * Usage in routes:
     *   ->middleware('module.access:hosxp.phar')
     *   ->middleware('module.access:skpcard.index,create')
     *   ->middleware('module.access:hosxp.diagnosis.*,view')
     */
    public function handle(Request $request, Closure $next, string $subModuleCode, string $action = 'view'): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthenticated', 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
            }
            return redirect()->route('login');
        }

        if (!PermissionService::can($user, $subModuleCode, $action)) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'error' => 'Forbidden',
                    'message' => 'คุณไม่มีสิทธิ์เข้าใช้งานส่วนนี้ (' . $subModuleCode . ':' . $action . ')',
                ], 403);
            }

            abort(403, 'คุณไม่มีสิทธิ์เข้าใช้งานโมดูลนี้ กรุณาติดต่อผู้ดูแลระบบ');
        }

        return $next($request);
    }
}
