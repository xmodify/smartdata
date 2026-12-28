<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Ensure authenticated users are still active and not re-authenticated via remember-me cookies.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $guard = Auth::guard('web');
        $user = $guard->user();

        if (!$user) {
            return $next($request);
        }

        $isInactive = ($user->active ?? 'Y') !== 'Y';
        $isViaRemember = $guard->viaRemember();

        if (!$isInactive && !$isViaRemember) {
            return $next($request);
        }

        try {
            if (Schema::hasColumn('users', 'remember_token')) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->whereNotNull('remember_token')
                    ->update(['remember_token' => null]);
                $user->setRememberToken(null);
            }
        } catch (\Throwable $e) {
            // ignore token cleanup errors so logout still proceeds
        }

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->routeIs('login')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => $isInactive
                    ? 'บัญชีผู้ใช้งานถูกปิดการใช้งาน'
                    : 'กรุณาเข้าสู่ระบบใหม่อีกครั้ง',
            ], 401);
        }

        $redirect = redirect()->route('login');
        if ($isInactive) {
            $redirect->withErrors(['username' => 'บัญชีผู้ใช้งานถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบ']);
        }

        return $redirect;
    }
}
