<!-- SmartData Copilot Floating Widget (Module-Scoped Donkey AI) -->
@php
    $donkeyImgUrl = file_exists(public_path('images/donkey.jpg'))
        ? asset('images/donkey.jpg') . '?v=' . filemtime(public_path('images/donkey.jpg'))
        : asset('images/logo.png');
    // include เฉพาะเมื่อโมดูลมีดองกี้ประจำโมดูล (ตรวจใน layouts.module)
    $aiAgent = app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->resolve($aiModuleCode);
    $aiAgentConfig = $aiAgent->uiConfig();
    $aiModuleName = $aiModuleName ?? $aiAgentConfig['short_name'];
    $aiHeaderColor = $aiAgentConfig['accent'] ?? '#094a88';
    $aiQuickPrompts = $aiAgentConfig['quick_prompts'] ?? [];
    $widgetWebSearchEnabled = \App\Models\AiSetting::get('web_search_enabled', 'N') === 'Y';
@endphp
<div id="smartdata-copilot-widget" style="position: fixed; bottom: 25px; right: 25px; z-index: 1060; font-family: inherit;">
    <!-- Floating Trigger Button with AI Badge (Desktop >= 992px; Mobile/Tablet uses Bottom Nav Bar) -->
    <div class="position-relative d-none d-lg-inline-block sd-copilot-trigger-wrap">
        <button id="copilot-trigger-btn" type="button" class="btn rounded-circle shadow-lg d-flex align-items-center justify-content-center p-0" style="width: 60px; height: 60px; background: #ffffff; border: 3px solid #ffffff; box-shadow: 0 6px 24px rgba(9, 74, 136, 0.4); transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); overflow: hidden; cursor: pointer;" onclick="toggleCopilotWidget()" title="ดองกี้ AI • {{ $aiModuleName }}">
            <img src="{{ $donkeyImgUrl }}" id="copilot-btn-img" alt="ดองกี้ AI" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; pointer-events: none;">
            <i class="fas fa-times fa-2x text-white d-none" id="copilot-btn-close" style="pointer-events: none;"></i>
        </button>
        <span class="badge rounded-pill bg-danger position-absolute" style="top: -3px; right: -3px; font-size: 0.65rem; font-weight: 800; padding: 3px 6px; box-shadow: 0 2px 6px rgba(220, 53, 69, 0.5); border: 2px solid #ffffff; pointer-events: none; letter-spacing: 0.5px;">AI</span>
    </div>

    <!-- Floating Chat Window (Drawer) -->
    <div id="copilot-chat-window" class="card border-0 rounded-4 overflow-hidden" style="display: none; position: absolute; bottom: 75px; right: 0; width: 410px; max-width: calc(100vw - 30px); height: 600px; max-height: calc(100vh - 105px); z-index: 10000; flex-direction: column; box-shadow: 0 16px 48px rgba(0, 0, 0, 0.22), 0 0 0 1px rgba(0,0,0,0.05); border-radius: 20px !important;">
        <!-- Header: Module Accent Gradient -->
        <div class="card-header text-white border-0 py-3 px-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, color-mix(in srgb, {{ $aiHeaderColor }} 88%, #0f172a) 0%, {{ $aiHeaderColor }} 100%);">
            <div class="d-flex align-items-center min-w-0">
                <div class="position-relative me-2 flex-shrink-0" style="width: 38px; height: 38px;">
                    <img src="{{ $donkeyImgUrl }}" class="rounded-circle bg-white p-1 shadow-sm w-100 h-100" style="object-fit: cover;" alt="ดองกี้">
                    <span style="position: absolute; bottom: 0; right: 0; width: 10px; height: 10px; background-color: #22c55e; border: 2px solid {{ $aiHeaderColor }}; border-radius: 50%; box-shadow: 0 0 6px #22c55e;"></span>
                </div>
                <div class="min-w-0">
                    <h6 class="fw-bold mb-0 text-white d-flex align-items-center flex-wrap gap-1" style="font-size: 0.95rem; letter-spacing: 0.2px;">
                        <span>ดองกี้</span>
                        <span class="badge rounded-pill" style="background: rgba(255,255,255,0.22); font-size: 0.65rem; font-weight: 600;">
                            <i class="{{ $aiAgentConfig['icon'] ?? 'fas fa-cube' }} me-1"></i>{{ $aiModuleName }}
                        </span>
                    </h6>
                    <div class="text-white-50 text-truncate" style="font-size: 0.7rem; line-height: 1.25;">{{ $aiAgentConfig['subtitle'] ?? 'ผู้ช่วย AI ประจำโมดูล' }}</div>
                </div>
            </div>
            <!-- Header Actions -->
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" class="btn btn-link text-white-50 p-1 text-decoration-none hover-white" onclick="clearWidgetChat()" title="ล้างการสนทนา">
                    <i class="far fa-trash-alt small"></i>
                </button>
                <a href="{{ route('ai.chat', ['module' => $aiModuleCode]) }}" class="text-white-50 text-decoration-none p-1 hover-white" title="เปิดหน้าจอเต็ม">
                    <i class="fas fa-external-link-alt small"></i>
                </a>
                <button type="button" class="btn btn-link text-white-50 p-1 text-decoration-none hover-white ms-1" onclick="toggleCopilotWidget()" title="ปิดหน้าต่าง">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Hidden Target DB (Locked by module on backend) -->
        <input type="hidden" id="widget_target_db" value="{{ $aiAgentConfig['target_db'] ?: 'auto' }}">

        <!-- Message Body -->
        <div class="card-body p-3 overflow-auto flex-grow-1" id="widgetChatContainer" style="background: #f8fafc; font-size: 0.85rem;">
            <!-- Welcome Card (Dynamic Per-Module) -->
            <div class="card border border-light-subtle rounded-4 shadow-sm bg-white p-3 mb-3" id="widgetWelcomeCard" style="border-radius: 16px !important;">
                <div class="fw-bold text-dark mb-1 d-flex align-items-center justify-content-between gap-2" style="font-size: 0.94rem;">
                    <span>{{ $aiAgentConfig['welcome_title'] ?? 'สวัสดีครับ! ผมคือ ดองกี้ 🫏 ✨' }}</span>
                </div>
                <div class="mb-2">
                    <span class="badge rounded-pill" style="background: color-mix(in srgb, {{ $aiHeaderColor }} 12%, #ffffff); color: {{ $aiHeaderColor }}; font-size: 0.7rem;">
                        <i class="{{ $aiAgentConfig['icon'] ?? 'fas fa-cube' }} me-1"></i>ขอบเขตโมดูล: {{ $aiAgentConfig['name'] }}
                    </span>
                </div>
                <p class="text-secondary small mb-3" style="font-size: 0.8rem; line-height: 1.55;">
                    {{ $aiAgentConfig['welcome_desc'] }}
                </p>
                @if(($aiModuleCode ?? '') === 'warehouse')
                <div id="widgetWarehousePrompts"></div>
                @elseif(!empty($aiQuickPrompts))
                <hr class="my-2 border-secondary-subtle opacity-25">
                <div class="small fw-bold text-muted mb-2 d-flex align-items-center" style="font-size: 0.75rem;">
                    <span class="me-1">💡</span> คำถามแนะนำสำหรับ {{ $aiModuleName }}:
                </div>
                <div class="d-flex flex-column gap-2" id="widgetQuickChips">
                    @foreach($aiQuickPrompts as $qp)
                    <button type="button"
                            class="btn btn-sm btn-white border rounded-pill text-start py-2 px-3 shadow-xs widget-chip-btn"
                            data-prompt="{{ $qp['prompt'] }}"
                            data-mode="{{ $qp['mode'] ?? 'smart' }}"
                            onclick="sendWidgetQuickPrompt(this.dataset.prompt, this.dataset.mode)">
                        <span class="me-2">{{ $qp['icon'] ?? '💬' }}</span>{{ $qp['label'] }}
                    </button>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <!-- Footer Input -->
        <div class="card-footer p-3 bg-white border-top border-light-subtle">
            @if(($aiModuleCode ?? '') === 'warehouse')
                @include('ai.partials._warehouse_picker')
            @endif
            <form id="widgetChatForm" onsubmit="handleWidgetSubmit(event)">
                <div id="widgetImagePreview" class="d-none flex-wrap gap-2 mb-2"></div>
                <input type="file" id="widgetImageInput" accept="image/png,image/jpeg,image/webp" multiple class="d-none" onchange="addWidgetImages(this.files); this.value='';">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-light border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-secondary" style="width: 38px; height: 38px;" onclick="document.getElementById('widgetImageInput').click()" title="แนบหรือวางรูปภาพ (Ctrl+V)">
                        <i class="fas fa-image" style="font-size: 0.9rem;"></i>
                    </button>
                    @if($widgetWebSearchEnabled)
                    <button type="button" id="widgetWebSearchBtn" class="btn btn-light border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-secondary" style="width: 38px; height: 38px;" onclick="toggleWidgetWebSearch()" aria-pressed="false" title="ค้นหาข้อมูลสาธารณะจากเว็บ (ผ่าน Privacy Gate)">
                        <i class="fas fa-globe" style="font-size: 0.9rem;"></i>
                    </button>
                    @endif
                    <input type="text" id="widgetMessageInput" class="form-control rounded-pill border py-2 px-3 shadow-none flex-grow-1" placeholder="{{ $aiAgentConfig['placeholder'] ?? 'พิมพ์คำถาม หรือวางรูปภาพ...' }}" style="font-size: 0.85rem; border-color: #d1d5db; background: #ffffff;" autocomplete="off">
                    <button type="submit" class="btn rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 42px; height: 42px; background: {{ $aiHeaderColor }}; color: #ffffff; border: none; transition: transform 0.2s ease;">
                        <i class="fas fa-paper-plane" style="font-size: 0.9rem;"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
