@extends('layouts.admin')

@section('title', 'ตั้งค่า SmartData Copilot (AI Engine) - SmartData')

@push('styles')
<style>
.provider-radio-card {
    transition: all 0.2s ease-in-out;
}
.provider-radio-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.gemini-pill {
    font-size: 0.82rem;
    padding: 0.25rem 0.75rem;
    border-radius: 50rem;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
    background-color: #ffffff;
    border: 1px solid #dee2e6;
    color: #495057;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    user-select: none;
    line-height: 1.4;
}
.gemini-pill:hover {
    border-color: #0d6efd;
    background-color: #f8f9fa;
    transform: translateY(-1px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.06);
}
.gemini-pill.pill-rec {
    background-color: #f0fdf4;
    border-color: #86efac;
    color: #166534;
}
.gemini-pill.pill-rec:hover {
    background-color: #dcfce7;
    border-color: #22c55e;
}
.gemini-pill.pill-fast {
    background-color: #fffbeb;
    border-color: #fde68a;
    color: #92400e;
}
.gemini-pill.pill-fast:hover {
    background-color: #fef3c7;
    border-color: #f59e0b;
}
.gemini-pill.active {
    background-color: #198754 !important;
    border-color: #198754 !important;
    color: #ffffff !important;
    font-weight: 600;
    box-shadow: 0 2px 6px rgba(25, 135, 84, 0.35);
}
.ai-model-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 1rem;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.ai-model-box:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}
.ai-model-box .form-control,
.ai-model-box .btn.dropdown-toggle {
    background: #ffffff !important;
    border: 1px solid #dbe2ea !important;
    font-size: 0.88rem;
}
.ai-model-box .form-control:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 0.15rem rgba(59, 130, 246, 0.12) !important;
}
.ai-model-desc {
    margin-top: auto;
    padding-top: 0.65rem;
    border-top: 1px dashed #e2e8f0;
    font-size: 0.76rem;
    color: #64748b;
    line-height: 1.45;
}
.ai-settings-tabs {
    display: inline-flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    max-width: 100%;
    background: #eef2f7;
    padding: 4px;
    border-radius: 50rem;
    gap: 4px;
    scrollbar-width: none;
}
.ai-settings-tabs::-webkit-scrollbar { display: none; }
.ai-settings-tabs .nav-link {
    border-radius: 50rem;
    color: #475569;
    font-weight: 600;
    font-size: 0.9rem;
    padding: 0.45rem 1.15rem;
    white-space: nowrap;
    border: 0;
}
.ai-settings-tabs .nav-link.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
}
</style>
@endpush

@section('content')
@php
    $isCopilotEnabled = ($settings['copilot_enabled'] ?? 'Y') === 'Y';
    $rawActiveProvider = $settings['active_provider'] ?? 'gb10';
    $activeProvider = in_array($rawActiveProvider, ['gb10', 'gemini', 'bms'], true)
        ? $rawActiveProvider
        : ($rawActiveProvider === 'ollama' ? 'gb10' : 'gemini');
    $gb10BaseUrl = !empty($settings['gb10_base_url']) ? $settings['gb10_base_url'] : config('ai.api_url', 'http://192.168.1.100:4000/v1');
    $gb10ApiKey = $settings['gb10_api_key'] ?? '';
    $gb10ModelFast = !empty($settings['gb10_model_fast']) ? $settings['gb10_model_fast'] : (!empty($settings['gb10_model']) ? $settings['gb10_model'] : config('ai.models.fast', 'hospital-fast'));
    $gb10ModelDeep = !empty($settings['gb10_model_deep']) ? $settings['gb10_model_deep'] : config('ai.models.deep', 'hospital-deep');
    $gb10EmbedModel = !empty($settings['gb10_embed_model']) ? $settings['gb10_embed_model'] : config('ai.models.embed', 'hospital-embed');
    $gb10EmbedDim = !empty($settings['gb10_embed_dim']) ? $settings['gb10_embed_dim'] : '1024';
    $geminiFast = $settings['gemini_model'] ?? 'gemini-3.5-flash-lite';
    $geminiDeep = $settings['gemini_deep_model'] ?? 'gemini-3.5-flash-lite';
    $geminiEmbed = $settings['gemini_embed_model'] ?? 'gemini-embedding-001';
    $goAiUrl = !empty($settings['go_ai_url']) ? $settings['go_ai_url'] : config('ai.go_url', 'http://127.0.0.1:8090');
    $goAiToken = $settings['go_ai_token'] ?? '';
    $goDeepConcurrent = $settings['go_ai_deep_concurrent'] ?? config('ai.go_max_deep_concurrent', 4);
    $goDeepFallback = ($settings['go_ai_deep_fallback'] ?? 'Y') !== 'N';
    $goEnableAnalysis = ($settings['go_ai_enable_analysis'] ?? 'N') === 'Y';
    $goStatus = $goStatus ?? ['ready' => false, 'status' => 'unknown', 'message' => '', 'install_command' => ''];
    $lineEnabled = ($settings['line_oa_enabled'] ?? 'N') === 'Y';
    $lineWebhookUrl = url('/api/line/webhook');
    $lineGroups = $lineGroups ?? collect();
    $lineUsers = $lineUsers ?? collect();
    $donkeyModules = $donkeyModules ?? collect();
    $activeTab = session('active_tab', request('tab', 'engine'));
@endphp

