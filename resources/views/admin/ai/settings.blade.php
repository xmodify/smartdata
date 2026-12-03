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
</style>
@endpush

@section('content')
<div class="container py-4" style="max-width: 1040px;">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-muted"><i class="fas fa-home me-1"></i>Admin</a></li>
                    <li class="breadcrumb-item active" aria-current="page">ตั้งค่า SmartData Copilot</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fas fa-robot text-primary me-2"></i>ตั้งค่า SmartData Copilot (AI Providers)
            </h2>
            <p class="text-muted small mb-0">กำหนดค่า AI Engine รองรับ 2 ค่ายหลัก: <strong>Acer Altos BrainSphere GB10 F1 (NVIDIA DGX / Local AI)</strong> และ <strong>Google Gemini</strong></p>
        </div>
        <div>
            <a href="{{ route('admin.ai.knowledge') }}" class="btn btn-outline-info rounded-pill px-3 me-2">
                <i class="fas fa-book-medical me-1"></i> จัดการคลังความรู้ AI
            </a>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้า Admin
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <form action="{{ route('admin.ai.settings.update') }}" method="POST">
        @csrf

        <!-- Master Enable/Disable Switch -->
        @php
            $isCopilotEnabled = ($settings['copilot_enabled'] ?? 'Y') === 'Y';
        @endphp
        <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: {{ $isCopilotEnabled ? '#f0fdf4' : '#fef2f2' }}; border-left: 5px solid {{ $isCopilotEnabled ? '#22c55e' : '#ef4444' }} !important;">
            <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3 {{ $isCopilotEnabled ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                        <i class="fas {{ $isCopilotEnabled ? 'fa-power-off' : 'fa-ban' }} fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1 {{ $isCopilotEnabled ? 'text-success' : 'text-danger' }}">
                            สถานะระบบ SmartData Copilot: {{ $isCopilotEnabled ? 'เปิดใช้งานอยู่ (Active)' : 'ปิดการใช้งานชั่วคราว (Disabled)' }}
                        </h5>
                        <p class="text-muted small mb-0">
                            {{ $isCopilotEnabled ? 'ผู้ใช้งานทั่วไปสามารถเข้าถึงหน้าจอแชทและปุ่มลอย (Floating Widget) ได้ตามปกติ' : 'ระบบถูกซ่อนจากผู้ใช้งานทั่วไป และปิดการประมวลผลคำขอใหม่ชั่วคราว' }}
                        </p>
                    </div>
                </div>
                <div class="form-check form-switch ps-0">
                    <input class="form-check-input ms-0" type="checkbox" name="copilot_enabled" id="copilot_enabled" value="Y" {{ $isCopilotEnabled ? 'checked' : '' }} style="width: 3.5rem; height: 1.8rem; cursor: pointer;">
                </div>
            </div>
            <!-- Concurrency Limiter Footer -->
            <div class="card-footer bg-light border-0 px-4 py-3 border-top">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="fw-bold small text-dark d-flex align-items-center">
                            <i class="fas fa-shield-alt text-primary me-2"></i>
                            ระบบควบคุมคิวและจำกัดคำขอพร้อมกัน (Concurrency Limiter & Server Protection)
                        </div>
                        <div class="text-muted small" style="font-size: 0.78rem;">
                            จำกัดจำนวนผู้ใช้งานที่ส่งคำถาม AI และสืบค้น SQL พร้อมกันในเสี้ยววินาทีเดียวกัน เพื่อป้องกันเซิร์ฟเวอร์โรงพยาบาลและฐานข้อมูล HOSxP ทำงานหนักเกินไป (ค่าแนะนำ: 3 - 8 คำขอ)
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end mt-2 mt-md-0">
                        <div class="input-group input-group-sm ms-auto" style="max-width: 180px;">
                            <span class="input-group-text bg-white border-secondary-subtle">สูงสุด</span>
                            <input type="number" name="copilot_max_concurrent" class="form-control text-center fw-bold text-primary" min="1" max="20" value="{{ $settings['copilot_max_concurrent'] ?? 5 }}">
                            <span class="input-group-text bg-white border-secondary-subtle">คำขอ</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $rawActiveProvider = $settings['active_provider'] ?? 'gemini';
            $activeProvider = in_array($rawActiveProvider, ['gb10', 'gemini'], true)
                ? $rawActiveProvider
                : ($rawActiveProvider === 'ollama' ? 'gb10' : 'gemini');
            $gb10BaseUrl = !empty($settings['gb10_base_url']) ? $settings['gb10_base_url'] : 'http://192.168.1.100:4000/v1';
            $gb10ApiKey = $settings['gb10_api_key'] ?? '';
            $gb10Model = !empty($settings['gb10_model']) ? $settings['gb10_model'] : 'qwen2.5-32b';
            $gb10EmbedModel = !empty($settings['gb10_embed_model']) ? $settings['gb10_embed_model'] : 'bge-m3';
        @endphp

        <!-- Unified AI & LLM Connection Card -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1 text-dark d-flex align-items-center flex-wrap gap-1">
                        <span><i class="fas fa-cog text-warning me-2"></i>ตั้งค่า AI & LLM Connection</span>
                        <span id="header_provider_badge" class="badge {{ $activeProvider === 'gb10' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} rounded-pill ms-1 fs-6 fw-normal px-3 py-1">
                            {{ $activeProvider === 'gb10' ? 'Acer Altos BrainSphere GB10 F1 (DGX)' : 'Google Gemini' }}
                        </span>
                    </h5>
                    <p class="text-muted small mb-0">ระบบเชื่อมต่อ AI สำหรับดองกี้ประจำแต่ละโมดูล, Text-to-SQL และคลังความรู้ RAG</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="header_gemini_table_btn" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="openGeminiListModal()" style="{{ $activeProvider === 'gemini' ? '' : 'display: none;' }}">
                        <i class="fas fa-list-ul me-1"></i> ดูตารางทุกโมเดล
                    </button>
                </div>
            </div>
            <div class="card-body p-4">
                <!-- Info Alert Banner -->
                <div class="alert alert-info border-0 rounded-3 mb-4 py-2 px-3 small d-flex align-items-center" style="background-color: #e0f2fe; color: #0369a1;">
                    <i class="fas fa-info-circle fs-5 me-2 text-primary"></i>
                    <span>ปรับเปลี่ยนผู้ให้บริการ AI, Server IP (GB10 F1) หรือ API Key (Gemini) ค่าจะบันทึกลง <code>ai_settings</code> (เฉพาะ Admin)</span>
                </div>

                        <div class="row g-3">
                            <!-- Row 1: Provider & Dynamic Base URL -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted">ผู้ให้บริการ AI (AI Provider)</label>
                                <select id="active_provider_select" name="active_provider" class="form-select bg-light border-0 shadow-sm fw-semibold text-primary py-2 fs-6" onchange="switchProvider(this.value)">
                                    <option value="gb10" {{ $activeProvider === 'gb10' ? 'selected' : '' }}>1. Acer Altos BrainSphere GB10 F1 (NVIDIA DGX / Offline 100%)</option>
                                    <option value="gemini" {{ $activeProvider === 'gemini' ? 'selected' : '' }}>2. Google Gemini (Cloud API เร็ว/คุ้มค่า)</option>
                                </select>
                                <div class="small text-muted mt-1" id="provider_description">
                                    @if($activeProvider === 'gb10')
                                        <span class="text-success"><i class="fas fa-microchip me-1"></i> NVIDIA Grace Blackwell GB10 (128GB Unified Memory) • 100% Offline / PDPA ในเครือข่ายโรงพยาบาล</span>
                                    @else
                                        <span class="text-primary"><i class="fab fa-google me-1"></i> Google Official Cloud API (Gemini 2.0 / 2.5 / 3.7 Flash)</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <!-- GB10 F1 Base URL -->
                                <div id="base-url-gb10" class="provider-base-url-section" style="{{ $activeProvider === 'gb10' ? '' : 'display: none;' }}">
                                    <label class="form-label fw-bold small text-muted">GB10 F1 Endpoint URL (LiteLLM / vLLM OpenAI-Compatible)</label>
                                    <input type="text" id="gb10_base_url" name="gb10_base_url" value="{{ $gb10BaseUrl }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="http://192.168.1.100:4000/v1">
                                    <div class="small text-muted mt-1">
                                        <i class="fas fa-network-wired me-1"></i> เชื่อมต่อผ่านมาตรฐาน <code>OpenAI-Compatible (/v1)</code> สำหรับ <code>LiteLLM Proxy (:4000/v1)</code>, <code>vLLM (:8000/v1)</code> หรือ <code>Altos aiGeni</code>
                                    </div>
                                </div>

                                <!-- Gemini Base URL -->
                                <div id="base-url-gemini" class="provider-base-url-section" style="{{ $activeProvider === 'gemini' ? '' : 'display: none;' }}">
                                    <label class="form-label fw-bold small text-muted">AI API Base URL (Google Cloud Official API)</label>
                                    <input type="text" class="form-control bg-light border-0 shadow-sm font-monospace" value="https://generativelanguage.googleapis.com" readonly>
                                    <div class="small text-success mt-1 fw-medium">
                                        <i class="fas fa-check-circle me-1"></i> เชื่อมต่อ Google Official Cloud API โดยตรง (ไม่ต้องแก้ไข)
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4 text-muted opacity-25">

                        <!-- 1. Acer Altos BrainSphere GB10 F1 Config Section -->
                        <div id="section-gb10" class="provider-config-section" style="{{ $activeProvider === 'gb10' ? '' : 'display: none;' }}">
                            <input type="hidden" id="gb10_api_mode" name="gb10_api_mode" value="openai">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="alert alert-success border-0 rounded-3 py-2 px-3 small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-0" style="background-color: #f0fdf4; color: #166534;">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-shield-alt fs-4 me-2 text-success"></i>
                                            <div>
                                                <strong>Acer Altos BrainSphere GB10 F1 (vLLM + LiteLLM • 128GB Unified Memory):</strong>
                                                ประมวลผล 100% ภายในโรงพยาบาลผ่าน OpenAI-Compatible API (<code>/v1</code>) รองรับ Continuous Batching, Prefix Caching และคุมโควต้าแยกรายระบบด้วย API Token
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 bg-white shadow-xs" onclick="fetchGb10Models()">
                                            <i class="fas fa-sync-alt me-1"></i> ดึงรายชื่อโมเดลจากเครื่อง GB10
                                        </button>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold small text-dark mb-1"><i class="fas fa-key text-success me-1"></i> API Token ของระบบ SmartData (Bearer Token จาก LiteLLM / Altos aiGeni)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0"><i class="fas fa-lock text-muted"></i></span>
                                        <input type="password" id="gb10_api_key" name="gb10_api_key" value="{{ $gb10ApiKey }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="sk-smartdata-xxxxxxxx (เว้นว่างได้หากยังไม่เปิด Auth)">
                                        <button class="btn btn-light border-0" type="button" onclick="togglePassword('gb10_api_key', this)"><i class="fas fa-eye"></i></button>
                                    </div>
                                    <small class="text-muted d-block mt-1">ใส่ Virtual API Key ที่ออกให้ SmartData จาก LiteLLM Proxy หรือ Altos aiGeni เพื่อแยกโควต้าและบันทึก Log การใช้งานจากระบบอื่นในโรงพยาบาล</small>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark mb-1"><i class="fas fa-comment-dots text-success me-1"></i> Chat Model บนเครื่อง GB10 F1 (vLLM)</label>
                                    <input type="text" id="gb10_model" name="gb10_model" value="{{ $gb10Model }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="qwen2.5-32b" list="gb10_chat_models_datalist">
                                    <datalist id="gb10_chat_models_datalist"></datalist>
                                    <div class="d-flex flex-wrap gap-1 mt-2" id="gb10-chat-pills">
                                        <button type="button" class="gemini-pill pill-rec {{ $gb10Model === 'qwen2.5-32b' ? 'active' : '' }}" data-model="qwen2.5-32b" onclick="selectGb10Chat('qwen2.5-32b', this)">
                                            ⭐ qwen2.5-32b (แนะนำ / เร็ว+แม่น SQL)
                                        </button>
                                        <button type="button" class="gemini-pill pill-rec {{ $gb10Model === 'qwen2.5-72b' ? 'active' : '' }}" data-model="qwen2.5-72b" onclick="selectGb10Chat('qwen2.5-72b', this)">
                                            ⭐ qwen2.5-72b (ฉลาดสุด / 128GB)
                                        </button>
                                        <button type="button" class="gemini-pill pill-fast {{ $gb10Model === 'deepseek-r1-70b' ? 'active' : '' }}" data-model="deepseek-r1-70b" onclick="selectGb10Chat('deepseek-r1-70b', this)">
                                            🧠 deepseek-r1-70b
                                        </button>
                                        <button type="button" class="gemini-pill {{ $gb10Model === 'gemma-3-27b' ? 'active' : '' }}" data-model="gemma-3-27b" onclick="selectGb10Chat('gemma-3-27b', this)">
                                            gemma-3-27b
                                        </button>
                                        <button type="button" class="gemini-pill {{ $gb10Model === 'typhoon2.1-gemma3-12b' ? 'active' : '' }}" data-model="typhoon2.1-gemma3-12b" onclick="selectGb10Chat('typhoon2.1-gemma3-12b', this)">
                                            typhoon2.1-gemma3-12b (ไทย)
                                        </button>
                                    </div>
                                    <small class="text-muted d-block mt-2">ชื่อโมเดลตามที่ตั้งใน LiteLLM / vLLM (กดปุ่ม <strong>ดึงรายชื่อโมเดลจากเครื่อง GB10</strong> เพื่อดึงชื่อจริงอัตโนมัติ)</small>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark mb-1"><i class="fas fa-project-diagram text-primary me-1"></i> Embedding Model (Vector RAG → เก็บใน MySQL)</label>
                                    <input type="text" id="gb10_embed_model" name="gb10_embed_model" value="{{ $gb10EmbedModel }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="bge-m3" list="gb10_embed_models_datalist">
                                    <datalist id="gb10_embed_models_datalist"></datalist>
                                    <div class="d-flex flex-wrap gap-1 mt-2" id="gb10-embed-pills">
                                        <button type="button" class="gemini-pill pill-rec {{ $gb10EmbedModel === 'bge-m3' ? 'active' : '' }}" data-model="bge-m3" onclick="selectGb10Embed('bge-m3', this)">
                                            ⭐ bge-m3 (ภาษาไทยดีเยี่ยม / 1024 มิติ)
                                        </button>
                                        <button type="button" class="gemini-pill pill-fast {{ $gb10EmbedModel === 'nomic-embed-text' ? 'active' : '' }}" data-model="nomic-embed-text" onclick="selectGb10Embed('nomic-embed-text', this)">
                                            nomic-embed-text
                                        </button>
                                    </div>
                                    <small class="text-muted d-block mt-2">ใช้แปลงข้อความเป็นตัวเลข Vector บนเครื่อง GB10 แล้วจัดเก็บในตาราง <code>ai_knowledge_chunks</code> (MySQL)</small>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Google Gemini Config Section -->
                        <div id="section-gemini" class="provider-config-section" style="{{ $activeProvider === 'gemini' ? '' : 'display: none;' }}">
                            <div class="row g-3">

                            <!-- Row 2: API Key with Search Button matching Image 2 -->
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold small text-muted mb-0">
                                        AI API Key <span class="text-danger small">(จำเป็นสำหรับ Gemini)</span>
                                    </label>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 shadow-sm" onclick="fetchGeminiModels()">
                                        <i class="fas fa-search me-1"></i> ค้นหาโมเดลที่ใช้งานได้
                                    </button>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="fas fa-key text-muted"></i></span>
                                    <input type="password" id="gemini_api_key" name="gemini_api_key" value="{{ $settings['gemini_api_key'] ?? '' }}" class="form-control bg-light border-0 shadow-sm" placeholder="AIzaSy...">
                                    <button class="btn btn-light border-0" type="button" onclick="togglePassword('gemini_api_key', this)"><i class="fas fa-eye"></i></button>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <small class="text-muted">สำหรับ Gemini ขอรับ API Key ฟรีได้ที่ <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-primary text-decoration-none">Google AI Studio</a></small>
                                    <span id="gemini-status-badge" class="text-success small fw-semibold" style="display: none;">
                                        <i class="fas fa-check-circle me-1"></i> <span id="gemini-status-count">พบ 27 โมเดลพร้อมใช้</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Row 3: Chat Model & Embedding Model with Quick Pills matching Image 2 -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-dark mb-1">
                                    <i class="fas fa-comment-dots text-info me-1"></i> ชื่อโมเดลตอบคำถาม (Chat Model)
                                </label>
                                <div class="input-group">
                                    <input type="text" id="gemini_model" name="gemini_model" value="{{ $settings['gemini_model'] ?? 'gemini-2.0-flash' }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="gemini-2.0-flash" list="gemini_chat_models_datalist">
                                    <button class="btn btn-light border-0 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        เลือกรุ่น
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" id="gemini_chat_dropdown" style="max-height: 280px; overflow-y: auto;">
                                        <li><h6 class="dropdown-header">โมเดลยอดนิยม</h6></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('gemini-3.7-flash')"><strong>gemini-3.7-flash</strong> <span class="badge bg-success-subtle text-success ms-1">แนะนำ/ฉลาดล่าสุด</span></a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('gemini-2.0-flash')"><strong>gemini-2.0-flash</strong> <span class="badge bg-primary-subtle text-primary ms-1">แนะนำ/เร็วสุด</span></a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('gemini-2.0-flash-lite')">gemini-2.0-flash-lite</a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('gemini-1.5-flash')">gemini-1.5-flash</a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiChatModel('gemini-1.5-pro')">gemini-1.5-pro</a></li>
                                    </ul>
                                </div>
                                <datalist id="gemini_chat_models_datalist"></datalist>

                                <!-- Clickable Pill Badges matching Image 2 -->
                                <div class="d-flex flex-wrap gap-2 mt-2" id="gemini-chat-pills">
                                    <button type="button" class="gemini-pill pill-rec {{ ($settings['gemini_model'] ?? '') === 'gemini-3.7-flash' ? 'active' : '' }}" data-model="gemini-3.7-flash" onclick="selectGeminiChatModel('gemini-3.7-flash', this)">
                                        ⭐ gemini-3.7-flash (แนะนำ)
                                    </button>
                                    <button type="button" class="gemini-pill pill-rec {{ ($settings['gemini_model'] ?? 'gemini-2.0-flash') === 'gemini-2.0-flash' ? 'active' : '' }}" data-model="gemini-2.0-flash" onclick="selectGeminiChatModel('gemini-2.0-flash', this)">
                                        ⭐ gemini-2.0-flash (แนะนำ)
                                    </button>
                                    <button type="button" class="gemini-pill pill-fast {{ ($settings['gemini_model'] ?? '') === 'gemini-3.5-flash-lite' ? 'active' : '' }}" data-model="gemini-3.5-flash-lite" onclick="selectGeminiChatModel('gemini-3.5-flash-lite', this)">
                                        ⚡ gemini-3.5-flash-lite (ตอบไว)
                                    </button>
                                    <button type="button" class="gemini-pill pill-fast {{ ($settings['gemini_model'] ?? '') === 'gemini-2.0-flash-lite' ? 'active' : '' }}" data-model="gemini-2.0-flash-lite" onclick="selectGeminiChatModel('gemini-2.0-flash-lite', this)">
                                        ⚡ gemini-2.0-flash-lite (ตอบไว)
                                    </button>
                                    <button type="button" class="gemini-pill {{ ($settings['gemini_model'] ?? '') === 'gemini-flash-latest' ? 'active' : '' }}" data-model="gemini-flash-latest" onclick="selectGeminiChatModel('gemini-flash-latest', this)">
                                        gemini-flash-latest
                                    </button>
                                    <button type="button" class="gemini-pill {{ ($settings['gemini_model'] ?? '') === 'gemini-1.5-pro' ? 'active' : '' }}" data-model="gemini-1.5-pro" onclick="selectGeminiChatModel('gemini-1.5-pro', this)">
                                        gemini-1.5-pro
                                    </button>
                                </div>
                                <small class="text-muted d-block mt-2">สำหรับค้นหาคู่มือ/ระเบียบในหน้า RAG Knowledge และถามทั่วไป</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-dark mb-1">
                                    <i class="fas fa-magic text-warning me-1"></i> ชื่อโมเดลทำ Vector (Embedding Model)
                                </label>
                                <div class="input-group">
                                    <input type="text" id="gemini_embed_model" name="gemini_embed_model" value="{{ $settings['gemini_embed_model'] ?? 'text-embedding-004' }}" class="form-control bg-light border-0 shadow-sm font-monospace" placeholder="text-embedding-004" list="gemini_embed_models_datalist">
                                    <button class="btn btn-light border-0 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        เลือกรุ่น
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" id="gemini_embed_dropdown" style="max-height: 250px; overflow-y: auto;">
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiEmbedModel('gemini-embedding-001')"><strong>gemini-embedding-001</strong></a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiEmbedModel('text-embedding-004')"><strong>text-embedding-004</strong> (768 มิติ)</a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="selectGeminiEmbedModel('embedding-001')">embedding-001</a></li>
                                    </ul>
                                </div>
                                <datalist id="gemini_embed_models_datalist"></datalist>

                                <!-- Clickable Pill Badges matching Image 2 -->
                                <div class="d-flex flex-wrap gap-2 mt-2" id="gemini-embed-pills">
                                    <button type="button" class="gemini-pill pill-rec {{ ($settings['gemini_embed_model'] ?? '') === 'gemini-embedding-001' ? 'active' : '' }}" data-model="gemini-embedding-001" onclick="selectGeminiEmbedModel('gemini-embedding-001', this)">
                                        ⭐ gemini-embedding-001
                                    </button>
                                    <button type="button" class="gemini-pill pill-rec {{ ($settings['gemini_embed_model'] ?? 'text-embedding-004') === 'text-embedding-004' ? 'active' : '' }}" data-model="text-embedding-004" onclick="selectGeminiEmbedModel('text-embedding-004', this)">
                                        ⭐ text-embedding-004 (แนะนำ)
                                    </button>
                                    <button type="button" class="gemini-pill {{ ($settings['gemini_embed_model'] ?? '') === 'embedding-001' ? 'active' : '' }}" data-model="embedding-001" onclick="selectGeminiEmbedModel('embedding-001', this)">
                                        embedding-001
                                    </button>
                                </div>
                                <small class="text-muted d-block mt-2">แปลงเอกสารเป็น Vector เพื่อการค้นหาความหมาย (Semantic Search)</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Test Result Inline Alert Box -->
                <div id="active-test-result" class="mt-3" style="display: none;"></div>

                <!-- Card Action Footer -->
                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4 shadow-sm" onclick="testActiveConnection()">
                        <i class="fas fa-satellite-dish me-2"></i> ((•)) ทดสอบเชื่อมต่อทันที
                    </button>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.ai.settings') }}" class="btn btn-secondary rounded-pill px-4">ยกเลิก</a>
                        <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">
                            <i class="fas fa-save me-2"></i> บันทึกการตั้งค่า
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
            badge.textContent = 'Acer Altos BrainSphere GB10 F1 (DGX)';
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
            desc.innerHTML = '<span class="text-success"><i class="fas fa-microchip me-1"></i> NVIDIA Grace Blackwell GB10 (128GB Unified Memory) • 100% Offline / PDPA ในเครือข่ายโรงพยาบาล</span>';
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

function selectGb10Chat(modelName, btn) {
    const input = document.getElementById('gb10_model');
    if (input) input.value = modelName;
    document.querySelectorAll('#gb10-chat-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function selectGb10Embed(modelName, btn) {
    const input = document.getElementById('gb10_embed_model');
    if (input) input.value = modelName;
    document.querySelectorAll('#gb10-embed-pills .gemini-pill').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function fetchGb10Models() {
    const baseUrl = document.getElementById('gb10_base_url')?.value.trim();
    if (!baseUrl) {
        Swal.fire({
            icon: 'warning',
            title: 'ยังไม่ได้ระบุ GB10 Endpoint URL',
            text: 'กรุณากรอก IP / Port ของเครื่อง Altos BrainSphere GB10 F1 ก่อนดึงรายชื่อโมเดล'
        });
        return;
    }

    Swal.fire({
        title: 'กำลังค้นหาโมเดลบนเครื่อง GB10 F1...',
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
        const chatPills = document.getElementById('gb10-chat-pills');
        const embedPills = document.getElementById('gb10-embed-pills');

        if (chatDl) chatDl.innerHTML = '';
        if (embedDl) embedDl.innerHTML = '';

        if (data.chat_models && data.chat_models.length > 0) {
            if (chatPills) chatPills.innerHTML = '';
            const curChat = document.getElementById('gb10_model')?.value.trim();
            data.chat_models.forEach((m, idx) => {
                if (chatDl) {
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    chatDl.appendChild(opt);
                }
                if (chatPills && idx < 8) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `gemini-pill pill-rec ${m.id === curChat ? 'active' : ''}`;
                    btn.textContent = m.name || m.id;
                    btn.onclick = function() { selectGb10Chat(m.id, this); };
                    chatPills.appendChild(btn);
                }
            });
            if (!curChat) document.getElementById('gb10_model').value = data.chat_models[0].id;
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
            const preferredChat = [
                'gemini-3.7-flash',
                'gemini-2.5-flash',
                'gemini-2.0-flash',
                'gemini-1.5-flash',
                'gemini-1.5-pro'
            ];
            for (const pref of preferredChat) {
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
            if (recChat) {
                document.getElementById('gemini_model').value = recChat;
            }
            if (recEmbed) {
                document.getElementById('gemini_embed_model').value = recEmbed;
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

        const priorityChat = [
            { id: 'gemini-3.7-flash', label: '⭐ gemini-3.7-flash (แนะนำ)', type: 'rec' },
            { id: 'gemini-2.0-flash', label: '⭐ gemini-2.0-flash (แนะนำ)', type: 'rec' },
            { id: 'gemini-3.5-flash-lite', label: '⚡ gemini-3.5-flash-lite (ตอบไว)', type: 'fast' },
            { id: 'gemini-2.0-flash-lite', label: '⚡ gemini-2.0-flash-lite (ตอบไว)', type: 'fast' },
            { id: 'gemini-flash-latest', label: 'gemini-flash-latest', type: 'normal' },
            { id: 'gemini-1.5-pro', label: 'gemini-1.5-pro', type: 'normal' },
            { id: 'gemini-1.5-flash', label: 'gemini-1.5-flash', type: 'normal' }
        ];

        let rendered = 0;
        priorityChat.forEach(p => {
            if (chatIds.includes(p.id) || p.id === activeChat) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-model', p.id);
                btn.className = `gemini-pill pill-${p.type} ${p.id === activeChat ? 'active' : ''}`;
                btn.innerHTML = p.label;
                btn.onclick = function() { selectGeminiChatModel(p.id, this); };
                chatContainer.appendChild(btn);
                rendered++;
            }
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
            { id: 'gemini-embedding-001', label: '⭐ gemini-embedding-001', type: 'rec' },
            { id: 'text-embedding-004', label: '⭐ text-embedding-004 (แนะนำ)', type: 'rec' },
            { id: 'embedding-001', label: 'embedding-001', type: 'normal' }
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
        gb10_model: document.getElementById('gb10_model') ? document.getElementById('gb10_model').value : '',
        gb10_embed_model: document.getElementById('gb10_embed_model') ? document.getElementById('gb10_embed_model').value : '',
        gemini_api_key: document.getElementById('gemini_api_key') ? document.getElementById('gemini_api_key').value : '',
        gemini_model: document.getElementById('gemini_model') ? document.getElementById('gemini_model').value : '',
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