#copilot-trigger-btn:hover {
    transform: scale(1.08);
}
@keyframes copilotPulse {
    0% { box-shadow: 0 0 0 0 rgba(9, 74, 136, 0.55); }
    70% { box-shadow: 0 0 0 15px rgba(9, 74, 136, 0); }
    100% { box-shadow: 0 0 0 0 rgba(9, 74, 136, 0); }
}
#copilot-trigger-btn {
    animation: copilotPulse 3s infinite;
}
.widget-chip-btn {
    background: #ffffff;
    border-color: #e2e8f0 !important;
    color: #334155;
    font-size: 0.8rem;
    transition: all 0.2s ease;
    white-space: normal;
    line-height: 1.35;
}
.widget-chip-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1 !important;
    color: {{ $aiHeaderColor }};
    transform: translateX(4px);
}
.hover-white:hover {
    color: #ffffff !important;
}
@media (max-width: 991.98px) {
    #smartdata-copilot-widget {
        bottom: 0 !important;
        right: 0 !important;
        left: 0 !important;
        pointer-events: none;
    }
    #copilot-chat-window {
        pointer-events: auto;
        position: fixed !important;
        bottom: calc(76px + env(safe-area-inset-bottom)) !important;
        right: 16px !important;
        left: auto !important;
        width: min(420px, calc(100vw - 24px)) !important;
        max-width: none !important;
        height: min(600px, calc(100dvh - 148px - env(safe-area-inset-bottom))) !important;
        max-height: none !important;
        border-radius: 22px !important;
    }
}
@media (max-width: 575.98px) {
    #copilot-chat-window {
        bottom: calc(74px + env(safe-area-inset-bottom)) !important;
        right: 10px !important;
        left: 10px !important;
        width: auto !important;
        height: calc(100dvh - 138px - env(safe-area-inset-bottom)) !important;
        border-radius: 20px !important;
    }
    #widgetMessageInput {
        font-size: 16px !important;
    }
}
</style>