<div class="container-fluid py-4 px-3 px-md-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-muted"><i class="fas fa-home me-1"></i>Admin</a></li>
                    <li class="breadcrumb-item active" aria-current="page">ตั้งค่า SmartData Copilot</li>
                </ol>
            </nav>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-robot text-primary me-2"></i>ตั้งค่า SmartData Copilot (AI Engine)
            </h3>
            <p class="text-muted small mb-0">จัดการ 3 โมเดล (Fast / Deep / Embed), Go AI Microservice และช่องทาง LINE OA</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.ai.knowledge') }}" class="btn btn-sm btn-outline-info rounded-pill px-3">
                <i class="fas fa-book-medical me-1"></i> คลังความรู้ AI
            </a>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้า Admin
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3 mb-3 py-2 px-3 small" role="alert">
        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif
    @if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show shadow-sm border-0 rounded-3 mb-3 py-2 px-3 small" role="alert">
        <i class="fas fa-triangle-exclamation me-2"></i>{{ session('warning') }}
        <a href="{{ route('admin.ai.knowledge', ['tab' => 'schema']) }}" class="alert-link ms-1">เปิดหน้าฐานความรู้ AI</a>
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3 mb-3 py-2 px-3 small" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- Navigation Tabs -->
    <div class="mb-4">
        <ul class="nav ai-settings-tabs" id="aiSettingsTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab !== 'line' ? 'active' : '' }}" id="tab-engine-btn" data-bs-toggle="tab" data-bs-target="#tab-engine" type="button" role="tab">
                    <i class="fas fa-microchip text-primary me-1"></i> AI Engine &amp; 3 โมเดล
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'line' ? 'active' : '' }}" id="tab-line-btn" data-bs-toggle="tab" data-bs-target="#tab-line" type="button" role="tab">
                    <i class="fab fa-line text-success me-1"></i> LINE OA (กลุ่ม &amp; แชต 1:1)
                    <span class="badge rounded-pill ms-1 {{ $lineEnabled ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.72rem;">
                        {{ $lineGroups->count() + $lineUsers->count() }}
                    </span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="aiSettingsTabContent">
        <!-- ===================== TAB 1: AI ENGINE & 3 MODELS ===================== -->
        <div class="tab-pane fade {{ $activeTab !== 'line' ? 'show active' : '' }}" id="tab-engine" role="tabpanel">
            <form action="{{ route('admin.ai.settings.update') }}" method="POST">
                @csrf
                <input type="hidden" name="form_section" value="engine">

                <!-- Top Row: Master Copilot Switch + Go AI Engine (Equal Height 2 Columns) -->
                <div class="row g-3 mb-4 align-items-stretch">
                    <!-- Left: Copilot Master Switch & Concurrency -->
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 h-100 d-flex flex-column" style="border-left: 4px solid {{ $isCopilotEnabled ? '#22c55e' : '#ef4444' }} !important;">
                            <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-3">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 {{ $isCopilotEnabled ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}" style="width: 46px; height: 46px;">
                                            <i class="fas {{ $isCopilotEnabled ? 'fa-power-off' : 'fa-ban' }} fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">ระบบ SmartData Copilot</div>
                                            <span class="badge rounded-pill {{ $isCopilotEnabled ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fw-normal">
                                                {{ $isCopilotEnabled ? 'เปิดใช้งานอยู่ (Active)' : 'ปิดชั่วคราว (Disabled)' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="copilot_enabled" id="copilot_enabled" value="Y" {{ $isCopilotEnabled ? 'checked' : '' }} style="width: 3rem; height: 1.5rem; cursor: pointer;">
                                    </div>
                                </div>
                                <div class="pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted">
                                        <i class="fas fa-shield-alt text-primary me-1"></i> จำกัดคำขอพร้อมกัน (แนะนำ 3–8)
                                    </div>
                                    <div class="input-group input-group-sm" style="width: 155px;">
                                        <span class="input-group-text bg-light border-0">สูงสุด</span>
                                        <input type="number" name="copilot_max_concurrent" class="form-control text-center fw-bold text-primary bg-light border-0" min="1" max="20" value="{{ $settings['copilot_max_concurrent'] ?? 5 }}">
                                        <span class="input-group-text bg-light border-0">คำขอ</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Go AI Microservice Engine -->
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 h-100 d-flex flex-column" style="border-left: 4px solid {{ !empty($goStatus['ready']) ? '#0ea5e9' : '#f59e0b' }} !important;">
                            <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-2">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <div class="fw-bold text-dark d-flex align-items-center flex-wrap gap-2">
                                            <span><i class="fas fa-bolt text-info me-1"></i>Go AI Microservice Engine</span>
                                            <span id="go-status-badge" class="badge {{ !empty($goStatus['ready']) ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} rounded-pill px-2 py-1 fw-normal">
                                                @if(!empty($goStatus['ready']))
                                                    <i class="fas fa-check-circle me-1"></i> พร้อมใช้ (v{{ $goStatus['running_version'] ?? '' }}){{ !empty($goStatus['mock_mode']) ? ' • Mock' : '' }}
                                                @else
                                                    <i class="fas fa-exclamation-triangle me-1"></i> {{ $goStatus['status'] === 'outdated' ? 'เวอร์ชันเก่า' : 'ยังไม่เปิดบริการ' }}
                                                @endif
                                            </span>
                                        </div>
                                        <div id="go-status-alert" class="small mt-1 {{ !empty($goStatus['ready']) ? 'text-success' : 'text-warning-emphasis' }}">
                                            {{ $goStatus['message'] ?? '' }}
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3" onclick="manageGoService('restart')">
                                        <i class="fas fa-play me-1"></i> เปิด / รีสตาร์ต Go AI
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="refreshGoStatus()">
                                        <i class="fas fa-sync-alt me-1"></i> ตรวจสอบ
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="viewGoLogs()">
                                        <i class="fas fa-terminal me-1"></i> Log
                                    </button>
                                    @if(($goStatus['os'] ?? '') === 'Windows')
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#go-service-values" aria-expanded="false">
                                            <i class="fas fa-copy me-1"></i> ค่าตั้งบริการเบื้องหลัง
                                        </button>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 ms-auto" data-bs-toggle="collapse" data-bs-target="#go-advanced-settings" aria-expanded="false">
                                        <i class="fas fa-sliders-h me-1"></i> ขั้นสูง
                                    </button>
                                </div>
                                @if(($goStatus['os'] ?? '') === 'Windows')
                                    {{-- ค่าสำหรับกรอกใน HostLite (Services → Add Service) หรือโปรแกรมจัดการบริการอื่น --}}
                                    <div class="collapse mt-2 pt-3 border-top" id="go-service-values">
                                        <div class="small text-muted mb-2">
                                            ใช้เมื่อต้องการให้ Go AI เปิดเองพร้อมเครื่อง เช่น HostLite → <b>Services</b> → <b>+ Add Service</b> แล้วคัดลอกไปวางทีละช่อง
                                        </div>
                                        @foreach([
                                            'Service Name' => 'SmartData AI',
                                            'Executable / Cmd' => 'bin/' . basename(str_replace('\\', '/', $goStatus['binary_path'] ?? '')),
                                            'Arguments' => '-env .env',
                                            'Working Dir' => str_replace('\\', '/', base_path()),
                                        ] as $label => $value)
                                            <label class="form-label small fw-bold text-muted mb-1">{{ $label }}</label>
                                            <div class="input-group input-group-sm mb-2">
                                                <input type="text" class="form-control font-monospace bg-light" value="{{ $value }}" readonly aria-label="{{ $label }}">
                                                <button type="button" class="btn btn-outline-secondary" onclick="copyGoValue(this)" title="คัดลอก"><i class="fas fa-copy"></i></button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <!-- Collapsible Go Advanced Settings -->
                                <div class="collapse mt-2 pt-3 border-top" id="go-advanced-settings">
                                    @if(empty($goStatus['ready']) && !empty($goStatus['install_command']) && ($goStatus['os'] ?? '') !== 'Windows')
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted mb-1">
                                                คำสั่งติดตั้ง systemd (กรณีติด SELinux):
                                            </label>
                                            <div class="input-group input-group-sm">
                                                <input type="text" id="go_install_cmd" class="form-control font-monospace bg-light" value="{{ $goStatus['install_command'] }}" readonly>
                                                <button type="button" class="btn btn-outline-secondary" onclick="copyGoCmd()"><i class="fas fa-copy"></i></button>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted mb-1">Go Service URL</label>
                                            <input type="text" id="go_ai_url" name="go_ai_url" value="{{ $goAiUrl }}" class="form-control form-control-sm bg-light font-monospace" placeholder="http://127.0.0.1:8090">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted mb-1">คิว Deep สูงสุด (สตรีม)</label>
                                            <input type="number" name="go_ai_deep_concurrent" min="1" max="16" value="{{ $goDeepConcurrent }}" class="form-control form-control-sm bg-light text-center fw-bold">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold text-muted mb-1">Internal Auth Token (เว้นว่าง = Auto-Token จาก APP_KEY)</label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" id="go_ai_token" name="go_ai_token" value="{{ $goAiToken }}" class="form-control bg-light font-monospace" placeholder="สร้างอัตโนมัติจาก APP_KEY">
                                                <button class="btn btn-light border" type="button" onclick="togglePassword('go_ai_token', this)"><i class="fas fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <div class="form-check form-switch small">
                                                <input class="form-check-input" type="checkbox" name="go_ai_deep_fallback" id="go_ai_deep_fallback" value="Y" {{ $goDeepFallback ? 'checked' : '' }}>
                                                <label class="form-check-label" for="go_ai_deep_fallback">Auto Fallback (Deep → Fast เมื่อคิวเต็ม)</label>
                                            </div>
                                            <div class="form-check form-switch small">
                                                <input class="form-check-input" type="checkbox" name="go_ai_enable_analysis" id="go_ai_enable_analysis" value="Y" {{ $goEnableAnalysis ? 'checked' : '' }}>
                                                <label class="form-check-label" for="go_ai_enable_analysis">วิเคราะห์ SQL ทุกครั้ง (ปกติเฉพาะคำถามเชิงลึก)</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Card: AI & LLM Connection (3 Equal-Height Model Boxes) -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-1 text-dark d-flex align-items-center flex-wrap gap-2">
                                <span><i class="fas fa-cog text-warning me-2"></i>ตั้งค่า AI &amp; LLM Connection</span>
                                <span id="header_provider_badge" class="badge {{ $activeProvider === 'gb10' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} rounded-pill fs-6 fw-normal px-3 py-1">
                                    {{ $activeProvider === 'gb10' ? 'On-Premise AI (Local Server)' : ($activeProvider === 'bms' ? 'BMS Session (BMS Cloud AI)' : 'Google Gemini') }}
                                </span>
                            </h5>
                            <p class="text-muted small mb-0">กำหนด Endpoint และ 3 โมเดลมาตรฐาน (Fast / Deep / Embed) สำหรับดองกี้ประจำทุกโมดูล</p>
                        </div>
                        <button type="button" id="header_gemini_table_btn" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="openGeminiListModal()" style="{{ $activeProvider === 'gemini' ? '' : 'display: none;' }}">
                            <i class="fas fa-list-ul me-1"></i> ดูตารางทุกโมเดล
                        </button>
                    </div>

                    <div class="card-body p-4 pt-3">
                        <!-- Row 1: Provider & Endpoint URL -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted mb-1">ผู้ให้บริการ AI (AI Provider)</label>
                                <select id="active_provider_select" name="active_provider" class="form-select bg-light border-0 shadow-sm fw-semibold text-primary py-2" onchange="switchProvider(this.value)">
                                    <option value="gb10" {{ $activeProvider === 'gb10' ? 'selected' : '' }}>1. On-Premise AI Server (Local LLM / Offline 100%)</option>
                                    <option value="gemini" {{ $activeProvider === 'gemini' ? 'selected' : '' }}>2. Google Gemini (Cloud API เร็ว/คุ้มค่า)</option>
                                    <option value="bms" {{ $activeProvider === 'bms' ? 'selected' : '' }}>3. BMS Session (BMS Cloud AI ผ่าน HOSxP — ชั่วคราว)</option>
                                </select>
                                <div class="small text-muted mt-1" id="provider_description">
                                    @if($activeProvider === 'gb10')
                                        <span class="text-success"><i class="fas fa-server me-1"></i> On-Premise AI (OpenAI-Compatible / LiteLLM / vLLM) • 100% Offline ในเครือข่าย รพ.</span>
                                    @else
                                        <span class="text-primary"><i class="fab fa-google me-1"></i> Google Official Cloud API (OpenAI-Compatible ผ่าน Go AI)</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div id="base-url-gb10" class="provider-base-url-section" style="{{ $activeProvider === 'gb10' ? '' : 'display: none;' }}">
                                    <label class="form-label fw-bold small text-muted mb-1">On-Premise AI Endpoint URL (LiteLLM / vLLM OpenAI-Compatible)</label>
                                    <input type="text" id="gb10_base_url" name="gb10_base_url" value="{{ $gb10BaseUrl }}" class="form-control bg-light border-0 shadow-sm font-monospace py-2" placeholder="http://192.168.1.100:4000/v1">
                                    <div class="small text-muted mt-1"><i class="fas fa-network-wired me-1"></i> รองรับ LiteLLM Proxy (<code>:4000/v1</code>) หรือ vLLM (<code>:8000/v1</code>)</div>
                                </div>
                                <div id="base-url-gemini" class="provider-base-url-section" style="{{ $activeProvider === 'gemini' ? '' : 'display: none;' }}">
                                    <label class="form-label fw-bold small text-muted mb-1">AI API Base URL (Google Cloud Official API)</label>
                                    <input type="text" class="form-control bg-light border-0 shadow-sm font-monospace py-2" value="https://generativelanguage.googleapis.com" readonly>
                                    <div class="small text-success mt-1"><i class="fas fa-check-circle me-1"></i> เชื่อมต่อ Google Official Cloud API โดยตรง (ไม่ต้องแก้ไข)</div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-3 text-muted opacity-25">

                        <!-- ===== 1. On-Premise AI (Local Server) Config Section ===== -->
                        <div id="section-gb10" class="provider-config-section" style="{{ $activeProvider === 'gb10' ? '' : 'display: none;' }}">
                            <input type="hidden" id="gb10_api_mode" name="gb10_api_mode" value="openai">
                            <div class="row g-3 mb-3">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                        <label class="form-label fw-bold small text-dark mb-0"><i class="fas fa-key text-success me-1"></i> API Token ของระบบ SmartData (LiteLLM Virtual Key)</label>
                                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="fetchGb10Models()">
                                            <i class="fas fa-sync-alt me-1"></i> ดึงรายชื่อโมเดลจากเครื่อง On-Premise AI
                                        </button>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0"><i class="fas fa-lock text-muted"></i></span>
                                        <input type="password" id="gb10_api_key" name="gb10_api_key" value="{{ $gb10ApiKey }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="sk-smartdata-xxxxxxxx (เว้นว่างได้หากยังไม่เปิด Auth)">
                                        <button class="btn btn-light border-0" type="button" onclick="togglePassword('gb10_api_key', this)"><i class="fas fa-eye"></i></button>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 align-items-stretch">
                                <!-- GB10 Box 1: Fast -->
                                <div class="col-md-4">
                                    <div class="ai-model-box">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-dark"><i class="fas fa-bolt text-success me-1"></i> 1. Fast Model</span>
                                            <span class="badge bg-success-subtle text-success rounded-pill">SQL &amp; ตอบไว</span>
                                        </div>
                                        <input type="text" id="gb10_model_fast" name="gb10_model_fast" value="{{ $gb10ModelFast }}" class="form-control font-monospace mb-2" placeholder="hospital-fast" list="gb10_chat_models_datalist">
                                        <input type="hidden" id="gb10_model" name="gb10_model" value="{{ $gb10ModelFast }}">
                                        <datalist id="gb10_chat_models_datalist"></datalist>
                                        <div class="d-flex flex-wrap gap-1 mb-2" id="gb10-fast-pills">
                                            <button type="button" class="gemini-pill pill-rec {{ $gb10ModelFast === 'hospital-fast' ? 'active' : '' }}" data-model="hospital-fast" onclick="selectGb10Fast('hospital-fast', this)">⭐ hospital-fast</button>
                                            <button type="button" class="gemini-pill pill-fast {{ $gb10ModelFast === 'Qwen3.5-35B-A3B' ? 'active' : '' }}" data-model="Qwen3.5-35B-A3B" onclick="selectGb10Fast('Qwen3.5-35B-A3B', this)">Qwen3.5-35B-A3B</button>
                                            <button type="button" class="gemini-pill {{ $gb10ModelFast === 'qwen2.5-32b' ? 'active' : '' }}" data-model="qwen2.5-32b" onclick="selectGb10Fast('qwen2.5-32b', this)">qwen2.5-32b</button>
                                        </div>
                                        <div class="ai-model-desc">แปลงภาษาคนเป็น SQL, สรุปข้อมูลทั่วไป และตอบคำถามหน้าด่าน</div>
                                    </div>
                                </div>

                                <!-- GB10 Box 2: Deep -->
                                <div class="col-md-4">
                                    <div class="ai-model-box">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-dark"><i class="fas fa-brain text-warning me-1"></i> 2. Deep Model</span>
                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">วิเคราะห์เชิงลึก</span>
                                        </div>
                                        <input type="text" id="gb10_model_deep" name="gb10_model_deep" value="{{ $gb10ModelDeep }}" class="form-control font-monospace mb-2" placeholder="hospital-deep" list="gb10_chat_models_datalist">
                                        <div class="d-flex flex-wrap gap-1 mb-2" id="gb10-deep-pills">
                                            <button type="button" class="gemini-pill pill-rec {{ $gb10ModelDeep === 'hospital-deep' ? 'active' : '' }}" data-model="hospital-deep" onclick="selectGb10Deep('hospital-deep', this)">⭐ hospital-deep</button>
                                            <button type="button" class="gemini-pill pill-fast {{ $gb10ModelDeep === 'Qwen3.5-122B-A10B' ? 'active' : '' }}" data-model="Qwen3.5-122B-A10B" onclick="selectGb10Deep('Qwen3.5-122B-A10B', this)">Qwen3.5-122B-A10B</button>
                                            <button type="button" class="gemini-pill {{ $gb10ModelDeep === 'qwen2.5-72b' ? 'active' : '' }}" data-model="qwen2.5-72b" onclick="selectGb10Deep('qwen2.5-72b', this)">qwen2.5-72b</button>
                                        </div>
                                        <div class="ai-model-desc">วิเคราะห์แนวโน้ม, คาดการณ์สต็อก/งบประมาณ, IPD Surveillance และ Pre-Audit</div>
                                    </div>
                                </div>

                                <!-- GB10 Box 3: Embed -->
                                <div class="col-md-4">
                                    <div class="ai-model-box">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-dark"><i class="fas fa-project-diagram text-primary me-1"></i> 3. Embed Model</span>
                                            <span class="badge bg-primary-subtle text-primary rounded-pill">Vector RAG</span>
                                        </div>
                                        <div class="input-group mb-2">
                                            <input type="text" id="gb10_embed_model" name="gb10_embed_model" value="{{ $gb10EmbedModel }}" class="form-control font-monospace" placeholder="hospital-embed" list="gb10_embed_models_datalist">
                                            <input type="number" id="gb10_embed_dim" name="gb10_embed_dim" value="{{ $gb10EmbedDim }}" class="form-control text-center" style="max-width: 74px;" title="มิติ Vector">
                                        </div>
                                        <datalist id="gb10_embed_models_datalist"></datalist>
                                        <div class="d-flex flex-wrap gap-1 mb-2" id="gb10-embed-pills">
                                            <button type="button" class="gemini-pill pill-rec {{ $gb10EmbedModel === 'hospital-embed' ? 'active' : '' }}" data-model="hospital-embed" onclick="selectGb10Embed('hospital-embed', this)">⭐ hospital-embed</button>
                                            <button type="button" class="gemini-pill pill-fast {{ $gb10EmbedModel === 'bge-m3' ? 'active' : '' }}" data-model="bge-m3" onclick="selectGb10Embed('bge-m3', this)">bge-m3</button>
                                            <button type="button" class="gemini-pill {{ $gb10EmbedModel === 'Qwen3-Embedding-8B' ? 'active' : '' }}" data-model="Qwen3-Embedding-8B" onclick="selectGb10Embed('Qwen3-Embedding-8B', this)">Qwen3-Embed-8B</button>
                                        </div>
                                        <div class="ai-model-desc">ค้นหา Schema (<code>ai_knowledge_vectors</code>) และเอกสารคลังความรู้</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ===== 3. BMS Session Config Section ===== -->
                        <div id="section-bms" class="provider-config-section" style="{{ $activeProvider === 'bms' ? '' : 'display: none;' }}">
                            @php $bmsActive = \Illuminate\Support\Facades\Schema::hasTable('bms_sessions') ? \App\Models\BmsSession::getValidSession() : null; @endphp
                            <div class="alert {{ $bmsActive ? 'alert-success' : 'alert-warning' }} border-0 small mb-3">
                                @if($bmsActive)
                                    <i class="fas fa-check-circle me-1"></i> มี BMS Session พร้อมใช้งาน ({{ $bmsActive->maskedId() }}) หมดอายุ {{ $bmsActive->expires_at?->format('d/m H:i') }}
                                @else
                                    <i class="fas fa-exclamation-triangle me-1"></i> ยังไม่มี BMS Session — เปิดระบบผ่านโปรแกรม HOSxP เพื่อรับ Session
                                @endif
                                <a href="{{ route('admin.ai.bms_sessions') }}" class="ms-2">ดู/จัดการ BMS Session</a>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted mb-1">Fast Model</label>
                                    <input type="text" name="bms_model_fast" value="{{ $settings['bms_model_fast'] ?? 'gemma4' }}" class="form-control bg-light border-0 shadow-sm font-monospace">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted mb-1">Deep Model</label>
                                    <input type="text" name="bms_model_deep" value="{{ $settings['bms_model_deep'] ?? 'glm-5.1' }}" class="form-control bg-light border-0 shadow-sm font-monospace">
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted mb-1">รับ Session เฉพาะรหัส รพ.</label>
                                    <input type="text" name="bms_hospital_code" value="{{ $settings['bms_hospital_code'] ?? '' }}" maxlength="10" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="เช่น 10989 (เว้นว่าง = รับทุก รพ.)">
                                </div>
                                <div class="col-md-6 small text-muted align-self-end">ระบบหมุนเวียนใช้ Session ทุกตัวที่พร้อมใช้งานสลับกันไปในแต่ละคำถาม เพื่อกระจายการใช้งานระหว่างผู้ใช้</div>
                            </div>
                            <div class="alert alert-warning border-0 small mt-3 mb-0">
                                <i class="fas fa-info-circle me-1"></i> โหมดชั่วคราวระหว่างรอเครื่อง GX10: ดองกี้ตอบเรื่องสถิติ/ตัวเลขของโมดูลได้ตามปกติ แต่<strong>ค้นเอกสารคลังความรู้ (RAG) ไม่ได้</strong> เพราะ BMS ไม่มีโมเดล Embed
                                — และข้อมูลที่ถามจะส่งออกนอก รพ. ไปยัง BMS (ระบบบล็อกการถามข้อมูลผู้ป่วยรายบุคคลให้อัตโนมัติ)
                            </div>
                        </div>

                        <!-- ===== 2. Google Gemini Config Section ===== -->
                        <div id="section-gemini" class="provider-config-section" style="{{ $activeProvider === 'gemini' ? '' : 'display: none;' }}">
                            @if(!empty($geminiQuota))
                            <div class="card border-0 bg-light mb-3"><div class="card-body py-2 px-3">
                                <div class="fw-bold small mb-1"><i class="fas fa-tachometer-alt text-primary me-1"></i> โควตา Gemini วันนี้ (นับโดยระบบนี้ — รวมแชตและการสร้างความรู้)</div>
                                @foreach($geminiQuota as $q)
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small py-1">
                                        <code>{{ $q['model'] }}</code>
                                        <span>
                                            @if($q['blocked_until'])
                                                <span class="badge bg-danger">เต็ม — ใช้ได้อีกประมาณ {{ $q['blocked_until']->format('H:i') }} น.</span>
                                            @endif
                                            ใช้ {{ number_format($q['used_day']) }}{{ $q['rpd'] ? ' / ' . number_format($q['rpd']) . ' ต่อวัน (' . $q['pct'] . '%)' : ' ครั้ง (ไม่ทราบเพดาน)' }}
                                            @if($q['rpm']) • {{ $q['rpm'] }} ต่อนาที @endif
                                        </span>
                                    </div>
                                @endforeach
                                <div class="text-muted" style="font-size: .75rem;">รีเซ็ตเที่ยงคืนเวลาแปซิฟิก (ประมาณ 15:00 น. เวลาไทย) • เพดานเดาจากชื่อรุ่น ปรับได้ด้านล่าง</div>
                                <details class="mt-1"><summary class="small text-muted">ปรับเพดานโควตาเอง</summary>
                                    <textarea name="gemini_limits" rows="3" class="form-control form-control-sm font-monospace mt-1" placeholder='{"ชื่อรุ่น": {"rpm": 15, "rpd": 500}}'>{{ $settings['gemini_limits'] ?? '' }}</textarea>
                                </details>
                            </div></div>
                            @endif
                            <div class="form-check form-switch small mb-3">
                                <input class="form-check-input" type="checkbox" name="ai_fallback_bms" id="ai_fallback_bms" value="Y" {{ ($settings['ai_fallback_bms'] ?? 'Y') !== 'N' ? 'checked' : '' }}>
                                <label class="form-check-label" for="ai_fallback_bms">สำรองอัตโนมัติ: เมื่อโควตา Gemini เต็ม ให้ตอบผ่าน BMS Session แทน (ถ้ามี Session ที่ใช้ได้ — ตอบโดยไม่ค้นฐานความรู้)</label>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                        <label class="form-label fw-bold small text-dark mb-0">
                                            <i class="fas fa-key text-primary me-1"></i> Gemini API Key <span class="text-danger small">(จำเป็นสำหรับ Gemini)</span>
                                        </label>
                                        <div class="d-flex align-items-center gap-2">
                                            <span id="gemini-status-badge" class="text-success small fw-semibold" style="display: none;">
                                                <i class="fas fa-check-circle me-1"></i> <span id="gemini-status-count"></span>
                                            </span>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="fetchGeminiModels()">
                                                <i class="fas fa-search me-1"></i> ค้นหาโมเดลที่ใช้งานได้
                                            </button>
                                        </div>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0"><i class="fas fa-key text-muted"></i></span>
                                        <input type="password" id="gemini_api_key" name="gemini_api_key" value="{{ $settings['gemini_api_key'] ?? '' }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="AIzaSy...">
                                        <button class="btn btn-light border-0" type="button" onclick="togglePassword('gemini_api_key', this)"><i class="fas fa-eye"></i></button>
                                    </div>
                                    <small class="text-muted d-block mt-1">ขอรับ API Key ได้ที่ <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-primary text-decoration-none">Google AI Studio</a></small>
                                </div>
                            </div>

                            <div class="row g-3 align-items-stretch">
                                <!-- Gemini Box 1: Fast -->
                                <div class="col-md-4">
                                    <div class="ai-model-box">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-dark"><i class="fas fa-bolt text-success me-1"></i> 1. Fast Model</span>
                                            <span class="badge bg-success-subtle text-success rounded-pill">SQL &amp; ตอบไว</span>
                                        </div>
                                        <div class="input-group mb-2">
                                            <input type="text" id="gemini_model" name="gemini_model" value="{{ $geminiFast }}" class="form-control font-monospace" placeholder="gemini-2.0-flash" list="gemini_chat_models_datalist">
                                            <button class="btn btn-light dropdown-toggle px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="เลือกรุ่น"></button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0" id="gemini_chat_dropdown" style="max-height: 260px; overflow-y: auto;">
                                                <li><h6 class="dropdown-header">โมเดลตอบไว (Fast)</h6></li>
                                                <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('gemini-3.5-flash-lite')"><strong>gemini-3.5-flash-lite</strong></a></li>
                                            </ul>
                                        </div>
                                        <datalist id="gemini_chat_models_datalist"></datalist>
                                        <div class="d-flex flex-wrap gap-1 mb-2" id="gemini-chat-pills">
                                            <button type="button" class="gemini-pill pill-rec {{ $geminiFast === 'gemini-3.5-flash-lite' ? 'active' : '' }}" data-model="gemini-3.5-flash-lite" onclick="selectGeminiChatModel('gemini-3.5-flash-lite', this)">⭐ gemini-3.5-flash-lite</button>
                                        </div>
                                        <div class="ai-model-desc">ใช้เขียน SQL (Text-to-SQL), สรุปทั่วไป และตอบคำถามหน้าด่าน</div>
                                    </div>
                                </div>

                                <!-- Gemini Box 2: Deep -->
                                <div class="col-md-4">
                                    <div class="ai-model-box">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-dark"><i class="fas fa-brain text-warning me-1"></i> 2. Deep Model</span>
                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">วิเคราะห์เชิงลึก</span>
                                        </div>
                                        <div class="input-group mb-2">
                                            <input type="text" id="gemini_deep_model" name="gemini_deep_model" value="{{ $geminiDeep }}" class="form-control font-monospace" placeholder="gemini-2.5-pro" list="gemini_chat_models_datalist">
                                            <button class="btn btn-light dropdown-toggle px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="เลือกรุ่น"></button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="max-height: 260px; overflow-y: auto;">
                                                <li><h6 class="dropdown-header">โมเดลวิเคราะห์เชิงลึก (Deep)</h6></li>
                                                <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiDeepModel('gemini-3.5-flash-lite')"><strong>gemini-3.5-flash-lite</strong></a></li>
                                            </ul>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 mb-2" id="gemini-deep-pills">
                                            <button type="button" class="gemini-pill pill-rec {{ $geminiDeep === 'gemini-3.5-flash-lite' ? 'active' : '' }}" data-model="gemini-3.5-flash-lite" onclick="selectGeminiDeepModel('gemini-3.5-flash-lite', this)">⭐ gemini-3.5-flash-lite</button>
                                        </div>
                                        <div class="ai-model-desc">วิเคราะห์แนวโน้ม, คาดการณ์สต็อก/งบประมาณ, IPD Surveillance และ Pre-Audit</div>
                                    </div>
                                </div>

                                <!-- Gemini Box 3: Embed -->
                                <div class="col-md-4">
                                    <div class="ai-model-box">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-dark"><i class="fas fa-project-diagram text-primary me-1"></i> 3. Embed Model</span>
                                            <span class="badge bg-primary-subtle text-primary rounded-pill">Vector RAG</span>
                                        </div>
                                        <div class="input-group mb-2">
                                            <input type="text" id="gemini_embed_model" name="gemini_embed_model" value="{{ $geminiEmbed }}" class="form-control font-monospace" placeholder="gemini-embedding-001" list="gemini_embed_models_datalist">
                                            <button class="btn btn-light dropdown-toggle px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="เลือกรุ่น"></button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0" id="gemini_embed_dropdown" style="max-height: 240px; overflow-y: auto;">
                                                <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiEmbedModel('gemini-embedding-001')"><strong>gemini-embedding-001</strong></a></li>
                                            </ul>
                                        </div>
                                        <datalist id="gemini_embed_models_datalist"></datalist>
                                        <div class="d-flex flex-wrap gap-1 mb-2" id="gemini-embed-pills">
                                            <button type="button" class="gemini-pill pill-rec {{ $geminiEmbed === 'gemini-embedding-001' ? 'active' : '' }}" data-model="gemini-embedding-001" onclick="selectGeminiEmbedModel('gemini-embedding-001', this)">⭐ gemini-embedding-001</button>
                                        </div>
                                        <div class="ai-model-desc">แปลง Schema &amp; เอกสารเป็น Vector เพื่อค้นหาความหมาย (Semantic Search)</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ผู้รับแจ้งเตือนทาง LINE -->
                        <div class="mt-3">
                            <label class="form-label fw-bold small text-muted mb-1"><i class="fab fa-line text-success me-1"></i> ผู้รับแจ้งเตือนทาง LINE (username ของแอดมิน คั่นด้วยจุลภาค)</label>
                            <input type="text" name="ai_alert_usernames" value="{{ $settings['ai_alert_usernames'] ?? '' }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="เช่น 1341800003078">
                            <div class="small text-muted mt-1">แจ้งเมื่อ BMS Session (หลักหรือสำรองของ Gemini) ใกล้หมดอายุ (&lt; 1 ชม.)/หมดอายุทั้งหมด หรือโควตา Gemini ใช้ถึง 80%/เต็ม (ตรวจทุก 15 นาที) — ผู้รับต้องผูกบัญชี LINE กับ SmartData ไว้แล้ว</div>
                            @if(!empty($alertStatus))
                                <div class="small mt-1 d-flex flex-wrap gap-2">
                                    @if($alertStatus['line_matched'] > 0)
                                        <span class="text-success"><i class="fas fa-check-circle me-1"></i>LINE พร้อมส่ง {{ $alertStatus['line_matched'] }} คน</span>
                                    @elseif($alertStatus['line_configured'] > 0)
                                        <span class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>ไม่พบบัญชีที่ผูก LINE ตรงกับ username ที่ระบุ</span>
                                    @else
                                        <span class="text-muted"><i class="fas fa-info-circle me-1"></i>ยังไม่ระบุผู้รับ LINE</span>
                                    @endif
                                    @if($alertStatus['telegram_ready'])
                                        <span class="text-success"><i class="fab fa-telegram me-1"></i>Telegram พร้อมส่ง</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Test Result Inline Alert Box -->
                        <div id="active-test-result" class="mt-3" style="display: none;"></div>

                        <!-- Card Action Footer -->
                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary rounded-pill px-4 shadow-sm" onclick="testActiveConnection()">
                                <i class="fas fa-satellite-dish me-2"></i> ทดสอบเชื่อมต่อทันที
                            </button>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.ai.settings') }}" class="btn btn-light border rounded-pill px-4">ยกเลิก</a>
                                <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">
                                    <i class="fas fa-save me-2"></i> บันทึกการตั้งค่า AI
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preserved Background Parameters -->
                <input type="hidden" name="sql_default_db" value="{{ $settings['sql_default_db'] ?? 'hosxp' }}">
                <input type="hidden" name="rag_top_k" value="{{ $settings['rag_top_k'] ?? '4' }}">
                <input type="hidden" name="rag_min_score" value="{{ $settings['rag_min_score'] ?? '0.60' }}">
            </form>
        </div>

        <!-- ===================== TAB 2: LINE OA (GROUPS & 1:1 STAFF) ===================== -->
        <div class="tab-pane fade {{ $activeTab === 'line' ? 'show active' : '' }}" id="tab-line" role="tabpanel">
            <!-- Card 1: LINE OA Connection Settings -->
            <form action="{{ route('admin.ai.settings.update') }}" method="POST">
                @csrf
                <input type="hidden" name="form_section" value="line">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-1 text-dark d-flex align-items-center flex-wrap gap-2">
                                <span><i class="fab fa-line text-success me-2"></i>เชื่อมต่อ LINE OA (ดองกี้ในกลุ่ม &amp; แชตส่วนตัว)</span>
                                <span class="badge {{ $lineEnabled ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-3 py-1 fw-normal">
                                    {{ $lineEnabled ? 'เปิดใช้งานอยู่' : 'ปิดใช้งาน' }}
                                </span>
                            </h5>
                            <p class="text-muted small mb-0">LINE → Laravel Webhook (ตรวจลายเซ็น + สิทธิ์) → Go AI Engine (PDPA) → ตอบกลับทันที</p>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="testLineOaConnection()">
                                <i class="fas fa-plug me-1"></i> ทดสอบ LINE Token
                            </button>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="line_oa_enabled" id="line_oa_enabled" value="Y" {{ $lineEnabled ? 'checked' : '' }} style="width: 3rem; height: 1.5rem; cursor: pointer;">
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4 pt-3">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-bold small text-muted mb-1">Webhook URL (วางใน LINE Developers Console → Messaging API)</label>
                                <div class="input-group">
                                    <input type="text" id="line_webhook_url" class="form-control bg-light border-0 font-monospace" value="{{ $lineWebhookUrl }}" readonly>
                                    <button type="button" class="btn btn-light border-0" onclick="copyLineWebhook()"><i class="fas fa-copy me-1"></i>คัดลอก URL</button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small text-muted mb-1">Channel Secret</label>
                                <div class="input-group">
                                    <input type="password" id="line_channel_secret" name="line_channel_secret" value="{{ $settings['line_channel_secret'] ?? '' }}" class="form-control bg-light border-0 font-monospace" placeholder="จาก Basic settings">
                                    <button class="btn btn-light border-0" type="button" onclick="togglePassword('line_channel_secret', this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold small text-muted mb-1">Channel Access Token (Long-lived)</label>
                                <div class="input-group">
                                    <input type="password" id="line_channel_access_token" name="line_channel_access_token" value="{{ $settings['line_channel_access_token'] ?? '' }}" class="form-control bg-light border-0 font-monospace" placeholder="จาก Messaging API">
                                    <button class="btn btn-light border-0" type="button" onclick="togglePassword('line_channel_access_token', this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small text-muted mb-1">คำเรียกในกลุ่ม (คั่นด้วย ,)</label>
                                <input type="text" id="line_trigger_keywords" name="line_trigger_keywords" value="{{ $settings['line_trigger_keywords'] ?? 'ดองกี้,@ดองกี้,/ai,donkey' }}" class="form-control bg-light border-0" placeholder="ดองกี้,@ดองกี้,/ai">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top flex-wrap gap-2">
                            <small class="text-muted"><i class="fas fa-info-circle text-success me-1"></i> เชิญบอทเข้ากลุ่มแล้วพิมพ์ <code>ดองกี้ ...</code> กลุ่มจะขึ้นด้านล่างให้อัตโนมัติ ส่วนแชต 1:1 ให้ จนท. กด <strong>ผูก LINE</strong> ในหน้าแชตดองกี้</small>
                            <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">
                                <i class="fas fa-save me-2"></i> บันทึกการตั้งค่า LINE OA
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Card 2: Approved LINE Groups Whitelist -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-users-cog text-success me-2"></i>กลุ่ม LINE ที่ได้รับอนุญาต (Whitelist — 1 กลุ่ม = 1 โมดูล)</h6>
                        <small class="text-muted">ดองกี้จะตอบเฉพาะกลุ่มที่ Admin อนุมัติและระบุโมดูลแล้วเท่านั้น</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#add-line-group-form">
                        <i class="fas fa-plus me-1"></i> เพิ่มกลุ่มด้วยตนเอง
                    </button>
                </div>
                <div class="card-body px-4 pb-4 pt-2">
                    <div class="collapse mb-3" id="add-line-group-form">
                        <form action="{{ route('admin.ai.line_groups.store') }}" method="POST" class="p-3 bg-light rounded-3 border">
                            @csrf
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">LINE Group ID</label>
                                    <input type="text" name="group_id" class="form-control form-control-sm font-monospace" placeholder="Cxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">ชื่อกลุ่ม</label>
                                    <input type="text" name="group_name" class="form-control form-control-sm" placeholder="เช่น กลุ่มงาน ER / บริหาร">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">โมดูลดองกี้ประจำกลุ่ม</label>
                                    <select name="module_code" class="form-select form-select-sm" required>
                                        <option value="">-- เลือกโมดูล --</option>
                                        @foreach($donkeyModules as $mod)
                                            <option value="{{ $mod['code'] }}">{{ $mod['name'] }} ({{ $mod['code'] }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="hidden" name="is_active" value="1">
                                    <button type="submit" class="btn btn-sm btn-primary w-100 rounded-pill"><i class="fas fa-check me-1"></i>เพิ่มและเปิดใช้</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    @if($lineGroups->isEmpty())
                        <div class="text-center text-muted small py-3 bg-light rounded-3">
                            ยังไม่มีกลุ่ม LINE เชื่อมต่อ — เชิญบอท LINE OA เข้ากลุ่มของโรงพยาบาล หรือกด <strong>เพิ่มกลุ่มด้วยตนเอง</strong> ด้านบน
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>กลุ่ม LINE / Group ID</th>
                                        <th style="min-width: 210px;">โมดูลดองกี้ประจำกลุ่ม</th>
                                        <th class="text-center">สถานะ</th>
                                        <th class="text-center">จำนวนถาม</th>
                                        <th class="text-end">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lineGroups as $grp)
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $grp->group_name ?: '(ยังไม่ระบุชื่อกลุ่ม)' }}</div>
                                                <code class="text-muted" style="font-size: 0.72rem;">{{ $grp->group_id }}</code>
                                            </td>
                                            <td>
                                                <form id="line-grp-form-{{ $grp->id }}" action="{{ route('admin.ai.line_groups.update', $grp->id) }}" method="POST" class="d-flex gap-2 align-items-center">
                                                    @csrf
                                                    @method('PUT')
                                                    <select name="module_code" class="form-select form-select-sm">
                                                        <option value="">-- ยังไม่ผูกโมดูล --</option>
                                                        @foreach($donkeyModules as $mod)
                                                            <option value="{{ $mod['code'] }}" {{ $grp->module_code === $mod['code'] ? 'selected' : '' }}>{{ $mod['name'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            </td>
                                            <td class="text-center">
                                                <div class="form-check form-switch d-inline-block mb-0">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" form="line-grp-form-{{ $grp->id }}" {{ $grp->is_active ? 'checked' : '' }}>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark border">{{ number_format($grp->message_count) }}</span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <button type="submit" form="line-grp-form-{{ $grp->id }}" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0">
                                                    <i class="fas fa-save me-1"></i>บันทึก
                                                </button>
                                                <form action="{{ route('admin.ai.line_groups.destroy', $grp->id) }}" method="POST" class="d-inline" onsubmit="return confirm('ยืนยันลบกลุ่ม LINE นี้ออกจากรายการ?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card 3: Linked Hospital Staff LINE 1:1 Users -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-user-check text-primary me-2"></i>เจ้าหน้าที่ที่ผูกบัญชี LINE ส่วนตัว (1:1 • อิงสิทธิ์ SmartData)</h6>
                        <small class="text-muted">จนท. กดปุ่ม <strong>ผูก LINE</strong> ในหน้าแชตดองกี้เพื่อรับรหัส 6 หลัก — สิทธิ์โมดูลอิงตาม <code>sys_user_modules</code> อัตโนมัติ</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">ผูกแล้ว {{ $lineUsers->count() }} คน</span>
                </div>
                <div class="card-body px-4 pb-4 pt-2">
                    @if($lineUsers->isEmpty())
                        <div class="text-center text-muted small py-3 bg-light rounded-3">
                            ยังไม่มีเจ้าหน้าที่ผูกบัญชี LINE ส่วนตัว
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>เจ้าหน้าที่ (SmartData)</th>
                                        <th>ชื่อ LINE</th>
                                        <th>โมดูลปัจจุบัน</th>
                                        <th class="text-center">จำนวนถาม</th>
                                        <th class="text-center">สถานะ</th>
                                        <th class="text-end">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lineUsers as $lu)
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $lu->user?->name ?? '(ไม่พบบัญชี)' }}</div>
                                                <small class="text-muted">{{ $lu->user?->username ?? '-' }}</small>
                                            </td>
                                            <td>{{ $lu->line_display_name ?: '-' }}</td>
                                            <td><code class="small">{{ $lu->active_module_code ?: '-' }}</code></td>
                                            <td class="text-center"><span class="badge bg-light text-dark border">{{ number_format($lu->message_count) }}</span></td>
                                            <td class="text-center">
                                                <form action="{{ route('admin.ai.line_users.toggle', $lu->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="is_active" value="{{ $lu->is_active ? '0' : '1' }}">
                                                    <button type="submit" class="btn btn-sm {{ $lu->is_active ? 'btn-success' : 'btn-outline-secondary' }} rounded-pill px-2 py-0" style="font-size: 0.72rem;">
                                                        {{ $lu->is_active ? 'เปิดอยู่' : 'ระงับอยู่' }}
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="text-end">
                                                <form action="{{ route('admin.ai.line_users.destroy', $lu->id) }}" method="POST" class="d-inline" onsubmit="return confirm('ยืนยันยกเลิกการผูกบัญชี LINE ของเจ้าหน้าที่คนนี้?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0"><i class="fas fa-unlink me-1"></i>ยกเลิก</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gemini Models List Modal -->
<div class="modal fade" id="geminiModelsModal" tabindex="-1" aria-labelledby="geminiModelsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-gradient-primary-custom text-white border-0 py-3 px-4 rounded-top-4">
                <h5 class="modal-title fw-bold" id="geminiModelsModalLabel">
                    <i class="fab fa-google me-2"></i>รายชื่อโมเดล Google Gemini ที่สามารถใช้งานได้
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="input-group" style="max-width: 320px;">
                        <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="modelFilterInput" class="form-control bg-light border-0" placeholder="พิมพ์กรองชื่อ Model..." onkeyup="filterGeminiModelsTable()">
                    </div>
                    <span id="modalTotalModelsCount" class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">0 รุ่น</span>
                </div>

                <div class="table-responsive rounded-3 border">
                    <table class="table table-hover align-middle mb-0 small" id="geminiModelsTable">
                        <thead class="table-light">
                            <tr>
                                <th>Model ID</th>
                                <th>ชื่อทางการ (Display Name)</th>
                                <th>ประเภท</th>
                                <th class="text-end">เลือกใช้งาน</th>
                            </tr>
                        </thead>
                        <tbody id="geminiModelsTableBody">
                            <!-- Dynamically populated -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light rounded-bottom-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let cachedGeminiModels = [];

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function openGeminiListModal() {
    const modal = new bootstrap.Modal(document.getElementById('geminiModelsModal'));
    modal.show();
}

function switchProvider(provider) {
    // 1. Update dropdown
    const select = document.getElementById('active_provider_select');
    if (select && select.value !== provider) select.value = provider;

    // 2. Switch provider sections
    document.querySelectorAll('.provider-config-section').forEach(sec => sec.style.display = 'none');
    const activeSec = document.getElementById('section-' + provider);
    if (activeSec) activeSec.style.display = 'block';

    // 3. Switch Base URL displays
    document.querySelectorAll('.provider-base-url-section').forEach(u => u.style.display = 'none');
    const activeUrl = document.getElementById('base-url-' + provider);
    if (activeUrl) activeUrl.style.display = 'block';

    // 4. Update Header Badge and buttons
    const badge = document.getElementById('header_provider_badge');
    const tableBtn = document.getElementById('header_gemini_table_btn');
    if (provider === 'gb10') {
        if (badge) {
            badge.className = 'badge bg-success-subtle text-success rounded-pill ms-1 fs-6 fw-normal px-3 py-1';
            badge.textContent = 'On-Premise AI (Local Server)';
        }
        if (tableBtn) tableBtn.style.display = 'none';
    } else if (provider === 'bms') {
        if (badge) {
            badge.className = 'badge bg-warning-subtle text-warning-emphasis rounded-pill ms-1 fs-6 fw-normal px-3 py-1';
            badge.textContent = 'BMS Session (BMS Cloud AI)';
        }
        if (tableBtn) tableBtn.style.display = 'none';
    } else {
        if (badge) {
            badge.className = 'badge bg-primary-subtle text-primary rounded-pill ms-1 fs-6 fw-normal px-3 py-1';
            badge.textContent = 'Google Gemini';
        }
        if (tableBtn) tableBtn.style.display = 'inline-block';
    }

    // 5. Update helper description
    const desc = document.getElementById('provider_description');
    if (desc) {
        if (provider === 'gb10') {
            desc.innerHTML = '<span class="text-success"><i class="fas fa-server me-1"></i> On-Premise AI (OpenAI-Compatible / LiteLLM / vLLM) • 100% Offline / PDPA ในเครือข่ายโรงพยาบาล</span>';
        } else if (provider === 'bms') {
            desc.innerHTML = '<span class="text-warning-emphasis"><i class="fas fa-shield-alt me-1"></i> BMS Cloud AI Gateway • ใช้ bms-session-id จาก HOSxP</span>';
        } else {
            desc.innerHTML = '<span class="text-primary"><i class="fab fa-google me-1"></i> Google Official Cloud API (Gemini 2.0 / 2.5 / 3.7 Flash)</span>';
        }
    }
}

function testActiveConnection() {
    const provider = document.getElementById('active_provider_select')?.value || 'gemini';
    testConnection(provider);
}

function selectGeminiChatModel(modelName, btn) {
    const input = document.getElementById('gemini_model');
    if (input) input.value = modelName;

    document.querySelectorAll('#gemini-chat-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else {
        const found = document.querySelector(`#gemini-chat-pills .gemini-pill[data-model="${modelName}"]`);
        if (found) found.classList.add('active');
    }

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'เลือก Chat Model: ' + modelName,
        showConfirmButton: false,
        timer: 1800
    });
}

