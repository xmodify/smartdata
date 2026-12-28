<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        // ล้าง remember_token และยกเลิก session อื่นของบัญชีนี้ (คง session ปัจจุบันไว้ไม่ให้ผู้ใช้หลุดออกจากระบบ)
        try {
            if (Schema::hasColumn('users', 'remember_token')) {
                DB::table('users')->where('id', $user->id)->update(['remember_token' => null]);
            }
            if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $request->session()->getId())
                    ->delete();
            }
        } catch (\Throwable $e) {
            // ignore session cleanup error
        }

        return response()->json(['message' => 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว']);
    }
}