<script>
window.isWidgetOpen = false;
const widgetAgentConfig = @json($aiAgentConfig);
const widgetModuleCode = @json($aiModuleCode);
const widgetAccentColor = @json($aiHeaderColor);
let widgetSessionUuid = 'widget-' + widgetModuleCode + '-' + Math.random().toString(36).substr(2, 9);
let widgetNextMode = null;
let widgetWebSearchOn = false;
const defaultWidgetPlaceholder = @json($aiAgentConfig['placeholder'] ?? 'พิมพ์คำถาม หรือวางรูปภาพ...');
window.smartdataLogoUrl = "{{ $donkeyImgUrl }}";
var smartdataLogoUrl = window.smartdataLogoUrl;
const isWidgetAdmin = {{ (auth()->check() && auth()->user()->role === 'admin') ? 'true' : 'false' }};

function toggleCopilotWidget() {
    const chatWindow = document.getElementById('copilot-chat-window');
    const btnImg = document.getElementById('copilot-btn-img');
    const btnClose = document.getElementById('copilot-btn-close');
    const triggerBtn = document.getElementById('copilot-trigger-btn');
    const bottomAiBtn = document.getElementById('sdBottomAiBtn');
    if (!chatWindow) return;

    window.isWidgetOpen = !window.isWidgetOpen;

    if (window.isWidgetOpen) {
        document.querySelectorAll('.sd-bottom-sheet.open').forEach(el => {
            el.classList.remove('open');
            el.setAttribute('aria-hidden', 'true');
        });
        document.getElementById('sd-sheet-backdrop')?.classList.remove('show');
        document.querySelectorAll('.sd-bnav-item[data-sd-sheet]').forEach(btn => btn.classList.remove('active'));

        chatWindow.style.display = 'flex';
        if (btnImg) btnImg.classList.add('d-none');
        if (btnClose) btnClose.classList.remove('d-none');
        if (bottomAiBtn) bottomAiBtn.classList.add('active');
        if (triggerBtn) {
            triggerBtn.style.background = widgetAccentColor;
            triggerBtn.style.border = '3px solid #ffffff';
        }
        setTimeout(() => {
            const input = document.getElementById('widgetMessageInput');
            if (input && window.innerWidth >= 992) input.focus();
        }, 150);
    } else {
        chatWindow.style.display = 'none';
        if (btnImg) btnImg.classList.remove('d-none');
        if (btnClose) btnClose.classList.add('d-none');
        if (bottomAiBtn) bottomAiBtn.classList.remove('active');
        if (triggerBtn) {
            triggerBtn.style.background = '#ffffff';
            triggerBtn.style.border = '3px solid #ffffff';
        }
    }
}