function selectGeminiDeepModel(modelName, btn) {
    const input = document.getElementById('gemini_deep_model');
    if (input) input.value = modelName;

    document.querySelectorAll('#gemini-deep-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else {
        const found = document.querySelector(`#gemini-deep-pills .gemini-pill[data-model="${modelName}"]`);
        if (found) found.classList.add('active');
    }
}

function selectGeminiEmbedModel(modelName, btn) {
    const input = document.getElementById('gemini_embed_model');
    if (input) input.value = modelName;

    document.querySelectorAll('#gemini-embed-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else {
        const found = document.querySelector(`#gemini-embed-pills .gemini-pill[data-model="${modelName}"]`);
        if (found) found.classList.add('active');
    }

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'เลือก Embedding Model: ' + modelName,
        showConfirmButton: false,
        timer: 1800
    });
}

function selectGb10Fast(modelName, btn) {
    const input = document.getElementById('gb10_model_fast');
    const legacy = document.getElementById('gb10_model');
    if (input) input.value = modelName;
    if (legacy) legacy.value = modelName;
    document.querySelectorAll('#gb10-fast-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function selectGb10Deep(modelName, btn) {
    const input = document.getElementById('gb10_model_deep');
    if (input) input.value = modelName;
    document.querySelectorAll('#gb10-deep-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function selectGb10Chat(modelName, btn) {
    selectGb10Fast(modelName, btn);
}

function selectGb10Embed(modelName, btn) {
    const input = document.getElementById('gb10_embed_model');
    if (input) input.value = modelName;
    document.querySelectorAll('#gb10-embed-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function copyGoValue(btn) {
    const el = btn.previousElementSibling;
    el.select();
    // navigator.clipboard ใช้ได้เฉพาะ https/localhost — เปิดผ่าน IP ในวง LAN ต้องใช้ execCommand
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(el.value);
    } else {
        document.execCommand('copy');
    }
    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกแล้ว', showConfirmButton: false, timer: 1200 });
}

function copyGoCmd() {
    const el = document.getElementById('go_install_cmd');
    if (!el) return;
    navigator.clipboard.writeText(el.value);
    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกคำสั่งติดตั้งแล้ว', showConfirmButton: false, timer: 1600 });
}

function copyLineWebhook() {
    const el = document.getElementById('line_webhook_url');
    if (!el) return;
    navigator.clipboard.writeText(el.value);
    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอก Webhook URL แล้ว', showConfirmButton: false, timer: 1600 });
}

function testLineOaConnection() {
    const token = document.getElementById('line_channel_access_token')?.value.trim() || '';
    Swal.fire({ title: 'กำลังตรวจสอบ LINE OA Token...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    fetch('{{ route('admin.ai.line_groups.test') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ line_channel_access_token: token })
    })
    .then(r => r.json())
    .then(data => {
        Swal.fire({
            icon: data.success ? 'success' : 'error',
            title: data.success ? 'เชื่อมต่อ LINE OA สำเร็จ!' : 'เชื่อมต่อไม่สำเร็จ',
            text: data.message || ''
        });
    })
    .catch(err => Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message }));
}

