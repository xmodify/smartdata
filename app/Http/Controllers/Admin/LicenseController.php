<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseProgram;
use App\Models\LicenseModule;
use App\Models\LicenseModuleActivation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class LicenseController extends Controller
{
    /**
     * Display a listing of programs and licenses.
     */
    public function index(Request $request)
    {
        // Enforce user limitation
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        // Auto Sync: อัปเดตสถานะคีย์ที่หมดอายุแล้วในฐานข้อมูลเป็น expired
        License::whereIn('status', ['active', 'pending'])
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', Carbon::now())
            ->update(['status' => 'expired']);

        $programs = LicenseProgram::withCount(['licenses', 'aiDocs'])->with(['modules', 'aiDocs' => fn ($q) => $q->latest()])->get();

        // Overall real counts (not affected by pagination/filters)
        $stats = [
            'total' => License::count(),
            'active' => License::where('status', 'active')->count(),
            'expired' => License::where('status', 'expired')->count(),
            'suspended' => License::where('status', 'suspended')->count(),
        ];

        $aiPrograms = LicenseProgram::whereHas('modules', fn ($q) => $q->where('code', 'ai_knowledge'))
            ->with([
                'modules:id,program_id,code,name',
                'licenses' => fn ($q) => $q->with('activatedModules')->orderBy('hcode')->orderBy('customer_name'),
                'aiDocs' => fn ($q) => $q->latest(),
            ])
            ->orderBy('id')
            ->get();
        $requestedAiId = (int) $request->input('ai_program_id', 0);
        $activeAiProgramId = $aiPrograms->contains('id', $requestedAiId)
            ? $requestedAiId
            : (int) ($aiPrograms->first()?->id ?? 0);

        $licenses = License::with(['program', 'activatedModules'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('license_key', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('hcode', 'like', "%{$search}%")
                        ->orWhere('hardware_id', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('program_id'), function ($query) use ($request) {
                $query->where('program_id', $request->input('program_id'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->latest()
            ->paginate(20);

        return view('admin.licenses.index', compact('programs', 'licenses', 'stats', 'aiPrograms', 'activeAiProgramId'));
    }

    /**
     * Store a newly created program.
     */
    public function storeProgram(Request $request)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:191|unique:license_programs,code',
            'description' => 'nullable|string',
            'language' => 'required|string|in:go,laravel,python,csharp',
            'github_token' => 'nullable|string|max:255',
        ]);

        LicenseProgram::create($request->only('name', 'code', 'description', 'language', 'github_token'));

        return redirect()->back()->with('success', 'เพิ่มระบบ/โปรแกรมใหม่สำเร็จ');
    }

    /**
     * Update program details.
     */
    public function updateProgram(Request $request, $id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $program = LicenseProgram::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:191|unique:license_programs,code,' . $program->id,
            'description' => 'nullable|string',
            'language' => 'required|string|in:go,laravel,python,csharp',
            'github_token' => 'nullable|string|max:255',
        ]);

        $program->update($request->only('name', 'code', 'description', 'language', 'github_token'));

        return redirect()->back()->with('success', 'แก้ไขข้อมูลระบบสำเร็จ');
    }

    /**
     * Delete a program.
     */
    public function destroyProgram($id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $program = LicenseProgram::findOrFail($id);

        if ($program->licenses()->exists()) {
            return redirect()->back()->with('error', 'ไม่สามารถลบโปรแกรมได้เนื่องจากมี License ค้างอยู่ในระบบ');
        }

        $program->delete();
        return redirect()->back()->with('success', 'ลบโปรแกรมสำเร็จ');
    }

    /**
     * Store a newly created license.
     */
    public function storeLicense(Request $request)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $request->validate([
            'program_id' => 'required|exists:license_programs,id',
            'customer_name' => 'required|string|max:191',
            'hcode' => 'nullable|string|max:50',
            'hardware_id' => 'nullable|string|max:191',
            'license_type' => 'required|in:full,module',
            'status' => 'required|in:active,suspended,expired,pending',
            'expired_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'modules' => 'nullable|array',
            'modules.*.active' => 'nullable|in:1',
            'modules.*.status' => 'nullable|in:active,suspended,expired,pending',
            'modules.*.expired_at' => 'nullable|date',
        ]);

        $program = LicenseProgram::findOrFail($request->program_id);
        $cleanPrefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $program->code));
        $prefix = substr($cleanPrefix, 0, 6) ?: 'KEY';

        $licenseKey = License::generateKey($prefix);

        $status = $request->status;
        $expiredAt = $request->expired_at ? Carbon::parse($request->expired_at)->endOfDay() : null;

        if ($expiredAt) {
            if ($expiredAt->isPast()) {
                $status = 'expired';
            } elseif ($status === 'expired') {
                $status = 'active';
            }
        }

        $license = License::create([
            'program_id' => $request->program_id,
            'license_key' => $licenseKey,
            'customer_name' => $request->customer_name,
            'hcode' => $request->hcode,
            'hardware_id' => $request->hardware_id,
            'license_type' => $request->license_type,
            'status' => $status,
            'expired_at' => $expiredAt,
            'notes' => $request->notes,
        ]);

        if ($license->license_type === 'module' && $request->has('modules')) {
            foreach ($request->input('modules') as $moduleId => $moduleData) {
                if (isset($moduleData['active']) && $moduleData['active'] == '1') {
                    $modExpiredAt = !empty($moduleData['expired_at']) ? Carbon::parse($moduleData['expired_at'])->endOfDay() : null;
                    LicenseModuleActivation::create([
                        'license_id' => $license->id,
                        'module_id' => $moduleId,
                        'status' => $moduleData['status'] ?? 'active',
                        'expired_at' => $modExpiredAt,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'สร้าง License Key สำเร็จ: ' . $licenseKey);
    }

    /**
     * Update license details.
     */
    public function updateLicense(Request $request, $id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $license = License::findOrFail($id);

        $request->validate([
            'customer_name' => 'required|string|max:191',
            'hcode' => 'nullable|string|max:50',
            'hardware_id' => 'nullable|string|max:191',
            'license_type' => 'required|in:full,module',
            'status' => 'required|in:active,suspended,expired,pending',
            'expired_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'modules' => 'nullable|array',
            'modules.*.active' => 'nullable|in:1',
            'modules.*.status' => 'nullable|in:active,suspended,expired,pending',
            'modules.*.expired_at' => 'nullable|date',
        ]);

        $status = $request->status;
        $expiredAt = $request->expired_at ? Carbon::parse($request->expired_at)->endOfDay() : null;

        if ($expiredAt) {
            if ($expiredAt->isPast()) {
                $status = 'expired';
            } elseif ($status === 'expired') {
                $status = 'active';
            }
        }

        $license->update([
            'customer_name' => $request->customer_name,
            'hcode' => $request->hcode,
            'hardware_id' => $request->hardware_id,
            'license_type' => $request->license_type,
            'status' => $status,
            'expired_at' => $expiredAt,
            'notes' => $request->notes,
        ]);

        // Sync modules
        LicenseModuleActivation::where('license_id', $license->id)->delete();
        if ($license->license_type === 'module' && $request->has('modules')) {
            foreach ($request->input('modules') as $moduleId => $moduleData) {
                if (isset($moduleData['active']) && $moduleData['active'] == '1') {
                    $modExpiredAt = !empty($moduleData['expired_at']) ? Carbon::parse($moduleData['expired_at'])->endOfDay() : null;
                    LicenseModuleActivation::create([
                        'license_id' => $license->id,
                        'module_id' => $moduleId,
                        'status' => $moduleData['status'] ?? 'active',
                        'expired_at' => $modExpiredAt,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'อัปเดต License สำเร็จ');
    }

    /**
     * Store program module
     */
    public function storeModule(Request $request, $program_id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $request->validate([
            'code' => 'required|string|max:191',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
        ]);

        $program = LicenseProgram::findOrFail($program_id);

        $exists = LicenseModule::where('program_id', $program->id)
            ->where('code', $request->code)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'มีรหัสโมดูลนี้ในระบบนี้อยู่แล้ว');
        }

        LicenseModule::create([
            'program_id' => $program->id,
            'code' => $request->code,
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return redirect()->back()->with('success', 'เพิ่มโมดูลใหม่สำเร็จ');
    }

    /**
     * Destroy program module
     */
    public function destroyModule($id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $module = LicenseModule::findOrFail($id);
        
        // Remove activations
        LicenseModuleActivation::where('module_id', $module->id)->delete();
        
        $module->delete();

        return redirect()->back()->with('success', 'ลบโมดูลสำเร็จ');
    }

    /**
     * Delete a license.
     */
    public function destroyLicense($id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403);
        }

        $license = License::findOrFail($id);
        $license->delete();

        return redirect()->back()->with('success', 'ลบ License สำเร็จ');
    }

    /**
     * Public API endpoint to verify license.
     * Request: license_key, program_code, hardware_id, hcode, domain, ip
     */
    public function verify(Request $request)
    {
        $licenseKey = trim((string) $request->input('license_key', ''));
        $programCode = trim((string) $request->input('program_code', ''));
        $hardwareId = trim((string) $request->input('hardware_id', ''));
        $hcode = trim((string) $request->input('hcode', ''));

        if (!$programCode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing program_code parameter.'
            ], 400);
        }

        if (strlen($licenseKey) > 191 || strlen($programCode) > 191 || strlen($hardwareId) > 191 || strlen($hcode) > 50) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid parameter length.'
            ], 400);
        }

        // Handle RiMS specific verification flow
        if ($programCode === 'rims_license') {
            if (empty($hcode)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Missing hcode parameter.'
                ], 400);
            }

            if (empty($licenseKey)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Missing license_key parameter.'
                ], 400);
            }

            // Find program
            $program = LicenseProgram::where('code', 'rims_license')->first();
            if (!$program) {
                return response()->json([
                    'status' => 'invalid_program',
                    'message' => 'Program code is not registered.'
                ], 404);
            }

            // Find license matching key and program
            $license = License::where('license_key', $licenseKey)
                ->where('program_id', $program->id)
                ->first();

            if (!$license) {
                return response()->json([
                    'status' => 'invalid_key',
                    'message' => 'License key is invalid for this program.'
                ], 404);
            }

            // Validate Hospital Code (hcode) using constant-time compare
            if (!hash_equals((string) $license->hcode, $hcode)) {
                Log::warning('License verify failed (invalid_hcode) for rims_license', ['ip' => $request->ip(), 'hcode' => $hcode]);
                return response()->json([
                    'status' => 'invalid_hcode',
                    'message' => 'This license key is registered to another organization code.',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ], 403);
            }

            // Check if pending
            if ($license->status === 'pending') {
                return response()->json([
                    'status' => 'pending',
                    'message' => 'This license is pending activation.',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ], 403);
            }

            // Check if suspended
            if ($license->status === 'suspended') {
                return response()->json([
                    'status' => 'suspended',
                    'message' => 'This license has been suspended.',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ], 403);
            }

            // Check if expired
            if ($license->status === 'expired' || $license->isExpired()) {
                if ($license->status !== 'expired') {
                    $license->update(['status' => 'expired']);
                }
                return response()->json([
                    'status' => 'expired',
                    'message' => 'This license has expired.',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ], 403);
            }

            // Update activated_at and status if empty or pending
            if (is_null($license->activated_at) || $license->status === 'pending') {
                $license->update([
                    'activated_at' => $license->activated_at ?: Carbon::now(),
                    'status' => 'active'
                ]);
            }

            // Fetch modules depending on license type
            $moduleDetails = [];
            if (($license->license_type ?? 'full') === 'full') {
                $programModules = $program->modules()->get();
                foreach ($programModules as $mod) {
                    $moduleDetails[] = [
                        'code' => $mod->code,
                        'name' => $mod->name,
                        'status' => 'active',
                        'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                    ];
                }
            } else {
                $activated = $license->activatedModules()->withPivot('status', 'expired_at')->get();
                foreach ($activated as $mod) {
                    $moduleDetails[] = [
                        'code' => $mod->code,
                        'name' => $mod->name,
                        'status' => $mod->pivot->status,
                        'expired_at' => $mod->pivot->expired_at ? Carbon::parse($mod->pivot->expired_at)->toDateString() : null,
                    ];
                }
            }

            // Query config values from provider_id and moph_alert tables
            $provider = \DB::table('provider_id')->where('name', 'RiMS')->first() 
                ?? \DB::table('provider_id')->first();
            $mophAlert = \DB::table('moph_alert')->where('name', 'RiMS')->first() 
                ?? \DB::table('moph_alert')->first();

            $activeModuleCodes = collect($moduleDetails)
                ->filter(fn ($m) => ($m['status'] ?? '') === 'active' && (empty($m['expired_at']) || !Carbon::parse($m['expired_at'])->isPast()))
                ->pluck('code')
                ->values()
                ->all();
            $configs = array_merge([
                'provider_id_active' => $provider ? $provider->active : 'N',
                'provider_id_client_id' => $provider ? $provider->provider_id_client_id : '',
                'provider_id_secret_key' => $provider ? $provider->provider_id_secret : '',
                'health_id_client_id' => $provider ? $provider->health_id_client_id : '',
                'health_id_client_secret' => $provider ? $provider->health_id_secret : '',
                'moph_alert_active' => $mophAlert ? $mophAlert->active : 'N',
                'moph_alert_client_id' => $mophAlert ? $mophAlert->client_id : '',
                'moph_alert_client_secret' => $mophAlert ? $mophAlert->secret : ''
            ], $this->buildAiConfigs($program, $license, $activeModuleCodes));

            return response()->json([
                'status' => $license->status,
                'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                'license_type' => $license->license_type ?? 'standard',
                'message' => 'ยืนยันลิขสิทธิ์ระบบ RiMS เรียบร้อยแล้ว',
                'modules' => [
                    'moph_alert_2fa',
                    'provider_id_login'
                ],
                'module_details' => $moduleDetails,
                'configs' => $configs,
                'github_token' => $program->github_token
            ]);
        }

        if (!$licenseKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing license_key parameter.'
            ], 400);
        }

        // Find program
        $program = LicenseProgram::where('code', $programCode)->first();
        if (!$program) {
            return response()->json([
                'status' => 'invalid_program',
                'message' => 'Program code is not registered.'
            ], 404);
        }

        // Find license
        $license = License::where('license_key', $licenseKey)
            ->where('program_id', $program->id)
            ->first();

        if (!$license) {
            return response()->json([
                'status' => 'invalid_key',
                'message' => 'License key is invalid for this program.'
            ], 404);
        }

        // Check if pending
        if ($license->status === 'pending') {
            return response()->json([
                'status' => 'pending',
                'message' => 'This license is pending activation.',
                'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
            ], 403);
        }

        // Check if suspended
        if ($license->status === 'suspended') {
            return response()->json([
                'status' => 'suspended',
                'message' => 'This license has been suspended.',
                'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
            ], 403);
        }

        // Check if expired
        if ($license->status === 'expired' || $license->isExpired()) {
            if ($license->status !== 'expired') {
                $license->update(['status' => 'expired']);
            }
            return response()->json([
                'status' => 'expired',
                'message' => 'This license has expired.',
                'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
            ], 403);
        }

        // Validate Hospital Code (hcode) if bound in DB (strict for Laravel clients or whenever provided)
        if (!empty($license->hcode)) {
            $requireHcode = ($program->language ?? '') === 'laravel' || $hcode !== '';
            if ($requireHcode && ($hcode === '' || !hash_equals((string) $license->hcode, $hcode))) {
                Log::warning('License verify failed (invalid_hcode)', ['ip' => $request->ip(), 'program' => $programCode]);
                return response()->json([
                    'status' => 'invalid_hcode',
                    'message' => 'This license is registered to another organization code.',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ], 403);
            }
        }

        // Validate Hardware ID if bound in DB (strict for non-Laravel clients or whenever provided)
        if (!empty($license->hardware_id)) {
            $requireHw = ($program->language ?? '') !== 'laravel' || $hardwareId !== '';
            if ($requireHw && ($hardwareId === '' || !hash_equals((string) $license->hardware_id, $hardwareId))) {
                Log::warning('License verify failed (invalid_hardware)', ['ip' => $request->ip(), 'program' => $programCode]);
                return response()->json([
                    'status' => 'invalid_hardware',
                    'message' => 'This license is bound to a different machine.',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ], 403);
            }
        } else {
            // Auto-bind hardware ID on first check if client provided it
            if (!empty($hardwareId)) {
                $license->update([
                    'hardware_id' => $hardwareId,
                    'activated_at' => Carbon::now(),
                    'status' => 'active'
                ]);
            }
        }

        // Update activated_at and status if empty or pending
        if (is_null($license->activated_at) || $license->status === 'pending') {
            $license->update([
                'activated_at' => $license->activated_at ?: Carbon::now(),
                'status' => 'active'
            ]);
        }

        // Fetch modules depending on license type
        $modules = [];
        $moduleDetails = [];
        if (($license->license_type ?? 'full') === 'full') {
            $programModules = $program->modules()->get();
            $modules = $programModules->pluck('code')->toArray();
            foreach ($programModules as $mod) {
                $moduleDetails[] = [
                    'code' => $mod->code,
                    'name' => $mod->name,
                    'status' => 'active',
                    'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
                ];
            }
        } else {
            $activated = $license->activatedModules()->withPivot('status', 'expired_at')->get();
            foreach ($activated as $mod) {
                $moduleDetails[] = [
                    'code' => $mod->code,
                    'name' => $mod->name,
                    'status' => $mod->pivot->status,
                    'expired_at' => $mod->pivot->expired_at ? Carbon::parse($mod->pivot->expired_at)->toDateString() : null,
                ];

                // Only put in active modules list if active and not expired
                $isExpired = $mod->pivot->expired_at && Carbon::parse($mod->pivot->expired_at)->isPast();
                if ($mod->pivot->status === 'active' && !$isExpired) {
                    $modules[] = $mod->code;
                }
            }
        }

        // Generate tamper-proof Digital Signature
        $expiryStr = $license->expired_at ? $license->expired_at->toIso8601String() : 'never';
        $modulesStr = implode(',', $modules);
        $signaturePayload = implode('|', [
            $license->license_key,
            $program->code,
            $license->status,
            $expiryStr,
            $license->hardware_id ?? 'any',
            $license->hcode ?? 'any',
            $license->license_type ?? 'full',
            $modulesStr
        ]);

        $appKey = (string) config('app.key');
        if ($appKey === '') {
            Log::critical('License signing aborted: APP_KEY is not configured.');
            return response()->json([
                'status' => 'error',
                'message' => 'Server signing key is not configured.'
            ], 500);
        }

        $signature = hash_hmac('sha256', $signaturePayload, $appKey);

        return response()->json([
            'status' => $license->status,
            'license_type' => $license->license_type ?? 'full',
            'modules' => $modules,
            'module_details' => $moduleDetails,
            'configs' => $this->buildAiConfigs($program, $license, $modules),
            'license_key' => $license->license_key,
            'program_name' => $program->name,
            'customer_name' => $license->customer_name,
            'hcode' => $license->hcode,
            'hardware_id' => $license->hardware_id,
            'activated_at' => $license->activated_at ? $license->activated_at->toIso8601String() : null,
            'expired_at' => $license->expired_at ? $license->expired_at->toDateString() : null,
            'expires_in_days' => $license->expired_at ? Carbon::now()->diffInDays($license->expired_at, false) : null,
            'signature' => $signature,
            'github_token' => $program->github_token,
            'verified_at' => Carbon::now()->toIso8601String()
        ]);
    }

    /**
     * สร้างชุดค่า AI (Fast/Deep + Remote Search URL) ส่งไปพร้อม /license/verify
     * ใช้ Key เฉพาะหน่วยงานก่อน หากว่างจึงใช้ Key กลางของโปรแกรม (ไม่ส่งเลยหากสิทธิ์ ai_knowledge ไม่ Active)
     */
    protected function buildAiConfigs(LicenseProgram $program, License $license, array $activeModules): array
    {
        if ($license->status !== 'active' || $license->isExpired()) {
            return [];
        }
        if ($program->modules()->where('code', 'ai_knowledge')->exists() && !in_array('ai_knowledge', $activeModules, true)) {
            return [];
        }

        $url = trim((string) ($program->ai_api_url ?? ''));
        $fast = trim((string) ($program->ai_model_fast ?? ''));
        if ($url === '' || $fast === '') {
            return [];
        }

        try {
            $perHospitalKey = trim((string) ($license->ai_api_key ?? ''));
        } catch (\Throwable) {
            $perHospitalKey = '';
        }
        try {
            $programKey = trim((string) ($program->ai_api_key ?? ''));
        } catch (\Throwable) {
            $programKey = '';
        }

        $effectiveKey = $perHospitalKey !== '' ? $perHospitalKey : $programKey;
        $effectiveProvider = trim((string) ($license->ai_provider ?: $program->ai_provider ?: 'openai_compatible'));

        return [
            'ai_provider' => $effectiveProvider,
            'ai_api_url' => $url,
            'ai_api_key' => $effectiveKey,
            'ai_model_name' => $fast,
            'ai_model_deep' => trim((string) ($program->ai_model_deep ?: $fast)),
            'ai_rag_api_url' => url('/license/ai/search'),
        ];
    }

    /**
     * Public API endpoint to request activation (pending license).
     * Request: program_code, hardware_id, customer_name, customer_email, notes
     */
    public function requestActivation(Request $request)
    {
        $programCode = trim((string) $request->input('program_code', ''));
        $hardwareId = trim((string) $request->input('hardware_id', ''));
        $customerName = trim((string) $request->input('customer_name', ''));
        $customerEmail = trim((string) $request->input('customer_email', ''));
        $notes = trim((string) $request->input('notes', ''));

        if (!$programCode || !$hardwareId || !$customerName) {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing program_code, hardware_id, or customer_name parameter.'
            ], 400);
        }

        if (strlen($programCode) > 191 || strlen($hardwareId) > 191 || strlen($customerName) > 191 || strlen($customerEmail) > 191 || strlen($notes) > 1000) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid parameter length.'
            ], 400);
        }

        $program = LicenseProgram::where('code', $programCode)->first();
        if (!$program) {
            return response()->json([
                'status' => 'invalid_program',
                'message' => 'Program code is not registered.'
            ], 404);
        }

        // Check if a request or license for this hardware_id and program already exists
        $existing = License::where('program_id', $program->id)
            ->where('hardware_id', $hardwareId)
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'exists',
                'message' => 'An activation request or license already exists for this device.',
                'license_key' => $existing->license_key,
                'license_status' => $existing->status
            ], 200);
        }

        // Create pending license request
        $cleanPrefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $program->code));
        $prefix = substr($cleanPrefix, 0, 6) ?: 'KEY';
        $licenseKey = License::generateKey($prefix);

        $license = License::create([
            'program_id' => $program->id,
            'license_key' => $licenseKey,
            'customer_name' => $customerName,
            'hardware_id' => $hardwareId,
            'status' => 'pending',
            'notes' => implode("\n", array_filter([
                "ส่งคำขอจาก Client App (Go Program)",
                "Email: " . $customerEmail,
                $notes
            ]))
        ]);

        return response()->json([
            'status' => 'pending',
            'message' => 'Activation request received. Please notify admin to activate.',
            'license_key' => $licenseKey
        ], 201);
    }
}
