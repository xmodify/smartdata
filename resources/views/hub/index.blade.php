@extends('layouts.hub')

@section('title', 'SmartData | หน้าหลักแอปพลิเคชัน')

@php
    $allModules = collect();
    foreach ($groupedModules as $gCode => $gData) {
        foreach ($gData['modules'] as $m) {
            $allModules->push($m);
        }
    }
@endphp

@section('content')
<div class="container-lg px-3 px-md-4 py-4 py-md-5 my-auto">
    <div class="launcher-stage mx-auto">

        <!-- Brand & Compact Greeting + Search -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center gap-2 mb-2">
                <img src="{{ asset('images/logo.png') }}" alt="SmartData" class="launcher-logo">
                <span class="fw-bolder fs-4 text-primary">SmartData</span>
            </div>
            <p class="text-muted small mb-3 fw-semibold">สวัสดี, {{ auth()->user()->name }}</p>

            <div class="launcher-search mx-auto position-relative">
                <i class="fas fa-search launcher-search-icon"></i>
                <input type="text"
                       id="hubQuickSearch"
                       class="form-control launcher-search-input"
                       placeholder="ค้นหาแอป หรือเมนู เช่น เภสัช, เงินเดือน, ยืม-คืน, IPD..."
                       autocomplete="off">
                <button type="button" class="launcher-search-clear d-none" id="hubSearchClear" aria-label="ล้างคำค้นหา">
                    <i class="fas fa-times-circle"></i>
                </button>
                <div id="hubSearchResults" class="launcher-search-dropdown shadow-lg d-none text-start"></div>
            </div>
        </div>

        <!-- Smartphone / Launchpad App Icon Grid -->
        <div class="app-launcher-grid" id="appLauncherGrid">
            @foreach($allModules as $mod)
                @php
                    $appLabel = $mod->short_name ?: $mod->name;
                @endphp
                <a href="{{ $mod->resolved_entry_url }}"
                   class="app-tile"
                   data-group="{{ $mod->group_code }}"
                   title="{{ $mod->name }} — {{ $mod->description }}">
                    <div class="app-squircle" style="--app-color: {{ $mod->color }};">
                        <i class="{{ $mod->icon }}"></i>
                        <span class="app-gloss"></span>
                    </div>
                    <span class="app-name">{{ $appLabel }}</span>
                </a>
            @endforeach

            <!-- Account & Settings App Icon (replaces top navbar user menu) -->
            <button type="button"
                    class="app-tile border-0 bg-transparent"
                    data-group="account"
                    data-bs-toggle="modal"
                    data-bs-target="#accountSettingsModal"
                    title="บัญชีผู้ใช้ เปลี่ยนรหัสผ่าน และออกจากระบบ">
                <div class="app-squircle" style="--app-color: #64748b;">
                    <i class="fas fa-gear"></i>
                    <span class="app-gloss"></span>
                </div>
                <span class="app-name">ตั้งค่าบัญชี</span>
            </button>
        </div>

        @if($allModules->isEmpty())
            <p class="text-center text-muted small mt-3 mb-0">
                ยังไม่ได้รับสิทธิ์เข้าใช้งานโมดูลงาน กรุณาติดต่อผู้ดูแลระบบเพื่อกำหนดสิทธิ์ให้บัญชีของคุณ
            </p>
        @endif

    </div>
</div>