function renderGoStatus(st) {
    if (!st) return;
    const badge = document.getElementById('go-status-badge');
    const alertBox = document.getElementById('go-status-alert');
    if (badge) {
        badge.className = 'badge rounded-pill px-3 py-1 fw-normal ' + (st.ready ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning');
        badge.innerHTML = st.ready
            ? `<i class="fas fa-check-circle me-1"></i> พร้อมใช้งาน (v${st.running_version || ''})${st.mock_mode ? ' • Mock Mode' : ''}`
            : `<i class="fas fa-exclamation-triangle me-1"></i> ${st.status === 'outdated' ? 'เวอร์ชันเก่า' : 'ยังไม่เปิดบริการ'}`;
    }
    if (alertBox) {
        alertBox.className = 'small mt-1 ' + (st.ready ? 'text-success' : 'text-warning-emphasis');
        alertBox.textContent = st.message || '';
    }
}

function refreshGoStatus() {
    fetch('{{ route('admin.ai.settings.go_status') }}', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            if (!data.success || !data.status) return;
            renderGoStatus(data.status);
        });
}

function manageGoService(action) {
    Swal.fire({
        title: action === 'stop' ? 'กำลังหยุด Go AI Service...' : 'กำลังเปิด / รีสตาร์ต Go AI Service...',
        text: 'รันไบนารีตรงจากโฟลเดอร์ smartdata/bin/ และตรวจสอบ /health',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });
    fetch('{{ route('admin.ai.settings.go_manage') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ action: action })
    })
    .then(r => r.json())
    .then(data => {
        if (data.status) renderGoStatus(data.status);
        const logHtml = data.log_tail
            ? `<pre class="text-start bg-dark text-light p-2 rounded-3 mt-2 small" style="max-height:180px;overflow:auto;font-size:0.75rem;">${data.log_tail.replace(/</g, '&lt;')}</pre>`
            : '';
        Swal.fire({
            icon: data.success ? 'success' : 'warning',
            title: data.success ? 'ดำเนินการสำเร็จ!' : 'ไม่สามารถเปิดบริการอัตโนมัติได้',
            html: `<div class="small">${data.message || ''}</div>${logHtml}`
        });
    })
    .catch(err => {
        Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
    });
}

