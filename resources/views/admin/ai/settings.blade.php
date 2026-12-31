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
.model-pill {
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
.model-pill:hover {
    border-color: #0d6efd;
    background-color: #f8f9fa;
    transform: translateY(-1px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.06);
}
.model-pill.pill-rec {
    background-color: #f0fdf4;
    border-color: #86efac;
    color: #166534;
}
.model-pill.pill-rec:hover {
    background-color: #dcfce7;
    border-color: #22c55e;
}
.model-pill.pill-fast {
    background-color: #fffbeb;
    border-color: #fde68a;
    color: #92400e;
}
.model-pill.pill-fast:hover {
    background-color: #fef3c7;
    border-color: #f59e0b;
}
.model-pill.active {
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
    $activeProvider = in_array($rawActiveProvider, ['gb10', 'bms'], true)
        ? $rawActiveProvider
        : 'gb10';
    $gb10BaseUrl = !empty($settings['gb10_base_url']) ? $settings['gb10_base_url'] : config('ai.api_url', 'http://192.168.1.100:4000/v1');
    $gb10ApiKey = $settings['gb10_api_key'] ?? '';
    $gb10ModelFast = !empty($settings['gb10_model_fast']) ? $settings['gb10_model_fast'] : (!empty($settings['gb10_model']) ? $settings['gb10_model'] : config('ai.models.fast', 'hospital-fast'));
    $gb10ModelDeep = !empty($settings['gb10_model_deep']) ? $settings['gb10_model_deep'] : config('ai.models.deep', 'hospital-deep');
    $gb10EmbedModel = !empty($settings['gb10_embed_model']) ? $settings['gb10_embed_model'] : config('ai.models.embed', 'hospital-embed');
    $gb10EmbedDim = !empty($settings['gb10_embed_dim']) ? $settings['gb10_embed_dim'] : '4096';
    $webSearchEnabled = ($settings['web_search_enabled'] ?? 'N') === 'Y';
    $webSearchProvider = $settings['web_search_provider'] ?? 'tavily';
    $webSearchBaseUrl = $settings['web_search_base_url'] ?? '';
    $webSearchApiKey = $settings['web_search_api_key'] ?? '';
    $webSearchAllowDomains = $settings['web_search_allow_domains'] ?? 'go.th, moph.go.th, nhso.go.th, who.int';
    $goAiUrl = !empty($settings['go_ai_url']) ? $settings['go_ai_url'] : config('ai.go_url', 'http://127.0.0.1:8090');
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
                                        <div class="col-12 mt-3 pt-2 border-top">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                                <div class="form-check form-switch small mb-0">
                                                    <input class="form-check-input" type="checkbox" name="web_search_enabled" id="web_search_enabled" value="Y" {{ $webSearchEnabled ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-bold" for="web_search_enabled"><i class="fas fa-globe text-primary me-1"></i>เปิด Web Search (มี Privacy Gate)</label>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0" id="btn-test-web-search" onclick="testWebSearch()">
                                                    <i class="fas fa-vial me-1"></i> ทดสอบ Web Search
                                                </button>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-5">
                                                    <label class="form-label small fw-bold text-muted mb-1" for="web_search_provider">ผู้ให้บริการค้นหา</label>
                                                    <select id="web_search_provider" name="web_search_provider" class="form-select form-select-sm bg-light" onchange="updateWebSearchFields()">
                                                        <option value="tavily" {{ $webSearchProvider === 'tavily' ? 'selected' : '' }}>Tavily API (แนะนำ)</option>
                                                        <option value="brave" {{ $webSearchProvider === 'brave' ? 'selected' : '' }}>Brave Search</option>
                                                        <option value="searxng" {{ $webSearchProvider === 'searxng' ? 'selected' : '' }}>SearXNG (JSON)</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-7" id="web_search_url_group">
                                                    <label class="form-label small fw-bold text-muted mb-1" for="web_search_base_url">SearXNG URL</label>
                                                    <input type="text" id="web_search_base_url" name="web_search_base_url" value="{{ $webSearchBaseUrl }}" class="form-control form-control-sm bg-light font-monospace" placeholder="เช่น http://192.168.1.10:8080">
                                                </div>
                                                <div class="col-md-7" id="web_search_key_group">
                                                    <label class="form-label small fw-bold text-muted mb-1" for="web_search_api_key">API Key</label>
                                                    <div class="input-group input-group-sm">
                                                        <input type="password" id="web_search_api_key" name="web_search_api_key" value="{{ $webSearchApiKey }}" class="form-control bg-light font-monospace" placeholder="วางคีย์ tvly-... หรือ Brave key">
                                                        <button class="btn btn-light border" type="button" onclick="togglePassword('web_search_api_key', this)"><i class="fas fa-eye"></i></button>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small fw-bold text-muted mb-1" for="web_search_allow_domains">โดเมนที่อนุญาต (เว้นว่าง = ค้นได้ทุกเว็บสาธารณะ)</label>
                                                    <input type="text" id="web_search_allow_domains" name="web_search_allow_domains" value="{{ $webSearchAllowDomains }}" class="form-control form-control-sm bg-light font-monospace" placeholder="เช่น go.th, moph.go.th, nhso.go.th, who.int">
                                                </div>
                                            </div>
                                            <div id="web-search-test-result" class="mt-2" style="display: none;"></div>
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">บล็อกอัตโนมัติหากมี HN/AN/VN/CID/เบอร์โทร/อีเมล หรือมีรูปภาพแนบ (PDPA) · ต้องกด “บันทึกการตั้งค่า” หลังแก้ไข</div>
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
                                <span id="header_provider_badge" class="badge {{ $activeProvider === 'gb10' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill fs-6 fw-normal px-3 py-1">
                                    {{ $activeProvider === 'gb10' ? 'On-Premise AI (Local Server)' : 'BMS Session (BMS Cloud AI)' }}
                                </span>
                            </h5>
                            <p class="text-muted small mb-0">กำหนด Endpoint และ 3 โมเดลมาตรฐาน (Fast / Deep / Embed) สำหรับดองกี้ประจำทุกโมดูล</p>
                        </div>
                    </div>

                    <div class="card-body p-4 pt-3">
                        <!-- Row 1: Provider & Endpoint URL -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted mb-1">ผู้ให้บริการ AI (AI Provider)</label>
                                <select id="active_provider_select" name="active_provider" class="form-select bg-light border-0 shadow-sm fw-semibold text-primary py-2" onchange="switchProvider(this.value)">
                                    <option value="gb10" {{ $activeProvider === 'gb10' ? 'selected' : '' }}>1. On-Premise AI Server (Local LLM / Offline 100%)</option>
                                    <option value="bms" {{ $activeProvider === 'bms' ? 'selected' : '' }}>2. BMS Session (BMS Cloud AI ผ่าน HOSxP — สำรองฉุกเฉิน)</option>
                                </select>
                                <div class="small text-muted mt-1" id="provider_description">
                                    @if($activeProvider === 'gb10')
                                        <span class="text-success"><i class="fas fa-server me-1"></i> On-Premise AI (OpenAI-Compatible / LiteLLM / vLLM) • 100% Offline ในเครือข่าย รพ.</span>
                                    @else
                                        <span class="text-warning-emphasis"><i class="fas fa-shield-alt me-1"></i> BMS Cloud AI Gateway • ใช้ bms-session-id จาก HOSxP</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div id="base-url-gb10" class="provider-base-url-section" style="{{ $activeProvider === 'gb10' ? '' : 'display: none;' }}">
                                    <label class="form-label fw-bold small text-muted mb-1">On-Premise AI Endpoint URL (LiteLLM / vLLM OpenAI-Compatible)</label>
                                    <input type="text" id="gb10_base_url" name="gb10_base_url" value="{{ $gb10BaseUrl }}" class="form-control bg-light border-0 shadow-sm font-monospace py-2" placeholder="http://192.168.1.100:4000/v1">
                                    <div class="small text-muted mt-1"><i class="fas fa-network-wired me-1"></i> รองรับ LiteLLM Proxy (<code>:4000/v1</code>) หรือ vLLM (<code>:8000/v1</code>)</div>
                                </div>
                                <div id="base-url-bms" class="provider-base-url-section" style="{{ $activeProvider === 'bms' ? '' : 'display: none;' }}">
                                    <label class="form-label fw-bold small text-muted mb-1">AI API Base URL (BMS Cloud AI Gateway)</label>
                                    <input type="text" class="form-control bg-light border-0 shadow-sm font-monospace py-2" value="{{ \App\Services\Bms\BmsSessionService::AI_GATEWAY_URL }}" readonly>
                                    <div class="small text-warning-emphasis mt-1"><i class="fas fa-shield-alt me-1"></i> เชื่อมต่อผ่าน <code>bms-session-id</code> ที่รับจากโปรแกรม HOSxP (ไม่ต้องกรอก Key)</div>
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
                                            <button type="button" class="model-pill pill-rec {{ $gb10ModelFast === 'hospital-fast' ? 'active' : '' }}" data-model="hospital-fast" onclick="selectGb10Fast('hospital-fast', this)">⭐ hospital-fast</button>
                                            <button type="button" class="model-pill pill-fast {{ $gb10ModelFast === 'Qwen3.5-35B-A3B' ? 'active' : '' }}" data-model="Qwen3.5-35B-A3B" onclick="selectGb10Fast('Qwen3.5-35B-A3B', this)">Qwen3.5-35B-A3B</button>
                                            <button type="button" class="model-pill {{ $gb10ModelFast === 'qwen2.5-32b' ? 'active' : '' }}" data-model="qwen2.5-32b" onclick="selectGb10Fast('qwen2.5-32b', this)">qwen2.5-32b</button>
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
                                            <button type="button" class="model-pill pill-rec {{ $gb10ModelDeep === 'hospital-deep' ? 'active' : '' }}" data-model="hospital-deep" onclick="selectGb10Deep('hospital-deep', this)">⭐ hospital-deep</button>
                                            <button type="button" class="model-pill pill-fast {{ $gb10ModelDeep === 'Qwen3.5-122B-A10B' ? 'active' : '' }}" data-model="Qwen3.5-122B-A10B" onclick="selectGb10Deep('Qwen3.5-122B-A10B', this)">Qwen3.5-122B-A10B</button>
                                            <button type="button" class="model-pill {{ $gb10ModelDeep === 'qwen2.5-72b' ? 'active' : '' }}" data-model="qwen2.5-72b" onclick="selectGb10Deep('qwen2.5-72b', this)">qwen2.5-72b</button>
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
                                            <button type="button" class="model-pill pill-rec {{ $gb10EmbedModel === 'hospital-embed' ? 'active' : '' }}" data-model="hospital-embed" onclick="selectGb10Embed('hospital-embed', this)">⭐ hospital-embed</button>
                                            <button type="button" class="model-pill pill-fast {{ $gb10EmbedModel === 'bge-m3' ? 'active' : '' }}" data-model="bge-m3" onclick="selectGb10Embed('bge-m3', this)">bge-m3</button>
                                            <button type="button" class="model-pill {{ $gb10EmbedModel === 'Qwen3-Embedding-8B' ? 'active' : '' }}" data-model="Qwen3-Embedding-8B" onclick="selectGb10Embed('Qwen3-Embedding-8B', this)">Qwen3-Embed-8B</button>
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
                                <i class="fas fa-info-circle me-1"></i> โหมดสำรองฉุกเฉิน: ดองกี้ตอบเรื่องสถิติ/ตัวเลขของโมดูลได้ตามปกติ แต่<strong>ค้นเอกสารคลังความรู้ (RAG) ไม่ได้</strong> เพราะ BMS ไม่มีโมเดล Embed
                                — และข้อมูลที่ถามจะส่งออกนอก รพ. ไปยัง BMS (ระบบบล็อกการถามข้อมูลผู้ป่วยรายบุคคลให้อัตโนมัติ)
                            </div>
                        </div>

                        <!-- ผู้รับแจ้งเตือนทาง LINE -->
                        <div class="mt-3">
                            <label class="form-label fw-bold small text-muted mb-1"><i class="fab fa-line text-success me-1"></i> ผู้รับแจ้งเตือนทาง LINE (username ของแอดมิน คั่นด้วยจุลภาค)</label>
                            <input type="text" name="ai_alert_usernames" value="{{ $settings['ai_alert_usernames'] ?? '' }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="เช่น 1341800003078">
                            <div class="small text-muted mt-1">แจ้งเมื่อเลือกใช้ BMS Session เป็นหลักแล้ว Session ใกล้หมดอายุ (&lt; 1 ชม.) หรือหมดอายุทั้งหมด (ตรวจทุก 15 นาที) — ผู้รับต้องผูกบัญชี LINE กับ SmartData ไว้แล้ว</div>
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

@push('scripts')
<script>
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

    // 4. Update Header Badge
    const badge = document.getElementById('header_provider_badge');
    if (provider === 'bms') {
        if (badge) {
            badge.className = 'badge bg-warning-subtle text-warning-emphasis rounded-pill ms-1 fs-6 fw-normal px-3 py-1';
            badge.textContent = 'BMS Session (BMS Cloud AI)';
        }
    } else {
        if (badge) {
            badge.className = 'badge bg-success-subtle text-success rounded-pill ms-1 fs-6 fw-normal px-3 py-1';
            badge.textContent = 'On-Premise AI (Local Server)';
        }
    }

    // 5. Update helper description
    const desc = document.getElementById('provider_description');
    if (desc) {
        if (provider === 'bms') {
            desc.innerHTML = '<span class="text-warning-emphasis"><i class="fas fa-shield-alt me-1"></i> BMS Cloud AI Gateway • ใช้ bms-session-id จาก HOSxP</span>';
        } else {
            desc.innerHTML = '<span class="text-success"><i class="fas fa-server me-1"></i> On-Premise AI (OpenAI-Compatible / LiteLLM / vLLM) • 100% Offline / PDPA ในเครือข่ายโรงพยาบาล</span>';
        }
    }
}

function testActiveConnection() {
    const provider = document.getElementById('active_provider_select')?.value || 'gb10';
    testConnection(provider);
}

function selectGb10Fast(modelName, btn) {
    const input = document.getElementById('gb10_model_fast');
    const legacy = document.getElementById('gb10_model');
    if (input) input.value = modelName;
    if (legacy) legacy.value = modelName;
    document.querySelectorAll('#gb10-fast-pills .model-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function selectGb10Deep(modelName, btn) {
    const input = document.getElementById('gb10_model_deep');
    if (input) input.value = modelName;
    document.querySelectorAll('#gb10-deep-pills .model-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function selectGb10Chat(modelName, btn) {
    selectGb10Fast(modelName, btn);
}

function selectGb10Embed(modelName, btn) {
    const input = document.getElementById('gb10_embed_model');
    if (input) input.value = modelName;
    document.querySelectorAll('#gb10-embed-pills .model-pill').forEach(el => el.classList.remove('active'));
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
                    btn.className = `model-pill pill-rec ${m.id === curFast ? 'active' : ''}`;
                    btn.textContent = m.name || m.id;
                    btn.onclick = function() { selectGb10Fast(m.id, this); };
                    fastPills.appendChild(btn);
                }
                if (deepPills && idx < 6) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `model-pill pill-fast ${m.id === curDeep ? 'active' : ''}`;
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
                    btn.className = `model-pill pill-rec ${m.id === curEmbed ? 'active' : ''}`;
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
                if (provider === 'gb10') modelName = document.getElementById('gb10_model_fast')?.value || 'hospital-fast';
                else modelName = 'gemma4';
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

function updateWebSearchFields() {
    const provider = document.getElementById('web_search_provider')?.value || 'tavily';
    const urlGroup = document.getElementById('web_search_url_group');
    const keyGroup = document.getElementById('web_search_key_group');
    const keyInput = document.getElementById('web_search_api_key');
    if (urlGroup) urlGroup.style.display = provider === 'searxng' ? '' : 'none';
    if (keyGroup) keyGroup.style.display = provider === 'searxng' ? 'none' : '';
    if (keyInput) {
        keyInput.placeholder = provider === 'tavily'
            ? 'วางคีย์ tvly-...'
            : 'วางคีย์ Brave Search API';
    }
}

function testWebSearch() {
    const btn = document.getElementById('btn-test-web-search');
    const box = document.getElementById('web-search-test-result');
    if (!box) return;
    box.style.display = 'block';
    box.innerHTML = '<div class="alert alert-secondary py-2 px-3 small mb-0"><i class="fas fa-spinner fa-spin me-1"></i> กำลังทดสอบค้นหาเว็บผ่าน Go AI Service...</div>';
    if (btn) btn.disabled = true;

    fetch('{{ route('admin.ai.settings.test_web_search') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            web_search_provider: document.getElementById('web_search_provider')?.value || 'tavily',
            web_search_base_url: document.getElementById('web_search_base_url')?.value || '',
            web_search_api_key: document.getElementById('web_search_api_key')?.value || '',
            web_search_allow_domains: document.getElementById('web_search_allow_domains')?.value || '',
            query: 'เกณฑ์ MRA สปสช.'
        })
    })
    .then(res => res.json())
    .then(data => {
        box.innerHTML = '';
        const alertEl = document.createElement('div');
        alertEl.className = 'alert py-2 px-3 small mb-0 ' + (data.success ? 'alert-success' : 'alert-danger');
        const msgEl = document.createElement('div');
        msgEl.textContent = (data.message || (data.success ? 'สำเร็จ' : 'ไม่สำเร็จ')) + (data.latency_ms ? ` (${data.latency_ms} ms)` : '');
        alertEl.appendChild(msgEl);
        if (data.success && Array.isArray(data.results) && data.results.length > 0) {
            const list = document.createElement('ul');
            list.className = 'mb-0 mt-1 ps-3';
            data.results.slice(0, 3).forEach(r => {
                const li = document.createElement('li');
                const href = String(r.url || '');
                if (/^https?:\/\//i.test(href)) {
                    const a = document.createElement('a');
                    a.href = href;
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    a.textContent = r.title || href;
                    li.appendChild(a);
                } else {
                    li.textContent = r.title || '';
                }
                list.appendChild(li);
            });
            alertEl.appendChild(list);
        }
        box.appendChild(alertEl);
    })
    .catch(err => {
        box.innerHTML = '';
        const alertEl = document.createElement('div');
        alertEl.className = 'alert alert-danger py-2 px-3 small mb-0';
        alertEl.textContent = 'ไม่สามารถส่งคำขอได้: ' + err.message;
        box.appendChild(alertEl);
    })
    .finally(() => {
        if (btn) btn.disabled = false;
    });
}

// Initial synchronization on page load
document.addEventListener('DOMContentLoaded', function() {
    const curProvider = document.getElementById('active_provider_select')?.value || 'gb10';
    switchProvider(curProvider);
    updateWebSearchFields();
});
</script>
@endpush
@endsection