function clearWidgetChat() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'เริ่มการสนทนาใหม่?',
            text: 'ระบบจะล้างข้อความในหน้าต่างแชทโมดูล ' + (widgetAgentConfig.short_name || '') + ' และเริ่มต้นใหม่',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'ใช่, เริ่มใหม่',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: widgetAccentColor
        }).then((result) => {
            if (result.isConfirmed) {
                resetWidgetConversation();
            }
        });
    } else {
        if (confirm('ต้องการล้างการสนทนาและเริ่มต้นใหม่หรือไม่?')) {
            resetWidgetConversation();
        }
    }
}

function resetWidgetConversation() {
    widgetSessionUuid = 'widget-' + widgetModuleCode + '-' + Math.random().toString(36).substr(2, 9);
    const container = document.getElementById('widgetChatContainer');
    if (!container) return;

    const chips = (widgetAgentConfig.quick_prompts || []).map(qp => {
        const promptAttr = escapeHtmlWidget(qp.prompt || '');
        const modeAttr = escapeHtmlWidget(qp.mode || 'smart');
        return `<button type="button" class="btn btn-sm btn-white border rounded-pill text-start py-2 px-3 shadow-xs widget-chip-btn" data-prompt="${promptAttr}" data-mode="${modeAttr}" onclick="sendWidgetQuickPrompt(this.dataset.prompt, this.dataset.mode)">
            <span class="me-2">${escapeHtmlWidget(qp.icon || '💬')}</span>${escapeHtmlWidget(qp.label || '')}
        </button>`;
    }).join('');

    const chipsBlock = (widgetModuleCode === 'warehouse') ? '<div id="widgetWarehousePrompts"></div>' : chips ? `
        <hr class="my-2 border-secondary-subtle opacity-25">
        <div class="small fw-bold text-muted mb-2 d-flex align-items-center" style="font-size: 0.75rem;">
            <span class="me-1">💡</span> คำถามแนะนำสำหรับ ${escapeHtmlWidget(widgetAgentConfig.short_name || '')}:
        </div>
        <div class="d-flex flex-column gap-2" id="widgetQuickChips">${chips}</div>
    ` : '';

    container.innerHTML = `
        <div class="card border border-light-subtle rounded-4 shadow-sm bg-white p-3 mb-3" id="widgetWelcomeCard" style="border-radius: 16px !important;">
            <div class="fw-bold text-dark mb-1" style="font-size: 0.94rem;">
                ${escapeHtmlWidget(widgetAgentConfig.welcome_title || 'สวัสดีครับ! ผมคือ ดองกี้ 🫏 ✨')}
            </div>
            <div class="mb-2">
                <span class="badge rounded-pill" style="background: color-mix(in srgb, ${widgetAccentColor} 12%, #ffffff); color: ${widgetAccentColor}; font-size: 0.7rem;">
                    <i class="${escapeHtmlWidget(widgetAgentConfig.icon || 'fas fa-cube')} me-1"></i>ขอบเขตโมดูล: ${escapeHtmlWidget(widgetAgentConfig.name || '')}
                </span>
            </div>
            <p class="text-secondary small mb-3" style="font-size: 0.8rem; line-height: 1.55;">
                ${escapeHtmlWidget(widgetAgentConfig.welcome_desc || '')}
            </p>
            ${chipsBlock}
        </div>
    `;
    if (widgetModuleCode === 'warehouse' && typeof renderWidgetWarehousePrompts === 'function') renderWidgetWarehousePrompts();
}