function viewGoLogs() {
    fetch('{{ route('admin.ai.settings.go_manage') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ action: 'logs' })
    })
    .then(r => r.json())
    .then(data => {
        const text = (data.log || '(ยังไม่มี Log)').replace(/</g, '&lt;');
        Swal.fire({
            title: 'Go AI Service Log (smartdata-ai.log)',
            width: '720px',
            html: `<pre class="text-start bg-dark text-light p-3 rounded-3 small mb-0" style="max-height:360px;overflow:auto;font-size:0.78rem;white-space:pre-wrap;">${text}</pre>`,
            confirmButtonText: 'ปิด'
        });
    });
}

function fetchGb10Models() {
    const baseUrl = document.getElementById('gb10_base_url')?.value.trim();
    if (!baseUrl) {
        Swal.fire({
            icon: 'warning',
            title: 'ยังไม่ได้ระบุ On-Premise AI Endpoint URL',
            text: 'กรุณากรอก IP / Port ของเครื่อง On-Premise AI ก่อนดึงรายชื่อโมเดล'
        });
        return;
    }

    Swal.fire({
        title: 'กำลังค้นหาโมเดลบนเครื่อง On-Premise AI...',
        text: 'กำลังเชื่อมต่อ ' + baseUrl,
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('{{ route('admin.ai.settings.gb10_models') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            gb10_base_url: baseUrl,
            gb10_api_mode: document.getElementById('gb10_api_mode')?.value || 'auto',
            gb10_api_key: document.getElementById('gb10_api_key')?.value || ''
        })
    })
    .then(res => res.json())
    .then(data => {
        Swal.close();
        if (!data.success) {
            Swal.fire({ icon: 'error', title: 'ดึงรายชื่อโมเดลไม่สำเร็จ', text: data.message || 'ตรวจสอบ URL หรือสถานะเครื่อง GB10 F1' });
            return;
        }

        const chatDl = document.getElementById('gb10_chat_models_datalist');
        const embedDl = document.getElementById('gb10_embed_models_datalist');
        const fastPills = document.getElementById('gb10-fast-pills');
        const deepPills = document.getElementById('gb10-deep-pills');
        const embedPills = document.getElementById('gb10-embed-pills');

        if (chatDl) chatDl.innerHTML = '';
        if (embedDl) embedDl.innerHTML = '';

        if (data.chat_models && data.chat_models.length > 0) {
            if (fastPills) fastPills.innerHTML = '';
            if (deepPills) deepPills.innerHTML = '';
            const curFast = document.getElementById('gb10_model_fast')?.value.trim();
            const curDeep = document.getElementById('gb10_model_deep')?.value.trim();
            data.chat_models.forEach((m, idx) => {
                if (chatDl) {
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    chatDl.appendChild(opt);
                }
                if (fastPills && idx < 6) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `gemini-pill pill-rec ${m.id === curFast ? 'active' : ''}`;
                    btn.textContent = m.name || m.id;
                    btn.onclick = function() { selectGb10Fast(m.id, this); };
                    fastPills.appendChild(btn);
                }
                if (deepPills && idx < 6) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `gemini-pill pill-fast ${m.id === curDeep ? 'active' : ''}`;
                    btn.textContent = m.name || m.id;
                    btn.onclick = function() { selectGb10Deep(m.id, this); };
                    deepPills.appendChild(btn);
                }
            });
            if (!curFast && document.getElementById('gb10_model_fast')) document.getElementById('gb10_model_fast').value = data.chat_models[0].id;
        }

        if (data.embed_models && data.embed_models.length > 0) {
            if (embedPills) embedPills.innerHTML = '';
            const curEmbed = document.getElementById('gb10_embed_model')?.value.trim();
            data.embed_models.forEach((m, idx) => {
                if (embedDl) {
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    embedDl.appendChild(opt);
                }
                if (embedPills && idx < 6) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `gemini-pill pill-rec ${m.id === curEmbed ? 'active' : ''}`;
                    btn.textContent = m.name || m.id;
                    btn.onclick = function() { selectGb10Embed(m.id, this); };
                    embedPills.appendChild(btn);
                }
            });
        }

        Swal.fire({
            icon: 'success',
            title: 'ดึงรายชื่อโมเดลสำเร็จ!',
            html: `<p class="mb-1">พบทั้งหมด <strong>${data.total}</strong> โมเดลบนเครื่อง GB10 F1 (${data.protocol})</p><small class="text-muted">Chat: ${(data.chat_models || []).length} • Embedding: ${(data.embed_models || []).length}</small>`
        });
    })
    .catch(err => {
        Swal.close();
        Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
    });
}

