<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\MophAlert;
use App\Models\MophAlertDetail;
use App\Services\MophAlertService;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required'],
            'password' => ['required'],
        ]);

        if (Auth::validate(array_merge($credentials, ['active' => 'Y']))) {
            $user = User::where('username', $request->username)->first();

            // Check if 2FA is enabled for SmartData (by system name 'SmartData' or first active record)
            $smartDataAlert = MophAlert::where('name', 'SmartData')->where('active', 'Y')->first() 
                ?: MophAlert::where('active', 'Y')->first();
            $is2faEnabled = ($smartDataAlert && $smartDataAlert->enable_2fa === 'Y');

            if ($is2faEnabled) {
                // Generate OTP using CSPRNG
                $otp = random_int(100000, 999999);
                
                // Store in session
                session([
                    '2fa_pending_user_id' => $user->id,
                    '2fa_otp' => $otp,
                    '2fa_expires_at' => time() + 120,
                    '2fa_attempts' => 0,
                    '2fa_remember' => $request->boolean('remember'),
                ]);

                // Send OTP via SmartData Moph Alert to user's CID (username)
                if (!$this->sendMophAlertOTP($user->username, $otp, $smartDataAlert->id)) {
                    session()->forget(['2fa_pending_user_id', '2fa_otp', '2fa_expires_at', '2fa_attempts', '2fa_remember']);
                    return back()->withInput($request->only('username'))
                        ->withErrors(['username' => 'ส่งรหัส OTP ไม่สำเร็จ กรุณาลองใหม่หรือติดต่อผู้ดูแลระบบ']);
                }

                // Redirect to 2FA page
                return redirect()->route('login.verify_2fa');
            } else {
                // No 2FA -> Log in immediately via username + password
                if (Auth::attempt(array_merge($credentials, ['active' => 'Y']), $request->boolean('remember'))) {
                    $request->session()->regenerate();
                    return $this->redirectIntendedSafe(route('dashboard'));
                }
            }
        }

        // Check if user exists but is inactive
        $user = User::where('username', $request->username)->first();
        if ($user && $user->active !== 'Y') {
            return back()->withErrors([
                'username' => 'บัญชีของคุณยังไม่ได้รับการอนุมัติการใช้งาน กรุณารอผู้ดูแลระบบอนุมัติ',
            ])->onlyInput('username');
        }

        return back()->withErrors([
            'username' => 'Username หรือ รหัสผ่าน ไม่ถูกต้อง',
        ])->onlyInput('username');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'username' => 'required'
        ]);

        $user = User::where('username', $request->username)->where('active', 'Y')->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบรายชื่อผู้ใช้งานนี้ในระบบ หรือบัญชียังไม่ได้รับการอนุมัติ'
            ], 404);
        }

        // Check 2FA for SmartData
        $smartDataAlert = MophAlert::where('name', 'SmartData')->where('active', 'Y')->first() 
            ?: MophAlert::where('active', 'Y')->first();
        $is2faEnabled = ($smartDataAlert && $smartDataAlert->enable_2fa === 'Y');

        // Generate OTP using CSPRNG
        $otp = random_int(100000, 999999);

        if ($is2faEnabled) {
            // Store in 2FA pending session
            session([
                '2fa_pending_user_id' => $user->id,
                '2fa_otp' => $otp,
                '2fa_expires_at' => time() + 120,
                '2fa_attempts' => 0,
            ]);

            if (!$this->sendMophAlertOTP($user->username, $otp, $smartDataAlert?->id)) {
                session()->forget(['2fa_pending_user_id', '2fa_otp', '2fa_expires_at', '2fa_attempts']);
                return $this->otpSendFailedResponse();
            }

            return response()->json([
                'success' => true,
                'redirect' => route('login.verify_2fa'),
                'message' => 'ระบบเปิดใช้งาน 2FA กำลังนำทางไปหน้ากรอก OTP...'
            ]);
        } else {
            // Store in passwordless OTP session
            session([
                'otp_pending_user_id' => $user->id,
                'otp_code' => $otp,
                'otp_expires_at' => now()->addSeconds(120),
                'otp_attempts' => 0,
            ]);

            if (!$this->sendMophAlertOTP($user->username, $otp, $smartDataAlert?->id)) {
                session()->forget(['otp_pending_user_id', 'otp_code', 'otp_expires_at', 'otp_attempts']);
                return $this->otpSendFailedResponse();
            }

            return response()->json([
                'success' => true,
                'message' => 'รหัส OTP ถูกส่งไปยัง หมอพร้อม LineOA ของท่านแล้ว'
            ]);
        }
    }

    public function verifyOtpPasswordless(Request $request)
    {
        $rawOtp = $request->input('otp');
        $cleanOtp = $this->normalizeOtp($rawOtp);
        $request->merge(['otp' => $cleanOtp]);

        $request->validate([
            'username' => 'required',
            'otp' => 'required|numeric'
        ]);

        $pendingUserId = session('otp_pending_user_id');
        $sessionOtp = session('otp_code');
        $expiresAt = session('otp_expires_at');

        if (!$pendingUserId || !$sessionOtp || now()->gt($expiresAt)) {
            return response()->json([
                'success' => false,
                'message' => 'รหัส OTP หมดอายุแล้ว กรุณากดขอรหัส OTP ใหม่อีกครั้ง'
            ], 400);
        }

        $user = User::find($pendingUserId);
        if (!$user || $user->username !== $request->username) {
            return response()->json([
                'success' => false,
                'message' => 'ข้อมูลผู้ใช้ไม่ตรงกับรหัส OTP'
            ], 400);
        }

        if (hash_equals(strval($sessionOtp), strval($request->otp))) {
            // Clear pending session
            session()->forget(['otp_pending_user_id', 'otp_code', 'otp_expires_at', 'otp_attempts']);
            
            // Login
            Auth::login($user);
            $request->session()->regenerate();

            return response()->json([
                'success' => true,
                'redirect' => $this->resolveIntendedUrl(route('dashboard'))
            ]);
        }

        $attempts = (int) session('otp_attempts', 0) + 1;
        if ($attempts >= 5) {
            session()->forget(['otp_pending_user_id', 'otp_code', 'otp_expires_at', 'otp_attempts']);
            return response()->json([
                'success' => false,
                'message' => 'กรอกรหัส OTP ผิดเกินจำนวนครั้งที่กำหนด กรุณาขอรหัส OTP ใหม่'
            ], 429);
        }
        session(['otp_attempts' => $attempts]);

        return response()->json([
            'success' => false,
            'message' => 'รหัส OTP ไม่ถูกต้อง'
        ], 400);
    }

    public function show2faForm()
    {
        $pendingUserId = session('2fa_pending_user_id');
        if (!$pendingUserId) {
            return redirect()->route('login');
        }
        $user = User::find($pendingUserId);
        $username = $user ? $user->username : '';
        
        $expiresAt = session('2fa_expires_at');
        $remainingSeconds = 0;
        if ($expiresAt) {
            $remainingSeconds = $expiresAt > time() ? ($expiresAt - time()) : 0;
        }

        return view('auth.verify-2fa', compact('username', 'remainingSeconds'));
    }

    public function verify2fa(Request $request)
    {
        $rawOtp = $request->input('otp');
        $cleanOtp = $this->normalizeOtp($rawOtp);
        $request->merge(['otp' => $cleanOtp]);

        $request->validate([
            'otp' => 'required|numeric'
        ]);

        $pendingUserId = session('2fa_pending_user_id');
        $sessionOtp = session('2fa_otp');
        $expiresAt = session('2fa_expires_at');

        if (!$pendingUserId || !$sessionOtp || time() > $expiresAt) {
            return redirect()->route('login')->withErrors(['otp' => 'รหัส OTP หมดอายุแล้ว กรุณาเข้าสู่ระบบใหม่อีกครั้ง']);
        }

        if (hash_equals(strval($sessionOtp), strval($request->otp))) {
            // Success! Clear session
            $remember = (bool) session('2fa_remember', false);
            session()->forget(['2fa_pending_user_id', '2fa_otp', '2fa_expires_at', '2fa_attempts', '2fa_remember']);

            $user = User::find($pendingUserId);
            Auth::login($user, $remember);
            $request->session()->regenerate();

            return $this->redirectIntendedSafe(route('dashboard'));
        }

        $attempts = (int) session('2fa_attempts', 0) + 1;
        if ($attempts >= 5) {
            session()->forget(['2fa_pending_user_id', '2fa_otp', '2fa_expires_at', '2fa_attempts']);
            return redirect()->route('login')->withErrors(['otp' => 'กรอกรหัส OTP ผิดเกินจำนวนครั้งที่กำหนด กรุณาเข้าสู่ระบบใหม่อีกครั้ง']);
        }
        session(['2fa_attempts' => $attempts]);

        return back()->withErrors(['otp' => 'รหัส OTP ไม่ถูกต้อง']);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function convertToBoldUnicode($str)
    {
        $normal = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $bold = ['𝟬', '𝟭', '𝟮', '𝟯', '𝟰', '𝟱', '𝟲', '𝟳', '𝟴', '𝟵'];
        return str_replace($normal, $bold, $str);
    }

    private function normalizeOtp($str)
    {
        if (empty($str)) {
            return '';
        }
        $bold = ['𝟬', '𝟭', '𝟮', '𝟯', '𝟰', '𝟱', '𝟲', '𝟳', '𝟴', '𝟵'];
        $boldSerif = ['𝟎', '𝟏', '𝟐', '𝟑', '𝟒', '𝟓', '𝟔', '𝟕', '𝟖', '𝟗'];
        $thai = ['๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘', '๙'];
        $normal = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $str = str_replace($bold, $normal, (string)$str);
        $str = str_replace($boldSerif, $normal, $str);
        $str = str_replace($thai, $normal, $str);

        if (preg_match('/\b\d{6}\b/', $str, $matches)) {
            return $matches[0];
        }
        if (preg_match('/\d{6}/', $str, $matches)) {
            return $matches[0];
        }

        return substr(preg_replace('/[^0-9]/', '', $str), 0, 6);
    }

    private function otpSendFailedResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'ส่งรหัส OTP ไม่สำเร็จ กรุณาลองใหม่หรือติดต่อผู้ดูแลระบบ'
        ], 502);
    }

    private function sendMophAlertOTP($cid, $otp, $alertId = null)
    {
        $cid = trim((string)$cid);
        if (empty($cid)) {
            Log::warning('Cannot send Moph Alert OTP: User CID is empty.');
            return false;
        }

        // หัวข้อข้อความสำหรับ Application หมอพร้อม (ต้องไม่มี Emoji 4-byte)
        $title = "รหัส OTP เข้าสู่ระบบ SmartData";
        $boldOtp = $this->convertToBoldUnicode($otp);
        
        // 1. ข้อความสำหรับ Line OA (ส่งเข้า Line Chat bubble - รองรับ Unicode Bold)
        $lineMessage = "รหัสยืนยันตัวตน (2FA) สำหรับเข้าระบบ SmartData ของท่านคือ {$boldOtp}";
        
        // 2. ชื่อรายการในกล่องข้อความ สำหรับส่งเข้า Application หมอพร้อม (ต้องมีรหัส OTP เพื่อให้ระบบแจ้งเตือนและแอปหมอพร้อมคัดลอกรหัสให้อัตโนมัติเหมือน h-rims)
        $appMessageText = "รหัส OTP ของท่านคือ {$otp}";
        
        // 3. ข้อความ HTML แสดงข้างในกล่องข้อความ Application หมอพร้อม (ใช้แท็กมาตรฐาน <div>, <strong>, <small> ปราศจาก Emoji 4-byte)
        $messageHtml = "<div>รหัสยืนยันตัวตน (2FA) สำหรับเข้าระบบ SmartData ของท่านคือ <strong>{$otp}</strong><br><br><small>รหัสนี้มีอายุการใช้งาน 120 วินาที เพื่อความปลอดภัยกรุณาอย่าเปิดเผยรหัสนี้แก่บุคคลอื่น</small></div>";

        return MophAlertService::sendFreeForm($cid, $title, $appMessageText, $messageHtml, $alertId, $lineMessage);
        
        // Do not save system OTP to moph_alert_detail log to keep dashboard history clean
    }

    public function redirectToProviderId()
    {
        $config = \App\Models\ProviderId::where('active', 'Y')->first();
        if (!$config || !$config->health_id_client_id || !$config->health_id_secret) {
            return redirect()->route('login')->withErrors(['provider_id' => 'ระบบล็อคอินด้วย Provider ID ยังไม่เปิดใช้งาน หรือยังไม่ได้ตั้งค่าเชื่อมต่อ']);
        }

        $isUat = (strpos(strtolower($config->health_id_client_id), 'uat') !== false || strpos(strtolower($config->health_id_client_id), 'test') !== false);
        $healthIdUrl = $isUat ? 'https://uat-moph.id.th' : 'https://moph.id.th';

        $redirectUri = route('login.provider_id.callback');
        $state = bin2hex(random_bytes(16));
        session(['provider_id_oauth_state' => $state]);

        $url = "{$healthIdUrl}/oauth/redirect?" . http_build_query([
            'client_id' => $config->health_id_client_id,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'state' => $state,
        ]);

        return redirect()->away($url);
    }

    public function handleProviderIdCallback(Request $request)
    {
        try {
            $expectedState = session()->pull('provider_id_oauth_state');
            $receivedState = $request->query('state');
            if (empty($expectedState) || empty($receivedState) || !hash_equals($expectedState, (string) $receivedState)) {
                return redirect()->route('login')->withErrors(['provider_id' => 'การยืนยันตัวตนไม่ถูกต้อง (Invalid OAuth State) กรุณาลองใหม่อีกครั้ง']);
            }

            $code = $request->query('code');
            if (!$code) {
                return redirect()->route('login')->withErrors(['provider_id' => 'ไม่ได้รับรหัสความถูกต้อง (Authorization Code) จากระบบ Health ID']);
            }

            $config = \App\Models\ProviderId::where('active', 'Y')->first();
            if (!$config) {
                return redirect()->route('login')->withErrors(['provider_id' => 'ระบบตั้งค่า Provider ID ถูกปิดการใช้งาน']);
            }

            $isUat = (strpos(strtolower($config->health_id_client_id), 'uat') !== false || strpos(strtolower($config->health_id_client_id), 'test') !== false);
            $healthIdUrl = $isUat ? 'https://uat-moph.id.th' : 'https://moph.id.th';
            $providerIdUrl = $isUat ? 'https://uat-provider.id.th' : 'https://provider.id.th';

            $redirectUri = route('login.provider_id.callback');

            // 1. Get Health ID Access Token
            $responseHealthToken = \Illuminate\Support\Facades\Http::timeout(15)
                ->withoutVerifying()
                ->asForm()
                ->post("{$healthIdUrl}/api/v1/token", [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $redirectUri,
                    'client_id' => $config->health_id_client_id,
                    'client_secret' => $config->health_id_secret,
                ]);

            if (!$responseHealthToken->successful()) {
                Log::error('Health ID Token Exchange failed: ' . $responseHealthToken->body());
                return redirect()->route('login')->withErrors(['provider_id' => 'การยืนยันรหัสกับ Health ID ล้มเหลว: ' . ($responseHealthToken->json('message') ?: 'การติดต่อขัดข้อง')]);
            }

            $healthToken = $responseHealthToken->json('data.access_token');
            if (!$healthToken) {
                return redirect()->route('login')->withErrors(['provider_id' => 'ไม่พบ Access Token ในการยืนยันตัวตนของ Health ID']);
            }

            // 2. Get Provider ID Access Token using Health ID token
            $responseProviderToken = \Illuminate\Support\Facades\Http::timeout(15)
                ->withoutVerifying()
                ->post("{$providerIdUrl}/api/v1/services/token", [
                    'client_id' => $config->provider_id_client_id,
                    'secret_key' => $config->provider_id_secret,
                    'token_by' => 'Health ID',
                    'token' => $healthToken
                ]);

            if (!$responseProviderToken->successful()) {
                Log::error('Provider ID Token Exchange failed: ' . $responseProviderToken->body());
                $errorMsg = $responseProviderToken->json('message') ?: 'ไม่พบข้อมูลบุคลากรทางการแพทย์ หรือไม่มีสิทธิ์เข้าใช้ระบบ';
                return redirect()->route('login')->withErrors(['provider_id' => 'การยืนยันสิทธิ์ Provider ID ล้มเหลว: ' . $errorMsg]);
            }

            $providerToken = $responseProviderToken->json('data.access_token');
            if (!$providerToken) {
                return redirect()->route('login')->withErrors(['provider_id' => 'ไม่ได้รับสิทธิ์ในการเข้าถึงโทเค็นระบบของ Provider ID']);
            }

            // 3. Get Provider Profile
            $responseProfile = \Illuminate\Support\Facades\Http::timeout(15)
                ->withoutVerifying()
                ->withHeaders([
                    'Authorization' => "Bearer {$providerToken}",
                    'client-id' => $config->provider_id_client_id,
                    'secret-key' => $config->provider_id_secret,
                ])
                ->get("{$providerIdUrl}/api/v1/services/profile");

            if (!$responseProfile->successful()) {
                Log::error('Provider Profile retrieval failed: ' . $responseProfile->body());
                return redirect()->route('login')->withErrors(['provider_id' => 'ดึงข้อมูลโปรไฟล์ผู้ใช้งานล้มเหลว: ' . ($responseProfile->json('message') ?: 'การติดต่อขัดข้อง')]);
            }

            $profileData = $responseProfile->json('data');
            $hashCid = $profileData['hash_cid'] ?? null;
            if (!$hashCid) {
                return redirect()->route('login')->withErrors(['provider_id' => 'ไม่พบข้อมูลเลขประจำตัวประชาชนที่เข้าใช้งาน']);
            }

            // 4. Match user in database by hashed username
            $user = User::all()->first(function ($u) use ($hashCid) {
                return hash('sha256', $u->username) === $hashCid;
            });

            if (!$user) {
                return redirect()->route('login')->withErrors(['provider_id' => 'บัญชีผู้ใช้งานของคุณไม่มีสิทธิ์ในระบบนี้ กรุณาติดต่อผู้ดูแลระบบเพื่อขอลงทะเบียนเข้าใช้งาน']);
            }

            if ($user->active !== 'Y') {
                return redirect()->route('login')->withErrors(['provider_id' => 'บัญชีผู้ใช้งานนี้ยังไม่ได้รับการอนุมัติ กรุณารอผู้ดูแลระบบดำเนินการอนุมัติ']);
            }

            // Login
            Auth::login($user);
            $request->session()->regenerate();

            return $this->redirectIntendedSafe(route('dashboard'))->with('success', 'ยินดีต้อนรับ! เข้าสู่ระบบด้วย Provider ID สำเร็จ');
        } catch (\Throwable $e) {
            Log::error('Provider ID login exception: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return redirect()->route('login')->withErrors(['provider_id' => 'เกิดข้อผิดพลาดในการล็อกอินด้วย Provider ID: ' . $e->getMessage()]);
        }
    }

    private function redirectIntendedSafe(string $fallback)
    {
        return redirect()->to($this->resolveIntendedUrl($fallback));
    }

    /**
     * Resolve intended URL safely while preserving subdirectory APP_URL prefix (e.g. /smartdata)
     * when behind a reverse proxy that strips the base path on unauthenticated requests.
     */
    private function resolveIntendedUrl(string $fallback): string
    {
        $intended = session()->pull('url.intended');
        if (!is_string($intended) || trim($intended) === '') {
            return $fallback;
        }

        $parsed = parse_url(trim($intended));
        if ($parsed === false) {
            return $fallback;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $appParsed = parse_url($appUrl) ?: [];
        $appHost = strtolower((string) ($appParsed['host'] ?? ''));
        $reqHost = strtolower((string) request()->getHost());
        $intendedHost = strtolower((string) ($parsed['host'] ?? ''));

        // Prevent open redirects to external domains
        if ($intendedHost !== '' && $intendedHost !== $appHost && $intendedHost !== $reqHost) {
            return $fallback;
        }

        $basePath = '/' . trim((string) ($appParsed['path'] ?? ''), '/');
        if ($basePath === '/') {
            $basePath = '';
        }

        $path = '/' . ltrim((string) ($parsed['path'] ?? '/'), '/');
        // Strip basePath if already present so we never double-prefix (/smartdata/smartdata/...)
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $relPath = substr($path, strlen($basePath)) ?: '/';
        } else {
            $relPath = $path;
        }

        // Never redirect back to auth pages or JSON/AJAX endpoints
        if (
            $relPath === '/' ||
            preg_match('#^/(login|logout|register|api)(/|$)#i', $relPath) ||
            preg_match('#/(waiting-time|patients|run-task|backup/(run|restore|delete))(/|$)#i', $relPath)
        ) {
            return $fallback;
        }

        $target = ($appUrl !== '' ? $appUrl : url('/')) . $relPath;
        if (!empty($parsed['query'])) {
            $target .= '?' . $parsed['query'];
        }

        return $target;
    }
}