function buildWidgetRedirectCard(rec) {
    if (!rec) return '';
    const color = rec.color || '#094a88';
    const icon = escapeHtmlWidget(rec.icon || 'fas fa-cube');
    const name = escapeHtmlWidget(rec.name || '');
    const subtitle = escapeHtmlWidget(rec.subtitle || '');

    if (!rec.can_access) {
        return `
            <div class="mt-2 p-2 rounded-3 border bg-light small" style="border-left: 4px solid #94a3b8 !important;">
                <div class="fw-bold text-secondary mb-1"><i class="fas fa-lock me-1"></i> ${name}</div>
                <div class="text-muted" style="font-size: 0.74rem;">บัญชีของคุณยังไม่มีสิทธิ์เข้าใช้งานโมดูลนี้ กรุณาติดต่อ Admin</div>
            </div>
        `;
    }

    const chatBtn = rec.chat_url ? `
        <a href="${rec.chat_url}" class="btn btn-sm rounded-pill text-white fw-semibold px-3 py-1" style="background: ${color}; font-size: 0.74rem;">
            <i class="fas fa-comments me-1"></i> ถามดองกี้ในโมดูลนี้เลย
        </a>` : '';
    const modBtn = rec.module_url ? `
        <a href="${rec.module_url}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1" style="font-size: 0.74rem;">
            <i class="fas fa-arrow-up-right-from-square me-1"></i> เปิดหน้าโมดูล
        </a>` : '';

    return `
        <div class="mt-2 p-2.5 rounded-3 border bg-light" style="padding: 10px 12px; border-left: 4px solid ${color} !important;">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white flex-shrink-0" style="width: 28px; height: 28px; background: ${color}; font-size: 0.75rem;">
                    <i class="${icon}"></i>
                </span>
                <div class="min-w-0">
                    <div class="fw-bold text-dark" style="font-size: 0.8rem;">${name}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.7rem;">${subtitle}</div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-1 mt-2">
                ${chatBtn}
                ${modBtn}
            </div>
        </div>
    `;
}

let pendingWidgetImages = [];

function resizeWidgetImage(file, maxSide = 1400) {
    return new Promise((resolve) => {
        if (!file || !file.type || !file.type.startsWith('image/')) return resolve(null);
        const reader = new FileReader();
        reader.onload = () => {
            const img = new Image();
            img.onload = () => {
                let w = img.width, h = img.height;
                if (w > maxSide || h > maxSide) {
                    const r = Math.min(maxSide / w, maxSide / h);
                    w = Math.round(w * r);
                    h = Math.round(h * r);
                }
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                const outMime = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                canvas.toBlob(blob => {
                    if (!blob) return resolve({ file, preview: reader.result });
                    const ext = outMime === 'image/png' ? 'png' : 'jpg';
                    resolve({ file: new File([blob], (file.name || ('pasted.' + ext)).replace(/\.[^.]+$/, '.' + ext), { type: outMime }), preview: canvas.toDataURL(outMime, 0.82) });
                }, outMime, 0.82);
            };
            img.onerror = () => resolve({ file, preview: reader.result });
            img.src = reader.result;
        };
        reader.onerror = () => resolve(null);
        reader.readAsDataURL(file);
    });
}

function setWidgetWebSearch(on) {
    widgetWebSearchOn = Boolean(on);
    const btn = document.getElementById('widgetWebSearchBtn');
    const input = document.getElementById('widgetMessageInput');
    if (btn) {
        btn.setAttribute('aria-pressed', widgetWebSearchOn ? 'true' : 'false');
        btn.classList.toggle('btn-primary', widgetWebSearchOn);
        btn.classList.toggle('text-white', widgetWebSearchOn);
        btn.classList.toggle('btn-light', !widgetWebSearchOn);
        btn.classList.toggle('text-secondary', !widgetWebSearchOn);
    }
    if (input) {
        input.placeholder = widgetWebSearchOn
            ? 'ค้นหาเว็บสาธารณะ (ห้ามข้อมูลคนไข้)...'
            : defaultWidgetPlaceholder;
    }
}

function toggleWidgetWebSearch() {
    if (!widgetWebSearchOn && pendingWidgetImages.length > 0) {
        alert('ไม่สามารถค้นหาเว็บพร้อมรูปภาพแนบได้ (PDPA) กรุณาลบรูปภาพก่อนครับ');
        return;
    }
    setWidgetWebSearch(!widgetWebSearchOn);
}

async function addWidgetImages(fileList) {
    const imgs = Array.from(fileList || []).filter(x => x && x.type && x.type.startsWith('image/'));
    if (imgs.length && widgetWebSearchOn) {
        setWidgetWebSearch(false);
    }
    for (const f of imgs) {
        if (pendingWidgetImages.length >= 3) break;
        const item = await resizeWidgetImage(f);
        if (item) pendingWidgetImages.push(item);
    }
    renderWidgetImagePreview();
}

function removeWidgetImage(idx) {
    pendingWidgetImages.splice(idx, 1);
    renderWidgetImagePreview();
}