function fetchGeminiModels() {
    const key = document.getElementById('gemini_api_key').value.trim();
    if (!key) {
        Swal.fire({
            icon: 'warning',
            title: 'ยังไม่ได้ระบุ API Key',
            text: 'กรุณากรอก Gemini API Key ก่อนดึงรายชื่อโมเดล'
        });
        return;
    }

    Swal.fire({
        title: 'กำลังเชื่อมต่อ Google Gemini...',
        text: 'กำลังค้นหาและตรวจสอบ Model จาก Google Cloud API',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('{{ route('admin.ai.settings.gemini_models') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ gemini_api_key: key })
    })
    .then(res => res.json())
    .then(data => {
        Swal.close();
        if (data.success) {
            cachedGeminiModels = data;
            const chatCount = data.chat_models ? data.chat_models.length : 0;
            const embedCount = data.embed_models ? data.embed_models.length : 0;

            // 1. Auto-detect recommended models
            let recChat = '';
            const chatIds = (data.chat_models || []).map(m => m.id);
            // แนะนำรุ่น Flash Lite ล่าสุดก่อน (โควตาฟรีสูงสุด ~500 ครั้ง/วัน) — รุ่น Flash/Pro ฟรีได้แค่ ~20 ครั้ง/วัน
            const liteIds = chatIds
                .filter(id => /^gemini-[\d.]+-flash-lite$/.test(id))
                .sort((a, b) => parseFloat(b.match(/[\d.]+/)[0]) - parseFloat(a.match(/[\d.]+/)[0]));
            if (liteIds.length) {
                recChat = liteIds[0];
            }
            const preferredChat = [
                'gemini-2.5-flash-lite',
                'gemini-2.5-flash',
                'gemini-2.0-flash',
                'gemini-1.5-flash',
                'gemini-1.5-pro'
            ];
            for (const pref of (recChat ? [] : preferredChat)) {
                if (chatIds.includes(pref)) {
                    recChat = pref;
                    break;
                }
            }
            if (!recChat && chatIds.length > 0) {
                recChat = chatIds[0];
            }

            let recEmbed = '';
            const embedIds = (data.embed_models || []).map(m => m.id);
            const preferredEmbed = [
                'gemini-embedding-001',
                'text-embedding-004',
                'embedding-001'
            ];
            for (const pref of preferredEmbed) {
                if (embedIds.includes(pref)) {
                    recEmbed = pref;
                    break;
                }
            }
            if (!recEmbed && embedIds.length > 0) {
                recEmbed = embedIds[0];
            }

            // 2. Auto-populate input fields
            // เติมเฉพาะช่องที่ยังว่าง — ไม่เขียนทับค่าที่ผู้ดูแลตั้งไว้แล้ว
            const gmEl = document.getElementById('gemini_model');
            const geEl = document.getElementById('gemini_embed_model');
            if (recChat && gmEl && !gmEl.value.trim()) {
                gmEl.value = recChat;
            }
            if (recEmbed && geEl && !geEl.value.trim()) {
                geEl.value = recEmbed;
            }

            // 3. Update status badge under Gemini API Key (Image 2)
            const statusBadge = document.getElementById('gemini-status-badge');
            const statusCount = document.getElementById('gemini-status-count');
            if (statusBadge && statusCount) {
                statusBadge.style.display = 'inline-flex';
                statusCount.innerText = `พบ ${chatCount} โมเดลพร้อมใช้`;
            }

            // 4. Render pills and populate modal/datalists
            renderGeminiPills(data, recChat, recEmbed);
            populateGeminiModelsUI(data);

            // 5. SweetAlert Popup matching reference screenshot (Image 1)
            Swal.fire({
                icon: 'success',
                title: '<h3 class="fw-bold text-dark mt-2 mb-2">ค้นหาโมเดลสำเร็จ!</h3>',
                html: `
                    <div class="text-center px-1">
                        <p class="text-success fw-bold fs-6 mb-2">✨ ค้นพบ ${chatCount} โมเดลตอบคำถาม และ ${embedCount} โมเดลเวกเตอร์ จาก Gemini API</p>
                        <p class="text-muted small mb-3">ระบบได้เพิ่มปุ่มลัดรายชื่อโมเดลทั้งหมดที่ Key นี้เข้าถึงได้ลงในแบบฟอร์มแล้ว</p>
                        <div class="p-3 bg-light rounded-3 text-start mb-3 border small">
                            <div class="mb-2">
                                <strong>โมเดลตอบคำถามแนะนำ:</strong> <code class="text-danger fw-bold fs-6">${recChat}</code>
                            </div>
                            <div>
                                <strong>โมเดลเวกเตอร์แนะนำ:</strong> <code class="text-danger fw-bold fs-6">${recEmbed}</code>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">*สามารถคลิกเลือกชื่อโมเดลที่ต้องการได้จากปุ่มด้านล่างช่องกรอก</p>
                    </div>
                `,
                confirmButtonText: 'OK',
                confirmButtonColor: '#6366f1',
                customClass: {
                    confirmButton: 'btn btn-primary px-4 py-2 rounded-3 fw-bold'
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ไม่สามารถดึง Model ได้',
                text: data.message || 'โปรดตรวจสอบ API Key ของคุณ'
            });
        }
    })
    .catch(err => {
        Swal.close();
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: err.message
        });
    });
}

