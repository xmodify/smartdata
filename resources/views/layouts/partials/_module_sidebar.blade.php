@php
    $moduleAccent = $currentModule?->color ?? ($agentConfig['accent'] ?? '#0268c7');
    $moduleTitle = ($currentModule?->short_name ?: $currentModule?->name) ?? ($agentConfig['short_name'] ?? 'SmartData');
    $sidebarGroups = [];
    if ($currentModule && isset($currentModule->activeSubModules)) {
        foreach ($currentModule->activeSubModules as $sub) {
            // null = ใช้หัวข้อ "เมนูหลัก", สตริงว่าง = ไม่แสดงหัวข้อกลุ่ม
            $grp = $sub->group_label ?? 'เมนูหลัก';
            $sidebarGroups[$grp][] = $sub;
        }
    }

    // Distinct vibrant semantic colors per sub-module icon
    $iconColors = [
        // HOSxP
        'hosxp.overview'        => '#0268c7',
        'hosxp.stats'           => '#2563eb',
        'hosxp.refer'           => '#059669',
        'hosxp.death'           => '#64748b',
        'hosxp.opd'             => '#3b82f6',
        'hosxp.ipd'             => '#10b981',
        'hosxp.er'              => '#dc2626',
        'hosxp.icu'             => '#e11d48',
        'hosxp.lr'              => '#ec4899',
        'hosxp.operation'       => '#db2777',
        'hosxp.phar'            => '#d97706',
        'hosxp.lab'             => '#0891b2',
        'hosxp.ct_scan'         => '#0284c7',
        'hosxp.dent'            => '#6366f1',
        'hosxp.physic'          => '#ea580c',
        'hosxp.hmed'            => '#16a34a',
        'hosxp.ncd'             => '#f59e0b',
        'hosxp.pcu'             => '#14b8a6',
        'hosxp.diagnosis.opd'   => '#3b82f6',
        'hosxp.diagnosis.ipd'   => '#10b981',
        'hosxp.diagnosis.refer' => '#ef4444',
        'hosxp.diagnosis.ic'    => '#7c3aed',
        'hosxp.setting'         => '#475569',

        // HR, Warehouse, Asset, Incident
        'backoffice.hrd'                => '#059669',
        'backoffice.hrd.checkin'        => '#0891b2',
        'backoffice.salary'             => '#16a34a',
        'backoffice.warehouse'          => '#ea580c',
        'backoffice.asset'              => '#4f46e5',
        'backoffice.incident'           => '#dc2626',
        'backoffice.incident.med_error' => '#ea580c',
        'backoffice.incident.nrls'      => '#2563eb',
        'backoffice.incident.nrls_dataset' => '#0891b2',
        'backoffice.incident.nrls_edit' => '#d97706',
        'backoffice.incident.rca'       => '#7c3aed',

        // Dashboards
        'dashboard.overview'     => '#7c3aed',
        'dashboard.ipd_wait_dch' => '#dc2626',
        'dashboard.oapp'         => '#2563eb',
        'dashboard.backup_hosxp' => '#059669',

        // Operations CRUD
        'skpcard.index'   => '#d97706',
        'lend.index'      => '#0284c7',
        'lend.settings'   => '#6366f1',
        'complain.index'  => '#0d9488',
        'complain.qrcode' => '#2563eb',
        'moph_alert.hrd'     => '#16a34a',
        'moph_alert.history' => '#2563eb',
        'mra.opd'         => '#3b82f6',
        'mra.ipd'         => '#e11d48',

        // Admin
        'admin.dashboard'    => '#0268c7',
        'admin.users'        => '#059669',
        'admin.system'       => '#0891b2',
        'admin.monitor'      => '#dc2626',
        'admin.ai_settings'  => '#7c3aed',
        'admin.ai_knowledge' => '#ea580c',
        'admin.licenses'     => '#d97706',
    ];
@endphp

<aside id="sd-sidebar" aria-label="Module Navigation">
    <!-- Brand Header -->
    <div class="sd-sidebar-header">
        <a href="{{ route('dashboard') }}" class="sd-brand-link" title="กลับหน้าหลักเลือกโมดูล">
            <img src="{{ asset('images/logo.png') }}" alt="SmartData Logo" class="sd-brand-logo">
            <div class="sd-brand-text">
                <span class="sd-brand-title">SmartData</span>
                <span class="sd-brand-module">{{ $moduleTitle }}</span>
            </div>
        </a>
        <button type="button" class="btn btn-link text-white p-1 d-lg-none sd-sidebar-close" id="sdSidebarClose" aria-label="ปิดเมนู">
            <i class="fas fa-times fa-lg"></i>
        </button>
    </div>

    <!-- Back to Hub Quick Action -->
    <div class="sd-sidebar-hub-bar">
        <a href="{{ route('dashboard') }}" class="sd-hub-back-btn">
            <i class="fas fa-th-large text-primary"></i>
            <span>หน้าหลักเลือกโมดูล (Hub)</span>
        </a>
    </div>

    <!-- Module Sub-menus -->
    <nav class="sd-sidebar-nav">
        @if(empty($sidebarGroups))
            <div class="px-3 py-4 text-center text-muted small">
                <i class="fas fa-compass fa-2x mb-2 opacity-25"></i>
                <div>เลือกโมดูลจากหน้าหลัก</div>
            </div>
        @else
            @foreach($sidebarGroups as $groupLabel => $items)
                @if((string) $groupLabel !== '')
                    <div class="sd-nav-group-label">{{ $groupLabel }}</div>
                @endif
                @foreach($items as $sub)
                    @php
                        $isActive = $sub->isCurrentActive();
                        $url = $sub->getUrl();
                        $itemColor = $iconColors[$sub->code] ?? $moduleAccent;
                    @endphp
                    <a href="{{ $url }}"
                       @if($sub->open_new_tab) target="_blank" rel="noopener" @endif
                       class="sd-nav-item {{ $isActive ? 'active' : '' }}"
                       style="--item-color: {{ $itemColor }};">
                        <span class="sd-nav-icon-chip"
                              style="background: {{ $isActive ? $itemColor : ($itemColor . '18') }}; color: {{ $isActive ? '#ffffff' : $itemColor }};">
                            <i class="{{ $sub->icon }}"></i>
                        </span>
                        <span class="sd-nav-label">{{ $sub->name }}</span>
                        @if($sub->code === 'hosxp.overview')
                            <span class="sd-live-badge ms-1">
                                <span class="sd-live-dot"></span>LIVE
                            </span>
                        @elseif($sub->open_new_tab)
                            <i class="fas fa-arrow-up-right-from-square ms-auto sd-ext-icon"></i>
                        @endif
                    </a>
                @endforeach
            @endforeach
        @endif
    </nav>

    <!-- Footer Version -->
    <div class="sd-sidebar-footer">
        <div class="small text-muted fw-semibold">SmartData Platform</div>
        <div class="sd-version-tag">V. 69-12-02</div>
    </div>
</aside>