function renderWidgetImagePreview() {
    const box = document.getElementById('widgetImagePreview');
    if (!box) return;
    if (!pendingWidgetImages.length) {
        box.classList.add('d-none');
        box.classList.remove('d-flex');
        box.innerHTML = '';
        return;
    }
    box.classList.remove('d-none');
    box.classList.add('d-flex');
    box.innerHTML = pendingWidgetImages.map((it, i) => `
        <div class="position-relative">
            <img src="${it.preview}" class="rounded-3 border" style="width: 52px; height: 52px; object-fit: cover;" alt="preview">
            <button type="button" class="btn btn-danger btn-sm rounded-circle position-absolute top-0 end-0 translate-middle p-0 d-flex align-items-center justify-content-center" style="width: 18px; height: 18px; font-size: 0.6rem;" onclick="removeWidgetImage(${i})"><i class="fas fa-times"></i></button>
        </div>
    `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    const inp = document.getElementById('widgetMessageInput');
    if (inp) {
        inp.addEventListener('paste', (e) => {
            const imgs = Array.from(e.clipboardData?.items || []).filter(it => it.type && it.type.startsWith('image/')).map(it => it.getAsFile()).filter(Boolean);
            if (imgs.length) addWidgetImages(imgs);
        });
    }
});

function handleWidgetSubmit(e) {
    if (e && e.preventDefault) e.preventDefault();
    const input = document.getElementById('widgetMessageInput');
    if (!input) return;
    const text = input.value.trim();
    const imagesToSend = pendingWidgetImages.slice();
    if (!text && !imagesToSend.length) return;

    // ระบบคลัง: ต้องเลือกคลังก่อนถาม
    const widgetWarehouse = (widgetModuleCode === 'warehouse' && window.DonkeyWarehouse) ? window.DonkeyWarehouse.get() : null;
    if (widgetModuleCode === 'warehouse' && !widgetWarehouse && !imagesToSend.length) {
        window.DonkeyWarehouse.require();
        return;
    }

    const displayText = text || 'ช่วยอ่านและสรุปรายละเอียดสำคัญจากภาพนี้ให้ชัดเจน';
    input.value = '';
    pendingWidgetImages = [];
    renderWidgetImagePreview();
    const modeToSend = widgetNextMode || (widgetWebSearchOn && !imagesToSend.length ? 'web' : 'smart');
    widgetNextMode = null;

    appendWidgetMessage('user', displayText, '', imagesToSend.map(it => it.preview));
    const loading = appendWidgetLoading();

    const targetDbEl = document.getElementById('widget_target_db');
    const targetDb = targetDbEl ? targetDbEl.value : 'auto';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

    let reqOpts;
    if (imagesToSend.length) {
        const fd = new FormData();
        fd.append('message', displayText);
        fd.append('session_uuid', widgetSessionUuid);
        fd.append('mode', modeToSend);
        fd.append('target_db', targetDb);
        fd.append('module_code', widgetModuleCode);
        if (widgetWarehouse) fd.append('warehouse', widgetWarehouse);
        imagesToSend.forEach(it => fd.append('images[]', it.file));
        reqOpts = { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd };
    } else {
        reqOpts = {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                message: displayText,
                session_uuid: widgetSessionUuid,
                mode: modeToSend,
                target_db: targetDb,
                module_code: widgetModuleCode,
                warehouse: widgetWarehouse
            })
        };
    }

    fetch('{{ route('ai.chat.message') }}', reqOpts)
    .then(async response => {
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.content || data.message || ('Server error ' + response.status));
        }
        return data;
    })
    .then(data => {
        if (loading && loading.remove) loading.remove();
        let reply = data.content || '';
        let extraHtml = '';

        if (data.mode === 'redirect' && data.recommended_module) {
            extraHtml += buildWidgetRedirectCard(data.recommended_module);
        } else if (data.mode === 'sql') {
            if (data.rows && data.rows.length > 0 && data.columns && data.columns.length > 1) {
                let ths = data.columns.map(c => `<th class="p-1 px-2 text-nowrap">${escapeHtmlWidget(c)}</th>`).join('');
                let trs = data.rows.slice(0, 12).map(r => {
                    let tds = data.columns.map(c => {
                        const v = String(r[c] ?? '');
                        const shown = /^\d{4}-\d{2}-\d{2}([ T][\d:.+Z-]+)?$/.test(v) ? sdDateThai(v) : v;
                        return `<td class="p-1 px-2 text-nowrap">${escapeHtmlWidget(shown)}</td>`;
                    }).join('');
                    return `<tr>${tds}</tr>`;
                }).join('');

                extraHtml = `
                    <div class="table-responsive rounded-3 border bg-white mt-2 shadow-sm" style="max-height: 220px; font-size: 0.76rem;">
                        <table class="table table-sm table-striped table-hover mb-0">
                            <thead class="sticky-top" style="background: #e8f0fe; color: #094a88;">
                                <tr>${ths}</tr>
                            </thead>
                            <tbody>${trs}</tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top text-muted" style="font-size: 0.72rem;">
                        <span><i class="fas fa-database text-primary me-1"></i> ${(data.target_db || 'DB').toUpperCase()} • ${(data.count || data.rows.length).toLocaleString('th-TH')} รายการ</span>
                        <a href="{{ route('ai.chat') }}?module=${encodeURIComponent(widgetModuleCode)}&session=${encodeURIComponent(widgetSessionUuid)}" class="text-primary text-decoration-none fw-semibold">
                            <i class="fas fa-chart-bar text-success me-1"></i>เปิดดูตารางและกราฟเต็มจอ
                        </a>
                    </div>
                `;
            } else if (data.count !== undefined && data.count > 0) {
                reply += `\n(ดึงข้อมูลสำเร็จ ${data.count} รายการ จากฐานข้อมูล ${(data.target_db || 'DB').toUpperCase()})`;
                extraHtml = `
                    <div class="mt-2 text-end">
                        <a href="{{ route('ai.chat') }}?module=${encodeURIComponent(widgetModuleCode)}&session=${encodeURIComponent(widgetSessionUuid)}" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill" style="font-size: 0.72rem;">
                            <i class="fas fa-chart-bar text-success me-1"></i>เปิดดูตารางและกราฟเต็มจอ
                        </a>
                    </div>
                `;
            }

            if (isWidgetAdmin && data.sql) {
                let widgetErrorAlert = '';
                if (data.raw_error) {
                    widgetErrorAlert = `
                        <div class="p-2 mb-2 rounded bg-danger bg-opacity-25 border border-danger border-opacity-50 text-white small" style="font-size: 0.7rem; white-space: pre-wrap;">
                            <div class="fw-bold text-warning mb-1"><i class="fas fa-exclamation-triangle me-1"></i> ข้อมูลทางเทคนิคสำหรับ Admin:</div>
                            <div class="font-monospace text-light opacity-75">${escapeHtmlWidget(data.raw_error)}</div>
                        </div>
                    `;
                }

                extraHtml += `
                    <details class="mt-2 text-muted">
                        <summary class="small cursor-pointer user-select-none text-muted" style="font-size: 0.72rem;">
                            <i class="fas fa-terminal me-1"></i> คำสั่ง SQL ที่ใช้สืบค้น (สำหรับ Admin)
                        </summary>
                        <div class="rounded-3 p-2 bg-dark text-light mt-1" style="font-size: 0.7rem;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-secondary" style="font-size: 0.65rem;">${(data.target_db || 'DB').toUpperCase()}</span>
                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" style="font-size: 0.65rem;" onclick="navigator.clipboard.writeText(this.closest('.rounded-3').querySelector('code').innerText); alert('คัดลอก SQL แล้ว');">
                                    Copy SQL
                                </button>
                            </div>
                            ${widgetErrorAlert}
                            <pre class="mb-0 font-monospace text-info" style="white-space: pre-wrap; font-size: 0.68rem;"><code>${escapeHtmlWidget(data.sql)}</code></pre>
                        </div>
                    </details>
                `;
            }
        } else if (data.mode === 'rag' && data.sources && data.sources.length > 0) {
            const badges = data.sources.map(src =>
                `<span class="badge bg-info-subtle text-info border px-2 py-1" style="font-size: 0.68rem;"><i class="fas fa-file-alt me-1"></i>${escapeHtmlWidget(src.title || 'เอกสาร')}</span>`
            ).join(' ');
            extraHtml += `<div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1">${badges}</div>`;
        }
        if (Array.isArray(data.web_sources) && data.web_sources.length > 0) {
            const links = data.web_sources.map((ws, i) => {
                const href = String(ws.url || '');
                if (/^https?:\/\//i.test(href)) {
                    return `<a href="${escapeHtmlWidget(href)}" target="_blank" rel="noopener noreferrer" class="small text-decoration-none text-truncate" style="font-size: 0.72rem;">[${i + 1}] ${escapeHtmlWidget(ws.title || href)}</a>`;
                }
                return `<span class="small text-muted text-truncate" style="font-size: 0.72rem;">[${i + 1}] ${escapeHtmlWidget(ws.title || '')}</span>`;
            }).join('');
            extraHtml += `<div class="mt-2 pt-2 border-top"><div class="small fw-bold text-muted mb-1" style="font-size: 0.7rem;"><i class="fas fa-globe me-1 text-primary"></i>แหล่งอ้างอิงจากเว็บ (ผ่าน Privacy Gate):</div><div class="d-flex flex-column gap-1">${links}</div></div>`;
        }

        appendWidgetMessage('assistant', reply, extraHtml);
    })
    .catch(err => {
        if (loading && loading.remove) loading.remove();
        appendWidgetMessage('assistant', 'ขออภัย เกิดข้อผิดพลาด: ' + (err.message || 'ไม่สามารถติดต่อ AI ได้'));
    });
}