function renderGeminiPills(data, activeChat, activeEmbed) {
    const chatContainer = document.getElementById('gemini-chat-pills');
    const embedContainer = document.getElementById('gemini-embed-pills');

    if (chatContainer && data.chat_models) {
        chatContainer.innerHTML = '';
        const chatIds = data.chat_models.map(m => m.id);

        // แสดงปุ่มเดียว = รุ่นแนะนำ (Flash Lite ล่าสุด) ใช้ร่วมกันทั้ง Fast และ Deep — ไม่ให้ต้องเลือกเยอะ
        const priorityChat = activeChat ? [{ id: activeChat, label: '⭐ ' + activeChat, type: 'rec' }] : [];

        let rendered = 0;
        priorityChat.forEach(p => {
            [[chatContainer, selectGeminiChatModel], [document.getElementById('gemini-deep-pills'), selectGeminiDeepModel]].forEach(([box, fn]) => {
                if (!box) return;
                if (box !== chatContainer) box.innerHTML = '';
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-model', p.id);
                btn.className = 'gemini-pill pill-rec';
                btn.innerHTML = p.label;
                btn.onclick = function() { fn(p.id, this); };
                box.appendChild(btn);
            });
            rendered++;
        });

        if (rendered === 0) {
            data.chat_models.slice(0, 6).forEach((m, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-model', m.id);
                btn.className = `gemini-pill pill-rec ${m.id === activeChat ? 'active' : ''}`;
                btn.innerHTML = (idx === 0 ? '⭐ ' : '') + m.id + (idx === 0 ? ' (แนะนำ)' : '');
                btn.onclick = function() { selectGeminiChatModel(m.id, this); };
                chatContainer.appendChild(btn);
            });
        }
    }

    if (embedContainer && data.embed_models) {
        embedContainer.innerHTML = '';
        const embedIds = data.embed_models.map(m => m.id);

        const priorityEmbed = [
            { id: 'gemini-embedding-001', label: '⭐ gemini-embedding-001', type: 'rec' }
        ];

        let renderedEmbed = 0;
        priorityEmbed.forEach(p => {
            if (embedIds.includes(p.id) || p.id === activeEmbed) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-model', p.id);
                btn.className = `gemini-pill pill-${p.type} ${p.id === activeEmbed ? 'active' : ''}`;
                btn.innerHTML = p.label;
                btn.onclick = function() { selectGeminiEmbedModel(p.id, this); };
                embedContainer.appendChild(btn);
                renderedEmbed++;
            }
        });

        if (renderedEmbed === 0) {
            data.embed_models.slice(0, 3).forEach((m, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-model', m.id);
                btn.className = `gemini-pill pill-rec ${m.id === activeEmbed ? 'active' : ''}`;
                btn.innerHTML = '⭐ ' + m.id;
                btn.onclick = function() { selectGeminiEmbedModel(m.id, this); };
                embedContainer.appendChild(btn);
            });
        }
    }
}

