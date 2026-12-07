<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsSuperAdmin
{
    /**
     * หน้าโครงสร้างระบบ (ตั้งค่าระบบ/อัปเกรด, Monitor/Backup, AI Engine, License) เฉพาะผู้ดูแลโปรแกรม
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'admin' || !$user->isSuperAdmin()) {
            $message = 'หน้านี้สำหรับผู้ดูแลโปรแกรมเท่านั้น';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized', 'message' => $message], 403);
            }
            abort(403, $message);
        }

        return $next($request);
    }
}