// ระบบคลัง: คำถามแนะนำตามคลังที่เลือก
function renderWidgetWarehousePrompts() {
    const box = document.getElementById('widgetWarehousePrompts');
    if (!box || !window.DonkeyWarehouse) return;
    const code = window.DonkeyWarehouse.get();
    if (!code) {
        box.innerHTML = '<hr class="my-2 border-secondary-subtle opacity-25"><div class="small text-muted fw-bold" style="font-size: 0.75rem;">👇 เลือกคลังด้านล่างก่อน เพื่อดูคำถามแนะนำของคลังนั้น</div>';
        return;
    }
    const items = window.DonkeyWarehouse.prompts(code).map(qp =>
        `<button type="button" class="btn btn-sm btn-white border rounded-pill text-start py-2 px-3 shadow-xs widget-chip-btn" data-prompt="${escapeHtmlWidget(qp.prompt)}" data-mode="${escapeHtmlWidget(qp.mode || 'smart')}" onclick="sendWidgetQuickPrompt(this.dataset.prompt, this.dataset.mode)"><span class="me-2">${escapeHtmlWidget(qp.icon)}</span>${escapeHtmlWidget(qp.label)}</button>`
    ).join('');
    box.innerHTML = `<hr class="my-2 border-secondary-subtle opacity-25"><div class="small fw-bold text-muted mb-2" style="font-size: 0.75rem;"><span class="me-1">💡</span> คำถามแนะนำสำหรับ ${escapeHtmlWidget(window.DonkeyWarehouse.label(code))}:</div><div class="d-flex flex-column gap-2" id="widgetQuickChips">${items}</div>`;
}
document.addEventListener('donkey-warehouse-change', renderWidgetWarehousePrompts);