function populateGeminiModelsUI(data) {
    const tbody = document.getElementById('geminiModelsTableBody');
    if (tbody) tbody.innerHTML = '';

    const chatDatalist = document.getElementById('gemini_chat_models_datalist');
    const embedDatalist = document.getElementById('gemini_embed_models_datalist');
    const chatDropdown = document.getElementById('gemini_chat_dropdown');
    const embedDropdown = document.getElementById('gemini_embed_dropdown');

    if (chatDatalist) chatDatalist.innerHTML = '';
    if (embedDatalist) embedDatalist.innerHTML = '';
    if (chatDropdown) chatDropdown.innerHTML = '<li><h6 class="dropdown-header">โมเดลที่พบบน API ของคุณ</h6></li>';
    if (embedDropdown) embedDropdown.innerHTML = '<li><h6 class="dropdown-header">โมเดล Embedding ที่พบ</h6></li>';

    let total = 0;

    // 1. Chat Models
    if (data.chat_models && data.chat_models.length > 0) {
        data.chat_models.forEach(m => {
            total++;
            if (tbody) {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><code class="fw-bold text-primary">${m.id}</code></td>
                    <td>
                        <div class="fw-bold text-dark">${m.name || m.id}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">${m.description || ''}</div>
                    </td>
                    <td><span class="badge bg-primary-subtle text-primary rounded-pill">Chat / Generation</span></td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1" onclick="selectGeminiChatModel('${m.id}')" data-bs-dismiss="modal">
                            เลือกใช้
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            }

            if (chatDatalist) {
                const opt = document.createElement('option');
                opt.value = m.id;
                opt.innerText = m.name || m.id;
                chatDatalist.appendChild(opt);
            }

            if (chatDropdown) {
                const li = document.createElement('li');
                li.innerHTML = `<a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('${m.id}')"><strong>${m.id}</strong> <small class="text-muted">(${m.name || ''})</small></a>`;
                chatDropdown.appendChild(li);
            }
        });
    }

    // 2. Embed Models
    if (data.embed_models && data.embed_models.length > 0) {
        data.embed_models.forEach(m => {
            total++;
            if (tbody) {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><code class="fw-bold text-info">${m.id}</code></td>
                    <td>
                        <div class="fw-bold text-dark">${m.name || m.id}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">${m.description || ''}</div>
                    </td>
                    <td><span class="badge bg-info-subtle text-info rounded-pill">Vector Embedding</span></td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-info text-white rounded-pill px-3 py-1" onclick="selectGeminiEmbedModel('${m.id}')" data-bs-dismiss="modal">
                            เลือกใช้
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            }

            if (embedDatalist) {
                const opt = document.createElement('option');
                opt.value = m.id;
                embedDatalist.appendChild(opt);
            }

            if (embedDropdown) {
                const li = document.createElement('li');
                li.innerHTML = `<a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiEmbedModel('${m.id}')"><strong>${m.id}</strong></a>`;
                embedDropdown.appendChild(li);
            }
        });
    }

    const countLabel = document.getElementById('modalTotalModelsCount');
    if (countLabel) countLabel.innerText = `${total} รุ่นที่รองรับ`;
}

function filterGeminiModelsTable() {
    const filter = document.getElementById('modelFilterInput').value.toLowerCase();
    const rows = document.querySelectorAll('#geminiModelsTableBody tr');
    rows.forEach(r => {
        const text = r.innerText.toLowerCase();
        r.style.display = text.includes(filter) ? '' : 'none';
    });
}


function testConnection(provider) {
    const resultBox = document.getElementById('active-test-result') || document.getElementById(provider + '-test-result');
    if (resultBox) {
        resultBox.style.display = 'block';
        resultBox.innerHTML = '<div class="alert alert-secondary py-2 px-3 small mb-0"><i class="fas fa-spinner fa-spin me-2"></i> กำลังทดสอบเชื่อมต่อกับ ' + provider + '...</div>';
    }

    Swal.fire({
        title: 'กำลังทดสอบเชื่อมต่อ...',
        html: '<div class="py-2"><i class="fas fa-satellite-dish fa-spin fs-2 text-primary mb-3"></i><p class="text-muted small mb-0">กำลังส่งคำขอทดสอบการเชื่อมต่อและตรวจวัด Latency กับ ' + provider + '...</p></div>',
        allowOutsideClick: false,
        showConfirmButton: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    const payload = {
        _token: '{{ csrf_token() }}',
        provider: provider,
        gb10_base_url: document.getElementById('gb10_base_url') ? document.getElementById('gb10_base_url').value : '',
        gb10_api_mode: document.getElementById('gb10_api_mode') ? document.getElementById('gb10_api_mode').value : 'auto',
        gb10_api_key: document.getElementById('gb10_api_key') ? document.getElementById('gb10_api_key').value : '',
        gb10_model: document.getElementById('gb10_model_fast') ? document.getElementById('gb10_model_fast').value : '',
        gb10_model_fast: document.getElementById('gb10_model_fast') ? document.getElementById('gb10_model_fast').value : '',
        gb10_model_deep: document.getElementById('gb10_model_deep') ? document.getElementById('gb10_model_deep').value : '',
        gb10_embed_model: document.getElementById('gb10_embed_model') ? document.getElementById('gb10_embed_model').value : '',
        gemini_api_key: document.getElementById('gemini_api_key') ? document.getElementById('gemini_api_key').value : '',
        gemini_model: document.getElementById('gemini_model') ? document.getElementById('gemini_model').value : '',
        gemini_deep_model: document.getElementById('gemini_deep_model') ? document.getElementById('gemini_deep_model').value : '',
        gemini_embed_model: document.getElementById('gemini_embed_model') ? document.getElementById('gemini_embed_model').value : '',
    };

    fetch('{{ route('admin.ai.settings.test') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (resultBox) {
                resultBox.innerHTML = '<div class="alert alert-success py-2 px-3 small mb-0"><i class="fas fa-check-circle me-1"></i> ' + data.message + ' <span class="badge bg-success ms-1">' + (data.latency_ms || 0) + ' ms</span></div>';
            }

            let modelName = data.model;
            if (!modelName) {
                if (provider === 'gb10') modelName = document.getElementById('gb10_model')?.value || 'qwen2.5:32b';
                else modelName = document.getElementById('gemini_model')?.value || 'gemini-2.0-flash';
            }

            let replyText = (data.response || 'การเชื่อมต่อระบบ AI สำเร็จ').toString().trim();
            replyText = replyText.replace(/^["'\s]+|["'\s]+$/g, '');

            Swal.fire({
                icon: 'success',
                title: '<h3 class="fw-bold text-dark mt-2 mb-2">เชื่อมต่อ AI สำเร็จ!</h3>',
                html: `
                    <div class="text-center px-1">
                        <div class="mb-2">
                            <span class="text-success fw-bold fs-5">
                                <i class="fas fa-check-circle me-1"></i> ผู้ให้บริการ: ${provider}
                            </span>
                        </div>
                        <div class="text-muted small mb-3">
                            โมเดลที่ตอบ: <code class="text-danger fw-bold" style="font-size: 0.95rem;">${modelName}</code>
                        </div>
                        <div class="p-3 bg-light rounded-3 text-start mb-3 border small" style="background-color: #f8fafc;">
                            <div class="fw-bold text-dark mb-1">การตอบกลับ:</div>
                            <div class="text-dark">"${replyText}"</div>
                        </div>
                    </div>
                `,
                confirmButtonText: 'OK',
                confirmButtonColor: '#6366f1',
                customClass: {
                    confirmButton: 'btn btn-primary px-4 py-2 rounded-3 fw-bold'
                }
            });
        } else {
            if (resultBox) {
                resultBox.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0"><i class="fas fa-times-circle me-1"></i> ' + data.message + '</div>';
            }
            Swal.fire({
                icon: 'error',
                title: '<h4 class="fw-bold text-dark mt-2">เชื่อมต่อ AI ไม่สำเร็จ</h4>',
                html: `
                    <div class="text-start p-3 bg-light rounded-3 border small text-danger">
                        ${data.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อ กรุณาตรวจสอบการตั้งค่า'}
                    </div>
                `,
                confirmButtonText: 'ปิด',
                confirmButtonColor: '#dc3545'
            });
        }
    })
    .catch(err => {
        if (resultBox) {
            resultBox.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0"><i class="fas fa-times-circle me-1"></i> ไม่สามารถส่งคำขอได้: ' + err.message + '</div>';
        }
        Swal.fire({
            icon: 'error',
            title: '<h4 class="fw-bold text-dark mt-2">เกิดข้อผิดพลาด</h4>',
            text: 'ไม่สามารถส่งคำขอได้: ' + err.message,
            confirmButtonText: 'ปิด',
            confirmButtonColor: '#dc3545'
        });
    });
}

// Initial synchronization on page load
document.addEventListener('DOMContentLoaded', function() {
    // 1. Initial provider display switch
    const curProvider = document.getElementById('active_provider_select')?.value || 'gemini';
    switchProvider(curProvider);

    // 2. Sync Gemini Chat Pill
    const curChat = document.getElementById('gemini_model')?.value.trim();
    if (curChat) {
        const p = document.querySelector(`#gemini-chat-pills .gemini-pill[data-model="${curChat}"]`);
        if (p) p.classList.add('active');
    }

    // 3. Sync Gemini Embed Pill
    const curEmbed = document.getElementById('gemini_embed_model')?.value.trim();
    if (curEmbed) {
        const p = document.querySelector(`#gemini-embed-pills .gemini-pill[data-model="${curEmbed}"]`);
        if (p) p.classList.add('active');
    }

    // 4. Input live listeners for pill highlights
    document.getElementById('gemini_model')?.addEventListener('input', function() {
        const val = this.value.trim();
        document.querySelectorAll('#gemini-chat-pills .gemini-pill').forEach(el => {
            if (el.getAttribute('data-model') === val) el.classList.add('active');
            else el.classList.remove('active');
        });
    });

    document.getElementById('gemini_embed_model')?.addEventListener('input', function() {
        const val = this.value.trim();
        document.querySelectorAll('#gemini-embed-pills .gemini-pill').forEach(el => {
            if (el.getAttribute('data-model') === val) el.classList.add('active');
            else el.classList.remove('active');
        });
    });
});
</script>
@endpush
@endsection