<!-- Account & Settings Modal -->
<div class="modal fade" id="accountSettingsModal" tabindex="-1" aria-labelledby="accountSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 22px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle text-white shadow-sm"
                     style="width: 64px; height: 64px; background: linear-gradient(135deg, #003d80, #0ea5e9); font-size: 1.65rem;">
                    <i class="fas fa-user"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ auth()->user()->name }}</h6>
                <div class="text-muted small mb-3"><code>{{ auth()->user()->username }}</code></div>

                <div class="d-grid gap-2">
                    <button type="button"
                            class="btn btn-light border rounded-pill py-2 fw-bold text-dark"
                            id="openChangePasswordFromSettings">
                        <i class="fas fa-key text-warning me-2"></i>เปลี่ยนรหัสผ่าน
                    </button>
                    <button type="button"
                            class="btn btn-outline-danger rounded-pill py-2 fw-bold"
                            onclick="document.getElementById('hub-logout-form').submit();">
                        <i class="fas fa-sign-out-alt me-2"></i>ออกจากระบบ
                    </button>
                    <button type="button" class="btn btn-link text-muted small text-decoration-none mt-1" data-bs-dismiss="modal">
                        ปิดหน้าต่าง
                    </button>
                </div>

                <form id="hub-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .launcher-stage {
        max-width: 840px;
        width: 100%;
    }

    .launcher-logo {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: contain;
        background: #ffffff;
        padding: 2px;
        box-shadow: 0 3px 10px rgba(2, 104, 199, 0.18);
    }

    /* ─── Pill Search Box ─────────────────────────────── */
    .launcher-search {
        max-width: 460px;
        width: 100%;
    }

    .launcher-search-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.9rem;
        pointer-events: none;
    }

    .launcher-search-input {
        height: 46px;
        border-radius: 999px;
        padding-left: 44px;
        padding-right: 40px;
        border: 1px solid rgba(203, 213, 225, 0.9);
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        font-size: 0.9rem;
        transition: all 0.2s ease;
    }

    .launcher-search-input:focus {
        border-color: #0ea5e9;
        background: #ffffff;
        box-shadow: 0 6px 24px rgba(2, 104, 199, 0.14);
    }

    .launcher-search-clear {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #94a3b8;
        padding: 4px;
        cursor: pointer;
    }

    .launcher-search-clear:hover {
        color: #475569;
    }

    .launcher-search-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        max-height: 340px;
        overflow-y: auto;
        z-index: 1050;
        padding: 0.45rem;
    }

    .hub-search-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.58rem 0.8rem;
        border-radius: 12px;
        text-decoration: none;
        color: #1e293b;
        transition: background 0.15s ease;
    }

    .hub-search-item:hover {
        background: #f1f5f9;
        color: #0268c7;
    }

    /* ─── Smartphone / Launchpad App Grid ─────────────── */
    .app-launcher-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 1.65rem 1.2rem;
        justify-items: center;
        padding: 1rem 0.5rem;
    }

    .app-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        width: 100%;
        max-width: 132px;
        padding: 0.65rem 0.4rem;
        border-radius: 20px;
        cursor: pointer;
        transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s ease;
        -webkit-tap-highlight-color: transparent;
    }

    .app-tile:hover {
        transform: translateY(-6px) scale(1.04);
        background: rgba(255, 255, 255, 0.65);
    }

    .app-tile:active {
        transform: scale(0.94);
    }

    .app-squircle {
        width: 78px;
        height: 78px;
        border-radius: 22px;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 2rem;
        background: linear-gradient(
            145deg,
            color-mix(in srgb, var(--app-color) 82%, #ffffff) 0%,
            var(--app-color) 52%,
            color-mix(in srgb, var(--app-color) 78%, #0f172a) 100%
        );
        box-shadow:
            0 10px 22px color-mix(in srgb, var(--app-color) 32%, transparent),
            inset 0 1px 1px rgba(255, 255, 255, 0.45);
        margin-bottom: 0.65rem;
        transition: box-shadow 0.22s ease;
    }

    .app-tile:hover .app-squircle {
        box-shadow:
            0 16px 30px color-mix(in srgb, var(--app-color) 42%, transparent),
            inset 0 1px 1px rgba(255, 255, 255, 0.55);
    }

    .app-gloss {
        position: absolute;
        top: -28%;
        left: -20%;
        width: 140%;
        height: 60%;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.30) 0%, rgba(255, 255, 255, 0) 100%);
        border-radius: 50%;
        pointer-events: none;
    }

    .app-name {
        font-size: 0.86rem;
        font-weight: 700;
        color: #1e293b;
        text-align: center;
        line-height: 1.3;
        word-break: keep-all;
    }

    /* Tablet / iPad */
    @media (max-width: 1024px) {
        .launcher-stage {
            max-width: 720px;
        }
        .app-launcher-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1.4rem 0.9rem;
        }
    }

    /* Smartphone: Native 3-column home screen */
    @media (max-width: 575.98px) {
        .launcher-search-input {
            height: 44px;
            font-size: 16px; /* Prevent iOS Safari zoom on input focus */
        }

        .app-launcher-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem 0.45rem;
            padding: 0.5rem 0;
        }

        .app-tile {
            padding: 0.5rem 0.25rem;
        }

        .app-squircle {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            font-size: 1.6rem;
            margin-bottom: 0.48rem;
        }

        .app-name {
            font-size: 0.78rem;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Switch smoothly from Account Settings Modal -> Change Password Modal
        document.getElementById('openChangePasswordFromSettings')?.addEventListener('click', function () {
            const accModalEl = document.getElementById('accountSettingsModal');
            const pwModalEl = document.getElementById('changePasswordModal');
            const accModal = bootstrap.Modal.getInstance(accModalEl);
            if (accModal) accModal.hide();
            setTimeout(() => {
                new bootstrap.Modal(pwModalEl).show();
            }, 220);
        });

        // Instant Quick Search across accessible sub-modules
        const searchData = @json($searchItems);
        const input = document.getElementById('hubQuickSearch');
        const clearBtn = document.getElementById('hubSearchClear');
        const resultsBox = document.getElementById('hubSearchResults');

        function renderResults(query) {
            const q = query.trim().toLowerCase();
            if (!q) {
                resultsBox.classList.add('d-none');
                clearBtn.classList.add('d-none');
                return;
            }
            clearBtn.classList.remove('d-none');

            const matches = searchData.filter(item =>
                item.name.toLowerCase().includes(q) ||
                item.module_name.toLowerCase().includes(q) ||
                (item.group_label && item.group_label.toLowerCase().includes(q))
            ).slice(0, 12);

            if (matches.length === 0) {
                resultsBox.innerHTML = '<div class="p-3 text-center text-muted small"><i class="fas fa-search me-1"></i>ไม่พบเมนูที่ตรงกับ "' + q.replace(/</g, '&lt;') + '"</div>';
            } else {
                resultsBox.innerHTML = matches.map(item => `
                    <a href="${item.url}" ${item.open_new_tab ? 'target="_blank" rel="noopener"' : ''} class="hub-search-item">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 34px; height: 34px; background: ${item.color}18; color: ${item.color};">
                            <i class="${item.icon}"></i>
                        </span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold small text-truncate">${item.name}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">${item.module_name}${item.group_label ? ' &bull; ' + item.group_label : ''}</div>
                        </div>
                        <i class="fas fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                    </a>
                `).join('');
            }
            resultsBox.classList.remove('d-none');
        }

        input?.addEventListener('input', e => renderResults(e.target.value));
        input?.addEventListener('focus', e => { if (e.target.value.trim()) renderResults(e.target.value); });
        clearBtn?.addEventListener('click', () => {
            input.value = '';
            renderResults('');
            input.focus();
        });

        document.addEventListener('click', e => {
            if (!e.target.closest('.launcher-search')) {
                resultsBox?.classList.add('d-none');
            }
        });
    });
</script>
@endpush