function sendWidgetQuickPrompt(text, mode = 'smart') {
    const input = document.getElementById('widgetMessageInput');
    if (input) {
        widgetNextMode = mode || 'smart';
        input.value = text;
        handleWidgetSubmit(new Event('submit'));
    }
}

function appendWidgetMessage(role, text, extraHtml = '', imagePreviews = []) {
    const container = document.getElementById('widgetChatContainer');
    if (!container) return;
    const div = document.createElement('div');

    if (role === 'user') {
        const imgs = (imagePreviews && imagePreviews.length)
            ? `<div class="d-flex flex-wrap gap-1 mb-1">${imagePreviews.map(s => `<img src="${s}" class="rounded-2 border border-white border-opacity-50" style="max-width: 110px; max-height: 90px; object-fit: cover;" alt="preview">`).join('')}</div>`
            : '';
        div.className = 'd-flex justify-content-end mb-3';
        div.innerHTML = `<div class="px-3 py-2 rounded-4 text-white shadow-sm" style="max-width: 82%; background: ${widgetAccentColor}; line-height: 1.45; word-break: break-word; white-space: pre-wrap; border-bottom-right-radius: 4px !important;">${imgs}${escapeHtmlWidget(text)}</div>`;
    } else {
        let formattedText = escapeHtmlWidget(text)
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>');

        if (!formattedText && !extraHtml) {
            formattedText = '<span class="text-muted small">ไม่พบข้อความตอบกลับ</span>';
        }

        div.className = 'd-flex justify-content-start mb-3 align-items-start';
        div.innerHTML = `
            <img src="${smartdataLogoUrl}" class="rounded-circle shadow-sm me-2 border bg-white flex-shrink-0" style="width: 28px; height: 28px; object-fit: cover; padding: 1px;" alt="ดองกี้">
            <div class="px-3 py-2 rounded-4 shadow-sm bg-white border text-dark" style="max-width: 88%; line-height: 1.45; word-break: break-word; border-top-left-radius: 4px !important;">
                <div style="white-space: pre-wrap;">${formattedText}</div>
                ${extraHtml}
            </div>
        `;
    }

    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function appendWidgetLoading() {
    const container = document.getElementById('widgetChatContainer');
    if (!container) return null;
    const div = document.createElement('div');
    div.className = 'd-flex justify-content-start mb-3 align-items-start';
    div.innerHTML = `
        <img src="${smartdataLogoUrl}" class="rounded-circle shadow-sm me-2 border bg-white flex-shrink-0 fa-spin" style="width: 28px; height: 28px; object-fit: cover; padding: 1px;" alt="ดองกี้">
        <div class="px-3 py-2 rounded-4 shadow-sm bg-white border text-muted small d-flex align-items-center">
            กำลังประมวลผล...
        </div>
    `;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
    return div;
}

function escapeHtmlWidget(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

window.toggleCopilotWidget = toggleCopilotWidget;
window.clearWidgetChat = clearWidgetChat;
window.resetWidgetConversation = resetWidgetConversation;
window.handleWidgetSubmit = handleWidgetSubmit;
window.sendWidgetQuickPrompt = sendWidgetQuickPrompt;
</script>
