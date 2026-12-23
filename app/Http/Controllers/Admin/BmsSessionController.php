<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BmsSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Services\Bms\BmsSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BmsSessionController extends Controller
{
    public function __construct(protected BmsSessionService $bms)
    {
    }

    /**
     * จุดรับ launch จาก HOSxP (Dashboard Setting) — เก็บ session ลง pool แล้วพาไปหน้าเข้าสู่ระบบ/แดชบอร์ด
     * ไม่ login ให้อัตโนมัติ (ไม่ดึงเลขบัตร ปชช. จาก HOSxP ตามกฎ PDPA)
     */
    public function launch(Request $request)
    {
        $sessionId = $this->bms->extractSessionId($request->query());
        if (!$sessionId) {
            return redirect()->route('login');
        }

        try {
            $data = $this->bms->resolve($sessionId);
            if (!$data || empty($data['bms_session_code'])) {
                return redirect()->route('login')->withErrors(['email' => 'BMS Session ไม่ถูกต้องหรือหมดอายุ กรุณาเปิดจาก HOSxP ใหม่']);
            }

            $allowed = BmsSession::allowedHospitalCode();
            if ($allowed !== '' && (string) ($data['hospital_code'] ?? '') !== $allowed) {
                Log::warning('BMS launch rejected: hospital ' . ($data['hospital_code'] ?? '?'));

                return redirect()->route('login')->withErrors(['email' => 'BMS Session นี้ไม่ได้มาจากโรงพยาบาลที่ระบบอนุญาต']);
            }

            $user = Auth::user() ?: $this->matchUser($data);
            BmsSession::storeOrUpdateSession($data, $user?->id);

            if ($user && !Auth::check()) {
                Auth::login($user);
                $request->session()->regenerate();
                Log::info("BMS auto-login: user {$user->id} via HOSxP session");

                return redirect()->route('dashboard')->with('success', 'เข้าสู่ระบบผ่าน HOSxP สำเร็จ');
            }
        } catch (\Throwable $e) {
            Log::warning('BMS launch failed: ' . $e->getMessage());

            return redirect()->route('login')->withErrors(['email' => 'เชื่อมต่อ BMS Session ล้มเหลว: ' . $e->getMessage()]);
        }

        return Auth::check()
            ? redirect()->route('dashboard')->with('success', 'บันทึก BMS Session จาก HOSxP แล้ว')
            : redirect()->route('login')->with('success', 'รับ BMS Session จาก HOSxP แล้ว กรุณาเข้าสู่ระบบ');
    }

    /**
     * จับคู่ผู้ใช้ SmartData กับผู้ใช้ HOSxP โดยเทียบ SHA-256 ของเลขบัตร (ไม่ SELECT เลขบัตรดิบ — PDPA)
     * เหมือนวิธีของ Provider ID: sha256(users.username) === sha256(cid ใน HOSxP)
     */
    protected function matchUser(array $data): ?User
    {
        $code = trim((string) ($data['doctor_code'] ?? ''));
        if ($code === '') {
            return null;
        }

        try {
            $hosxp = DB::connection('hosxp');
            $hashes = collect($hosxp->select('SELECT SHA2(cid, 256) AS h FROM doctor WHERE code = ? AND cid IS NOT NULL', [$code]))
                ->merge($hosxp->select('SELECT SHA2(cid, 256) AS h FROM opduser WHERE doctorcode = ? AND cid IS NOT NULL', [$code]))
                ->pluck('h')->filter()->map('strtolower')->unique()->all();
        } catch (\Throwable $e) {
            Log::warning('BMS match user failed: ' . $e->getMessage());

            return null;
        }
        if (!$hashes) {
            return null;
        }

        return User::where('active', 'Y')->cursor()
            ->first(fn ($u) => in_array(hash('sha256', (string) $u->username), $hashes, true));
    }

    public function index()
    {
        $this->authorizeAdmin();

        $sessions = Schema::hasTable('bms_sessions')
            ? BmsSession::orderByDesc('is_active')->orderByDesc('expires_at')->get()
            : collect();
        $stats = [
            'total' => $sessions->count(),
            'active' => $sessions->filter(fn ($s) => $s->is_active === 'Y' && (!$s->expires_at || $s->expires_at->isFuture()))->count(),
        ];
        $stats['expired'] = $stats['total'] - $stats['active'];
        $usage = [];
        foreach ($sessions->filter(fn ($s) => $s->is_active === 'Y' && (!$s->expires_at || $s->expires_at->isFuture()))->take(10) as $s) {
            $usage[$s->id] = $this->bms->usage($s->session_id);
        }
        $ai = app(\App\Services\Ai\GoAiClient::class)->buildLlmConfig();
        $current = [
            'provider' => $ai['provider'],
            'fast' => $ai['fast_model'],
            'deep' => $ai['deep_model'],
            'fallback' => \App\Models\AiSetting::get('ai_fallback_bms', 'Y') !== 'N',
        ];
        $launchUrl = url('/bms/launch');

        return view('admin.ai.bms_sessions', compact('sessions', 'stats', 'launchUrl', 'usage', 'current'));
    }

    /** ตรวจสถานะสดกับเซิร์ฟเวอร์ BMS ทุก session ที่ยังไม่หมดอายุ */
    public function sync()
    {
        $this->authorizeAdmin();

        $checked = 0;
        $expired = 0;
        foreach (BmsSession::active()->get() as $session) {
            try {
                $data = $this->bms->resolve($session->session_id);
            } catch (\Throwable $e) {
                continue; // ติดต่อไม่ได้ชั่วคราว ไม่ตัดสินว่าหมดอายุ
            }
            $checked++;
            if ($data) {
                BmsSession::storeOrUpdateSession($data, $session->user_id);
            } else {
                BmsSession::markExpired($session->session_id);
                $expired++;
            }
        }

        return back()->with('success', "ตรวจสอบ {$checked} session — หมดอายุ {$expired} รายการ");
    }

    public function purge()
    {
        $this->authorizeAdmin();

        $n = BmsSession::where('is_active', 'N')->orWhere('expires_at', '<=', now())->delete();

        return back()->with('success', "ลบ session ที่หมดอายุ {$n} รายการแล้ว");
    }

    public function destroy(int $id)
    {
        $this->authorizeAdmin();
        BmsSession::where('id', $id)->delete();

        return back()->with('success', 'ลบ session แล้ว');
    }

    protected function authorizeAdmin(): void
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }
    }
}
