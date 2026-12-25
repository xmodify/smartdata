@extends('layouts.admin')

@section('title', 'Server Monitor - SmartData')

@push('styles')
<style>
    .srv-shell { overflow-x: clip; }
    .srv-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
    .srv-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .srv-kpi-val { font-size: 1.6rem; font-weight: 800; line-height: 1.15; }
    .srv-tabs {
        display: flex;
        gap: 0.45rem;
        overflow-x: auto;
        scrollbar-width: none;
        padding-bottom: 4px;
    }
    .srv-tabs::-webkit-scrollbar { display: none; }
    .srv-tabs .nav-link {
        white-space: nowrap;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.88rem;
        color: #475569;
        padding: 0.55rem 1rem;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .srv-tabs .nav-link.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }
    .srv-group-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 16px;
        padding: 1rem;
    }
    .srv-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem;
        height: 100%;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .srv-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08);
    }
    .srv-card.status-critical, .srv-card.status-offline { border-left: 4px solid #dc2626; }
    .srv-card.status-warning { border-left: 4px solid #d97706; }
    .srv-card.status-online { border-left: 4px solid #16a34a; }
    .srv-card.status-pending { border-left: 4px solid #64748b; }
    .srv-meter { height: 7px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
    .srv-meter-bar { height: 100%; border-radius: 99px; transition: width 0.3s ease; }
    .srv-svc-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.22rem 0.55rem;
        border-radius: 99px;
        border: 1px solid transparent;
    }
    .srv-code {
        background: #0f172a;
        color: #38bdf8;
        border-radius: 10px;
        padding: 0.85rem 1rem;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.8rem;
        white-space: pre-wrap;
        word-break: break-all;
    }
    @media (max-width: 767.98px) {
        .srv-shell .form-control,
        .srv-shell .form-select,
        .srv-shell textarea { font-size: 16px; }
    }
</style>
@endpush

@section('content')
@php
    $statusBadge = function (string $status) {
        return match ($status) {
            'online' => ['bg-success-subtle text-success border-success-subtle', 'fa-circle-check', 'Online'],
            'warning' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'fa-triangle-exclamation', 'Warning'],
            'critical' => ['bg-danger-subtle text-danger border-danger-subtle', 'fa-circle-exclamation', 'Critical'],
            'offline' => ['bg-dark text-white border-dark', 'fa-power-off', 'Offline'],
            default => ['bg-secondary-subtle text-secondary border-secondary-subtle', 'fa-clock', 'รอส่งข้อมูล'],
        };
    };
    $barColor = fn (float $v) => $v >= 90 ? '#dc2626' : ($v >= 75 ? '#d97706' : '#16a34a');
@endphp

<div class="container-fluid px-3 px-md-4 py-3 srv-shell">
    {{-- Header --}}
    <div class="srv-hero p-3 p-md-4 mb-3">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h4 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2 flex-wrap">
                    <span class="rounded-3 bg-dark text-white d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                        <i class="fas fa-server"></i>
                    </span>
                    <span>Server Monitor</span>
                </h4>
                <div class="text-muted small">
                    ติดตาม Hardware, Services (Apache / MariaDB / PHP-FPM / Go AI / firewalld / fail2ban), SSL และเหตุการณ์ความปลอดภัยแบบหลายเครื่อง
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.servers.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-rotate me-1"></i>รีเฟรช
                </a>
                @if($isSuperAdmin)
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#agentDownloadModal">
                        <i class="fas fa-tools me-1"></i>จัดการ / อัปเดต Agent
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#testAlertModal">
                        <i class="fas fa-paper-plane me-1"></i>ทดสอบ MOPH Alert
                    </button>
                    <button type="button" class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#hostModal" id="btnOpenAddHost">
                        <i class="fas fa-plus me-1"></i>เพิ่มเครื่อง Server
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="srv-kpi">
                <div class="text-muted small mb-1">เครื่องทั้งหมด</div>
                <div class="srv-kpi-val text-dark">{{ $summary['total'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="srv-kpi">
                <div class="text-muted small mb-1">Online ปกติ</div>
                <div class="srv-kpi-val text-success">{{ $summary['online'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="srv-kpi">
                <div class="text-muted small mb-1">Warning</div>
                <div class="srv-kpi-val text-warning">{{ $summary['warning'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="srv-kpi">
                <div class="text-muted small mb-1">Critical / Offline</div>
                <div class="srv-kpi-val text-danger">{{ $summary['critical'] + $summary['offline'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="srv-kpi">
                <div class="text-muted small mb-1">Alert เปิดอยู่</div>
                <div class="srv-kpi-val {{ $summary['open_alerts'] > 0 ? 'text-danger' : 'text-secondary' }}">{{ $summary['open_alerts'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="srv-kpi">
                <div class="text-muted small mb-1">เหตุความปลอดภัยวันนี้</div>
                <div class="srv-kpi-val text-primary">{{ number_format($summary['sec_today']) }}</div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <ul class="nav srv-tabs mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-overview" type="button">
                <i class="fas fa-grip me-1"></i>ภาพรวมเครื่อง ({{ $hosts->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-security" type="button">
                <i class="fas fa-shield-halved me-1"></i>ความปลอดภัย ({{ $securityEvents->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-alerts" type="button">
                <i class="fas fa-bell me-1"></i>ประวัติแจ้งเตือน
                @if($summary['open_alerts'] > 0)
                    <span class="badge bg-danger ms-1">{{ $summary['open_alerts'] }}</span>
                @endif
            </button>
        </li>
        @if($isSuperAdmin)
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-settings" type="button">
                    <i class="fas fa-sliders me-1"></i>ตั้งค่าแจ้งเตือน
                </button>
            </li>
        @endif
    </ul>

    <div class="tab-content">
        {{-- TAB 1: OVERVIEW --}}
        <div class="tab-pane fade show active" id="tab-overview">
            @if($hosts->isEmpty())
                <div class="srv-card text-center py-5">
                    <i class="fas fa-server fa-3x text-secondary opacity-50 mb-3"></i>
                    <h5 class="fw-bold text-dark">ยังไม่มีเครื่อง Server ในระบบ</h5>
                    <p class="text-muted small mb-3">
                        เริ่มต้นเฟส 1 ด้วยการเพิ่ม VM Production SmartData (AlmaLinux) เพื่อรับ Token และคำสั่งติดตั้ง Go Agent
                    </p>
                    @if($isSuperAdmin)
                        <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#hostModal">
                            <i class="fas fa-plus me-1"></i>เพิ่ม VM SmartData เครื่องแรก
                        </button>
                    @else
                        <div class="text-muted small">กรุณาติดต่อผู้ดูแลโปรแกรมเพื่อเพิ่มเครื่อง Server</div>
                    @endif
                </div>
            @else
                {{-- Parent-Child Groups (เผื่อเชื่อม ESXi Host ในเฟส 2) --}}
                @foreach($parentHosts as $parent)
                    @php [$pCls, $pIcon, $pLabel] = $statusBadge($parent->status); @endphp
                    <div class="srv-group-box mb-3">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold text-dark"><i class="fas fa-cubes me-1 text-primary"></i>{{ $parent->name }}</span>
                                    <span class="badge border {{ $pCls }}"><i class="fas {{ $pIcon }} me-1"></i>{{ $pLabel }}</span>
                                    @if($parent->ip_address)
                                        <span class="badge bg-light text-dark border">{{ $parent->ip_address }}</span>
                                    @endif
                                </div>
                                <div class="small text-muted">{{ $parent->os_name ?: strtoupper($parent->host_kind) }} · Uptime {{ $parent->uptimeLabel() }}</div>
                            </div>
                            <a href="{{ route('admin.servers.show', $parent) }}" class="btn btn-outline-dark btn-sm">ดูรายละเอียดเครื่องแม่</a>
                        </div>
                        <div class="row g-3">
                            @foreach($parent->children as $h)
                                <div class="col-12 col-md-6 col-xl-4">
                                    @include('admin.servers._host_card', ['h' => $h, 'statusBadge' => $statusBadge, 'barColor' => $barColor])
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Standalone Hosts / VMs --}}
                @if($standaloneHosts->isNotEmpty())
                    <div class="row g-3">
                        @foreach($standaloneHosts as $h)
                            <div class="col-12 col-md-6 col-xl-4">
                                @include('admin.servers._host_card', ['h' => $h, 'statusBadge' => $statusBadge, 'barColor' => $barColor])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>

        {{-- TAB 2: SECURITY EVENTS --}}
        <div class="tab-pane fade" id="tab-security">
            <div class="row g-3">
                <div class="col-12 col-xl-8">
                    <div class="srv-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                            <h6 class="fw-bold mb-0"><i class="fas fa-user-secret text-danger me-1"></i>เหตุการณ์ความปลอดภัย / การพยายามเจาะระบบ</h6>
                            <form method="get" action="{{ route('admin.servers.index') }}" class="d-flex flex-wrap gap-2">
                                <select name="sec_host_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                    <option value="">ทุกเครื่อง</option>
                                    @foreach($hosts as $h)
                                        <option value="{{ $h->id }}" @selected(request('sec_host_id') == $h->id)>{{ $h->name }}</option>
                                    @endforeach
                                </select>
                                <select name="sec_severity" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                    <option value="">ทุกระดับ</option>
                                    <option value="critical" @selected(request('sec_severity') === 'critical')>Critical</option>
                                    <option value="high" @selected(request('sec_severity') === 'high')>High</option>
                                    <option value="warning" @selected(request('sec_severity') === 'warning')>Warning</option>
                                    <option value="info" @selected(request('sec_severity') === 'info')>Info</option>
                                </select>
                            </form>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle w-100" id="tblSecurity">
                                <thead>
                                    <tr>
                                        <th>ล่าสุด</th>
                                        <th>เครื่อง</th>
                                        <th>ระดับ</th>
                                        <th>ประเภท</th>
                                        <th>IP ต้นทาง</th>
                                        <th>รายละเอียด</th>
                                        <th class="text-end">จำนวน</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($securityEvents as $evt)
                                        @php
                                            $sCls = match($evt->severity) {
                                                'critical' => 'bg-danger text-white',
                                                'high' => 'bg-danger-subtle text-danger',
                                                'warning' => 'bg-warning-subtle text-warning-emphasis',
                                                default => 'bg-secondary-subtle text-secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td data-order="{{ $evt->last_seen_at?->format('Y-m-d H:i:s') }}" class="small text-nowrap">
                                                {{ $evt->last_seen_at ? DateThai($evt->last_seen_at->format('Y-m-d H:i:s')) : '-' }}
                                            </td>
                                            <td class="small fw-semibold">{{ $evt->host?->name ?? '-' }}</td>
                                            <td><span class="badge {{ $sCls }}">{{ strtoupper($evt->severity) }}</span></td>
                                            <td class="small">{{ \App\Models\ServerSecurityEvent::eventTypeLabel($evt->event_type) }}</td>
                                            <td class="small font-monospace">{{ $evt->source_ip ?: '-' }}</td>
                                            <td class="small">{{ $evt->summary }}</td>
                                            <td class="text-end fw-bold">{{ number_format($evt->hit_count) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="srv-card">
                        <h6 class="fw-bold mb-3"><i class="fas fa-ban text-warning me-1"></i>Top IP ที่พยายามเข้าถึง (7 วันล่าสุด)</h6>
                        @if($topIps->isEmpty())
                            <div class="text-muted small py-3 text-center">ยังไม่พบความพยายามสุ่มรหัสหรือแบน IP</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>IP ต้นทาง</th>
                                            <th class="text-end">ครั้ง</th>
                                            <th>ล่าสุด</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($topIps as $ip)
                                            <tr>
                                                <td class="font-monospace small">{{ $ip->source_ip }}</td>
                                                <td class="text-end fw-bold text-danger">{{ number_format($ip->hits) }}</td>
                                                <td class="small">{{ DateThai($ip->last_seen) }}</td>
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

        {{-- TAB 3: ALERTS --}}
        <div class="tab-pane fade" id="tab-alerts">
            <div class="srv-card">
                <h6 class="fw-bold mb-3"><i class="fas fa-bell text-primary me-1"></i>ประวัติการแจ้งเตือนทั้งหมด</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="tblAlerts">
                        <thead>
                            <tr>
                                <th>เวลาล่าสุด</th>
                                <th>เครื่อง</th>
                                <th>ระดับ</th>
                                <th>เรื่อง</th>
                                <th>สถานะ</th>
                                <th>MOPH Alert</th>
                                <th class="text-end">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($alerts as $al)
                                @php
                                    $sevCls = match($al->severity) {
                                        'critical' => 'bg-danger text-white',
                                        'high' => 'bg-danger-subtle text-danger',
                                        default => 'bg-warning-subtle text-warning-emphasis',
                                    };
                                    $stCls = match($al->status) {
                                        'open' => 'bg-danger-subtle text-danger',
                                        'acknowledged' => 'bg-info-subtle text-info-emphasis',
                                        default => 'bg-success-subtle text-success',
                                    };
                                    $stLabel = match($al->status) {
                                        'open' => 'เปิดอยู่',
                                        'acknowledged' => 'รับทราบแล้ว',
                                        default => 'กลับมาปกติ',
                                    };
                                @endphp
                                <tr>
                                    <td data-order="{{ $al->last_triggered_at?->format('Y-m-d H:i:s') }}" class="small text-nowrap">
                                        {{ $al->last_triggered_at ? DateThai($al->last_triggered_at->format('Y-m-d H:i:s')) : '-' }}
                                    </td>
                                    <td class="small fw-semibold">{{ $al->host?->name ?? '-' }}</td>
                                    <td><span class="badge {{ $sevCls }}">{{ strtoupper($al->severity) }}</span></td>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $al->title }}</div>
                                        <div class="text-muted">{{ $al->message }}</div>
                                        @if($al->ack_note)
                                            <div class="text-info small mt-1"><i class="fas fa-comment-dots me-1"></i>{{ $al->ack_note }} ({{ $al->acknowledger?->name }})</div>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $stCls }}">{{ $stLabel }}</span></td>
                                    <td class="small">
                                        @if($al->moph_sent_ok)
                                            <span class="text-success"><i class="fas fa-check-circle me-1"></i>ส่งแล้ว ({{ $al->notify_count }})</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($al->status === 'open')
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-ack-alert" data-url="{{ route('admin.servers.alerts.ack', $al) }}">
                                                รับทราบ
                                            </button>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 4: SETTINGS (เฉพาะผู้ดูแลโปรแกรม) --}}
        @if($isSuperAdmin)
        <div class="tab-pane fade" id="tab-settings">
            <div class="srv-card">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h6 class="fw-bold mb-0"><i class="fas fa-cogs me-1"></i>เกณฑ์แจ้งเตือน & MOPH Alert</h6>
                    <span class="small text-muted">
                        ผู้รับปัจจุบัน:
                        <span class="badge bg-dark">ผู้ดูแลโปรแกรม {{ $recipientSummary['super_admin_count'] }}</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">ผู้ดูแลระบบ {{ $recipientSummary['admin_count'] }}</span>
                    </span>
                </div>

                <form id="frmServerSettings">
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">Offline หลัง (นาที)</label>
                            <input type="number" class="form-control form-control-sm" name="offline_minutes" value="{{ $settings['offline_minutes'] }}" min="1" max="60">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">Sustained (รอบติดกัน)</label>
                            <input type="number" class="form-control form-control-sm" name="sustained_checks" value="{{ $settings['sustained_checks'] }}" min="1" max="15">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">Cooldown ส่งซ้ำ (นาที)</label>
                            <input type="number" class="form-control form-control-sm" name="cooldown_minutes" value="{{ $settings['cooldown_minutes'] }}" min="5" max="1440">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">SSH Fail Warn / ชม.</label>
                            <input type="number" class="form-control form-control-sm" name="ssh_fail_warn" value="{{ $settings['ssh_fail_warn'] }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">SSH Fail Crit / ชม.</label>
                            <input type="number" class="form-control form-control-sm" name="ssh_fail_crit" value="{{ $settings['ssh_fail_crit'] }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">เก็บ Snapshot ตอนผิดปกติ (วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="retention_days" value="{{ $settings['retention_days'] }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">เก็บสถิติรายชั่วโมง (วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="hourly_retention_days" min="30" max="1095" value="{{ $settings['hourly_retention_days'] }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">เก็บสถิติรายวัน/Disk (วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="daily_retention_days" min="90" max="3650" value="{{ $settings['daily_retention_days'] }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">Disk ใกล้เต็ม Warn (เหลือ &lt; วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="disk_forecast_warn_days" min="1" max="180" value="{{ $settings['disk_forecast_warn_days'] }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label small fw-semibold">Disk ใกล้เต็ม Crit (เหลือ &lt; วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="disk_forecast_crit_days" min="1" max="60" value="{{ $settings['disk_forecast_crit_days'] }}">
                        </div>

                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">CPU Warn (%)</label>
                            <input type="number" class="form-control form-control-sm" name="cpu_warn" value="{{ $settings['cpu_warn'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">CPU Crit (%)</label>
                            <input type="number" class="form-control form-control-sm" name="cpu_crit" value="{{ $settings['cpu_crit'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">RAM Warn (%)</label>
                            <input type="number" class="form-control form-control-sm" name="mem_warn" value="{{ $settings['mem_warn'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">RAM Crit (%)</label>
                            <input type="number" class="form-control form-control-sm" name="mem_crit" value="{{ $settings['mem_crit'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">Disk Warn (%)</label>
                            <input type="number" class="form-control form-control-sm" name="disk_warn" value="{{ $settings['disk_warn'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">Disk Crit (%)</label>
                            <input type="number" class="form-control form-control-sm" name="disk_crit" value="{{ $settings['disk_crit'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">SSL Warn (วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="ssl_warn_days" value="{{ $settings['ssl_warn_days'] }}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold">SSL Crit (วัน)</label>
                            <input type="number" class="form-control form-control-sm" name="ssl_crit_days" value="{{ $settings['ssl_crit_days'] }}">
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="tgCrit" name="notify_critical" value="1" @checked($settings['notify_critical'] === 'Y')>
                                <label class="form-check-label small" for="tgCrit">ส่ง MOPH Alert: Critical / Offline / Service หยุด</label>
                            </div>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="tgSec" name="notify_security_high" value="1" @checked($settings['notify_security_high'] === 'Y')>
                                <label class="form-check-label small" for="tgSec">ส่ง MOPH Alert: Security ระดับ High / Critical</label>
                            </div>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="tgWarn" name="notify_warning" value="1" @checked($settings['notify_warning'] === 'Y')>
                                <label class="form-check-label small" for="tgWarn">ส่ง MOPH Alert: Warning ด้วย (ค่าเริ่มต้นแสดงบนเว็บ)</label>
                            </div>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="tgRec" name="notify_recovery" value="1" @checked($settings['notify_recovery'] === 'Y')>
                                <label class="form-check-label small" for="tgRec">แจ้งเตือนเมื่อกลับมาปกติ (Recovery)</label>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="tgAdm" name="notify_admins" value="1" @checked($settings['notify_admins'] === 'Y')>
                                <label class="form-check-label small" for="tgAdm">ส่งเข้า CID ผู้ดูแลระบบ</label>
                            </div>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="tgSup" name="notify_super_admin" value="1" @checked($settings['notify_super_admin'] === 'Y')>
                                <label class="form-check-label small" for="tgSup">ส่งเข้า CID ผู้ดูแลโปรแกรม</label>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                @foreach($recipientSummary['names'] as $person)
                                    <span class="badge bg-light text-dark border fw-normal">{{ $person['name'] }} ({{ $person['level'] }})</span>
                                @endforeach
                            </div>
                            <div class="small text-muted mt-1">ดึง CID ฝั่ง Backend เท่านั้น ไม่แสดงเลขบัตรประชาชน</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark btn-sm">
                        <i class="fas fa-save me-1"></i>บันทึกการตั้งค่า
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>

{{-- Modal: ดาวน์โหลด Agent & วิธีติดตั้ง (เฉพาะผู้ดูแลโปรแกรม) --}}
@if($isSuperAdmin)
<div class="modal fade" id="agentDownloadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-tools me-2"></i>จัดการ & ดาวน์โหลด Agent</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-3">
                    <i class="fas fa-circle-info text-primary me-1"></i>
                    ติดตั้งเครื่องใหม่: กด <strong>+ เพิ่มเครื่อง Server</strong> ระบบจะแสดงคำสั่งพร้อม Token จริงให้ทันที (หรือกด <strong>⋮ → สร้าง Token ใหม่</strong> บนการ์ดเครื่อง)
                </div>

                <ul class="nav nav-pills mb-3 gap-1" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active py-1 px-3 small" data-bs-toggle="pill" data-bs-target="#modal-guide-linux" type="button">
                            <i class="fab fa-linux me-1"></i>Linux / AlmaLinux / Proxmox
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3 small" data-bs-toggle="pill" data-bs-target="#modal-guide-windows" type="button">
                            <i class="fab fa-windows me-1"></i>Windows Server
                        </button>
                    </li>
                </ul>

                <div class="tab-content small">
                    {{-- LINUX --}}
                    <div class="tab-pane fade show active" id="modal-guide-linux">
                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item"><button class="nav-link active py-1 px-3" data-bs-toggle="tab" data-bs-target="#lnx-update" type="button"><i class="fas fa-rotate me-1"></i>อัปเดต</button></li>
                            <li class="nav-item"><button class="nav-link py-1 px-3 text-danger" data-bs-toggle="tab" data-bs-target="#lnx-uninstall" type="button"><i class="fas fa-trash me-1"></i>ถอนการติดตั้ง</button></li>
                            <li class="nav-item"><button class="nav-link py-1 px-3" data-bs-toggle="tab" data-bs-target="#lnx-zip" type="button"><i class="fas fa-file-zipper me-1"></i>โหลด .zip</button></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="lnx-update">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold">อัปเดตเวอร์ชันล่าสุด (อ่าน Token เดิมจากเครื่องอัตโนมัติ)</span>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-copy-target" data-target="#cmdUpdateLinux"><i class="fas fa-copy me-1"></i>Copy</button>
                                </div>
                                <pre class="srv-code mb-2" id="cmdUpdateLinux">sudo sh -c 'CFG=/etc/smartdata-agent/config.json; URL=$(sed -n "s/.*\"server_url\"[[:space:]]*:[[:space:]]*\"\([^\"]*\)\".*/\1/p" "$CFG"); TOK=$(sed -n "s/.*\"token\"[[:space:]]*:[[:space:]]*\"\([^\"]*\)\".*/\1/p" "$CFG"); systemctl stop smartdata-agent; curl -fsSL -H "Authorization: Bearer $TOK" "$URL/api/server-monitor/agent/linux" -o /usr/local/bin/smartdata-agent && chmod 0755 /usr/local/bin/smartdata-agent; systemctl start smartdata-agent && /usr/local/bin/smartdata-agent -version'</pre>
                                <div class="text-muted">• เช็กสถานะ: <code>sudo systemctl status smartdata-agent</code> · ดู log: <code>sudo journalctl -u smartdata-agent -f</code></div>
                            </div>
                            <div class="tab-pane fade" id="lnx-uninstall">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-danger">ถอน Agent และไฟล์ตั้งค่าออกจากเครื่อง</span>
                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-copy-target" data-target="#cmdUninstallLinux"><i class="fas fa-copy me-1"></i>Copy</button>
                                </div>
                                <pre class="srv-code mb-0" id="cmdUninstallLinux">sudo systemctl disable --now smartdata-agent && sudo rm -rf /usr/local/bin/smartdata-agent /etc/smartdata-agent /etc/systemd/system/smartdata-agent.service && sudo systemctl daemon-reload</pre>
                            </div>
                            <div class="tab-pane fade" id="lnx-zip">
                                <div class="border rounded-3 p-3 bg-light">
                                    <div class="fw-semibold mb-1">แพ็กเกจติดตั้งแบบออฟไลน์ (Linux)</div>
                                    <div class="text-muted mb-2">รวมตัว Agent + <code>install.sh</code> + <code>.service</code> + <code>README.txt</code> ไว้ในไฟล์เดียว</div>
                                    @if($agentBinaryExists)
                                        <a href="{{ route('admin.servers.agent.download', 'linux-zip') }}" class="btn btn-dark btn-sm"><i class="fas fa-file-zipper me-1"></i>ดาวน์โหลด smartdata-agent-linux.zip</a>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis border">ไม่พบไฟล์ Linux binary</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- WINDOWS --}}
                    <div class="tab-pane fade" id="modal-guide-windows">
                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item"><button class="nav-link active py-1 px-3" data-bs-toggle="tab" data-bs-target="#win-update" type="button"><i class="fas fa-rotate me-1"></i>อัปเดต</button></li>
                            <li class="nav-item"><button class="nav-link py-1 px-3 text-danger" data-bs-toggle="tab" data-bs-target="#win-uninstall" type="button"><i class="fas fa-trash me-1"></i>ถอนการติดตั้ง</button></li>
                            <li class="nav-item"><button class="nav-link py-1 px-3" data-bs-toggle="tab" data-bs-target="#win-zip" type="button"><i class="fas fa-file-zipper me-1"></i>โหลด .zip</button></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="win-update">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold">อัปเดตเวอร์ชันล่าสุดใน PowerShell (Admin) — อ่าน Token เดิมอัตโนมัติ</span>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-copy-target" data-target="#cmdUpdateWin"><i class="fas fa-copy me-1"></i>Copy</button>
                                </div>
                                <pre class="srv-code mb-2" id="cmdUpdateWin">$c=Get-Content 'C:\ProgramData\SmartDataAgent\config.json' -Raw | ConvertFrom-Json; Stop-ScheduledTask SmartDataServerAgent -ErrorAction SilentlyContinue; Stop-Process -Name smartdata-agent -Force -ErrorAction SilentlyContinue; Start-Sleep 2; Invoke-WebRequest -Uri ($c.server_url.TrimEnd('/')+'/api/server-monitor/agent/windows') -Headers @{Authorization='Bearer '+$c.token} -OutFile 'C:\ProgramData\SmartDataAgent\smartdata-agent.exe'; & 'C:\ProgramData\SmartDataAgent\smartdata-agent.exe' -version; Start-ScheduledTask SmartDataServerAgent</pre>
                                <div class="text-muted">• ใช้ได้เมื่อไม่เคยเปลี่ยน Token · หากกด <strong>สร้าง Token ใหม่</strong> แล้ว ให้ใช้คำสั่งติดตั้งจากหน้าต่างนั้นแทน</div>
                            </div>
                            <div class="tab-pane fade" id="win-uninstall">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-danger">ถอน Scheduled Task และไฟล์ทั้งหมด (PowerShell Admin)</span>
                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-copy-target" data-target="#cmdUninstallWin"><i class="fas fa-copy me-1"></i>Copy</button>
                                </div>
                                <pre class="srv-code mb-0" id="cmdUninstallWin">Stop-ScheduledTask SmartDataServerAgent -ErrorAction SilentlyContinue; Stop-Process -Name smartdata-agent -Force -ErrorAction SilentlyContinue; Unregister-ScheduledTask SmartDataServerAgent -Confirm:$false -ErrorAction SilentlyContinue; Remove-Item -Recurse -Force 'C:\ProgramData\SmartDataAgent'</pre>
                            </div>
                            <div class="tab-pane fade" id="win-zip">
                                <div class="border rounded-3 p-3 bg-light">
                                    <div class="fw-semibold mb-1">แพ็กเกจติดตั้งแบบออฟไลน์ (Windows)</div>
                                    <div class="text-muted mb-2">รวมตัว Agent (<code>.exe</code>) + <code>install.ps1</code> + <code>README.txt</code> ไว้ในไฟล์เดียว</div>
                                    @if($agentWindowsExists)
                                        <a href="{{ route('admin.servers.agent.download', 'windows-zip') }}" class="btn btn-primary btn-sm"><i class="fas fa-file-zipper me-1"></i>ดาวน์โหลด smartdata-agent-windows.zip</a>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis border">ไม่พบไฟล์ Windows binary</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="small text-muted mt-3 pt-2 border-top">
                    <i class="fas fa-shield-halved text-success me-1"></i>Agent ทำงานแบบ <strong>Read-only</strong> ไม่เปิดพอร์ตขาเข้า และ Auto-Detect บริการสำคัญให้อัตโนมัติ
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: ทดสอบ MOPH Alert (เฉพาะผู้ดูแลโปรแกรม) --}}
<div class="modal fade" id="testAlertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-paper-plane me-2"></i>ทดสอบส่ง MOPH Alert</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">ระบบจะส่งข้อความทดสอบไปยังผู้รับที่เปิดไว้ในแท็บ <strong>ตั้งค่าแจ้งเตือน</strong>:</p>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge bg-dark">ผู้ดูแลโปรแกรม: {{ $recipientSummary['super_admin_count'] }} คน</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">ผู้ดูแลระบบ: {{ $recipientSummary['admin_count'] }} คน</span>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-3">
                    @forelse($recipientSummary['names'] as $person)
                        <span class="badge bg-light text-dark border fw-normal">{{ $person['name'] }} ({{ $person['level'] }})</span>
                    @empty
                        <span class="text-danger small">ไม่พบผู้รับที่เปิดใช้งาน</span>
                    @endforelse
                </div>
                <div class="small text-muted border-top pt-2">
                    <i class="fas fa-shield-halved me-1"></i>ดึง CID จากฐานข้อมูลฝั่ง Backend เท่านั้น ไม่แสดงเลขบัตรประชาชนบนหน้าเว็บหรือ Log
                </div>
                <div id="testAlertResult" class="mt-3 d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                <button type="button" class="btn btn-success" id="btnSendTestAlertConfirm" @disabled($recipientSummary['total_count'] === 0)>
                    <i class="fas fa-paper-plane me-1"></i>ยืนยันส่งข้อความทดสอบ
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: เพิ่ม/แก้ไขเครื่อง Server --}}
<div class="modal fade" id="hostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-server me-2"></i>เพิ่มเครื่อง Server</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="frmAddHost">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Server Name (กำหนดเอง) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" placeholder="เช่น VM Web-App" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Server IP</label>
                            <input type="text" class="form-control" name="ip_address" placeholder="เช่น 10.x.x.x">
                        </div>
                        <div class="col-6 col-md-6">
                            <label class="form-label small fw-semibold">ประเภทเครื่อง</label>
                            <select name="host_kind" class="form-select">
                                @foreach(\App\Models\ServerHost::hostKindLabels() as $k => $lbl)
                                    <option value="{{ $k }}" @selected($k === 'vmware')>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-6">
                            <label class="form-label small fw-semibold">ระบบปฏิบัติการ</label>
                            <select name="os_type" class="form-select">
                                <option value="linux">Linux (AlmaLinux / RHEL / Ubuntu / Debian)</option>
                                <option value="windows">Windows Server</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-light border py-2 px-3 small text-muted mb-2">
                                <i class="fas fa-wand-magic-sparkles text-primary me-1"></i>
                                <strong>Auto-Detect อัตโนมัติ:</strong> กรอกแค่ 4 ช่องด้านบนแล้วกดบันทึกได้ทันที เมื่อติดตั้ง Agent ระบบจะตรวจจับ OS, Disk และ Services ให้อัตโนมัติ
                            </div>
                            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#hostAdvancedOpts">
                                <i class="fas fa-sliders me-1"></i>ตั้งค่าเพิ่มเติม (ไม่บังคับ)
                            </button>
                            <div class="collapse mt-2" id="hostAdvancedOpts">
                                <div class="border rounded-3 p-3 bg-light row g-2">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">บทบาทของเครื่อง (เลือกได้หลายบทบาท)</label>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach(\App\Models\ServerHost::roleTagLabels() as $k => $lbl)
                                                <input type="checkbox" class="btn-check" name="role_tags[]" value="{{ $k }}" id="roleTag_{{ $k }}" autocomplete="off">
                                                <label class="btn btn-outline-dark btn-sm rounded-pill" for="roleTag_{{ $k }}">{{ $lbl }}</label>
                                            @endforeach
                                        </div>
                                    </div>
                                    @if($parentCandidates->isNotEmpty())
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small fw-semibold">เครื่องแม่ (Parent Host)</label>
                                            <select name="parent_host_id" class="form-select form-select-sm">
                                                <option value="">- ไม่มี / ยังไม่ผูก -</option>
                                                @foreach($parentCandidates as $pc)
                                                    <option value="{{ $pc->id }}">{{ $pc->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                    <div class="col-12 {{ $parentCandidates->isNotEmpty() ? 'col-md-6' : '' }}">
                                        <label class="form-label small fw-semibold">โดเมนตรวจ SSL Expiry</label>
                                        <input type="text" class="form-control form-control-sm" name="ssl_domains" placeholder="เช่น smartdata.hospital.go.th (คั่นด้วยจุลภาค)">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">หมายเหตุ</label>
                                        <input type="text" class="form-control form-control-sm" name="description" placeholder="รายละเอียดเพิ่มเติม เช่น แอปที่รันบนเครื่องนี้">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-dark"><i class="fas fa-plus me-1"></i>บันทึกและสร้าง Token</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: แสดง One-time Token และคำสั่งติดตั้ง --}}
<div class="modal fade" id="tokenModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-key me-2"></i>คำสั่งติดตั้ง Go Agent (แสดง Token ครั้งเดียว)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning small">
                    <i class="fas fa-triangle-exclamation me-1"></i>โปรดคัดลอก Token หรือคำสั่งด้านล่างเก็บไว้ทันที ระบบบันทึกเฉพาะ SHA-256 hash และจะไม่แสดงซ้ำอีก
                </div>
                <label class="form-label small fw-semibold">Agent Token</label>
                <div class="input-group mb-3">
                    <input type="text" class="form-control font-monospace" id="issuedToken" readonly>
                    <button class="btn btn-outline-secondary" type="button" id="btnCopyToken">คัดลอก</button>
                </div>
                <div class="mb-3 d-none" id="rotateCmdSection">
                    <label class="form-label small fw-semibold text-success">
                        <i class="fas fa-arrows-rotate me-1"></i>เปลี่ยนเฉพาะ Token (แนะนำสำหรับเครื่องที่ติดตั้ง Agent แล้ว — ไม่ทับค่าอื่นใน config.json)
                    </label>
                    <div class="srv-code mb-2" id="issuedRotateCmd"></div>
                    <button class="btn btn-success btn-sm" type="button" id="btnCopyRotateCmd">
                        <i class="fas fa-copy me-1"></i>คัดลอกคำสั่งเปลี่ยน Token
                    </button>
                    <div class="small text-muted mt-1">
                        <i class="fas fa-shield-halved me-1"></i>Linux: เติมช่องว่างนำหน้าคำสั่งเพื่อลดการเก็บ Token ใน bash history · หลังรันเสร็จเช็กด้วย <code>sudo systemctl status smartdata-agent</code>
                    </div>
                    <hr class="my-3">
                </div>
                <label class="form-label small fw-semibold" id="installCmdLabel">คำสั่งติดตั้ง (คัดลอกไปวางบน VM ปลายทางได้เลย — ดาวน์โหลด Agent ให้อัตโนมัติและลบไฟล์ชั่วคราวหลังรันเสร็จ)</label>
                <div class="srv-code mb-2" id="issuedInstallCmd"></div>
                <button class="btn btn-outline-dark btn-sm" type="button" id="btnCopyCmd">
                    <i class="fas fa-copy me-1"></i>คัดลอกคำสั่งติดตั้ง
                </button>
                <div class="small text-muted mt-2">
                    <i class="fas fa-circle-info me-1"></i>Linux: รันด้วย <code>sudo</code> (ใช้ได้ทั้ง AlmaLinux / Ubuntu / Debian / Proxmox) · Windows: รันใน PowerShell (Run as Administrator)
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal" onclick="window.location.reload()">ปิดและรีเฟรชหน้า</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // DataTables (มาตรฐาน SmartData)
    const dtLang = {
        search: "ค้นหา:",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "ไม่มีข้อมูล",
        zeroRecords: "ไม่พบข้อมูลที่ค้นหา",
        paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
    };
    if (window.jQuery && jQuery.fn.DataTable) {
        jQuery('#tblSecurity').DataTable({ pageLength: 10, order: [[0, 'desc']], language: dtLang });
        jQuery('#tblAlerts').DataTable({ pageLength: 10, order: [[0, 'desc']], language: dtLang });
    }

    // Acknowledge Alert
    document.querySelectorAll('.btn-ack-alert').forEach(btn => {
        btn.addEventListener('click', async () => {
            const url = btn.dataset.url;
            const res = await Swal.fire({
                title: 'รับทราบการแจ้งเตือน',
                input: 'text',
                inputLabel: 'หมายเหตุ (ไม่บังคับ)',
                inputPlaceholder: 'เช่น กำลังตรวจสอบ apache error_log',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันรับทราบ',
                cancelButtonText: 'ยกเลิก'
            });
            if (!res.isConfirmed) return;
            const r = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ ack_note: res.value || '' })
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                await Swal.fire({ icon: 'success', title: data.message, timer: 1200, showConfirmButton: false });
                window.location.reload();
            } else {
                Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: data.message || 'เกิดข้อผิดพลาด' });
            }
        });
    });

    // Add Host (Super Admin)
    const frmAddHost = document.getElementById('frmAddHost');
    if (frmAddHost) {
        frmAddHost.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(frmAddHost);
            const r = await fetch("{{ route('admin.servers.store') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                bootstrap.Modal.getInstance(document.getElementById('hostModal'))?.hide();
                openTokenModal(data, false);
            } else {
                const msg = data.message || Object.values(data.errors || {})[0]?.[0] || 'บันทึกไม่สำเร็จ';
                Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: msg });
            }
        });
    }

    // Settings (Super Admin)
    const frmSettings = document.getElementById('frmServerSettings');
    if (frmSettings) {
        frmSettings.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(frmSettings);
            fd.append('_method', 'PUT');
            const r = await fetch("{{ route('admin.servers.settings.update') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                Swal.fire({ icon: 'success', title: data.message, timer: 1500, showConfirmButton: false });
            } else {
                Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: data.message || 'กรุณาตรวจสอบค่าที่กรอก' });
            }
        });
    }

    // Test MOPH Alert inside modal (Super Admin)
    const btnTestConfirm = document.getElementById('btnSendTestAlertConfirm');
    const testResultBox = document.getElementById('testAlertResult');
    if (btnTestConfirm) {
        btnTestConfirm.addEventListener('click', async () => {
            btnTestConfirm.disabled = true;
            const origHtml = btnTestConfirm.innerHTML;
            btnTestConfirm.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>กำลังส่ง...';
            try {
                const r = await fetch("{{ route('admin.servers.test_alert') }}", {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const data = await r.json();
                if (testResultBox) {
                    testResultBox.className = 'mt-3 alert py-2 px-3 small mb-0 ' + (data.ok ? 'alert-success' : 'alert-danger');
                    testResultBox.textContent = data.message || (data.ok ? 'ส่งสำเร็จ' : 'ส่งไม่สำเร็จ');
                }
            } catch (err) {
                if (testResultBox) {
                    testResultBox.className = 'mt-3 alert alert-danger py-2 px-3 small mb-0';
                    testResultBox.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                }
            } finally {
                btnTestConfirm.disabled = false;
                btnTestConfirm.innerHTML = origHtml;
            }
        });
    }

    function openTokenModal(data, isRotate) {
        document.getElementById('issuedToken').value = data.token || '';
        document.getElementById('issuedInstallCmd').textContent = data.install_command || '';
        const rotateSection = document.getElementById('rotateCmdSection');
        const rotateCmd = document.getElementById('issuedRotateCmd');
        const installLabel = document.getElementById('installCmdLabel');
        if (isRotate && data.rotate_command) {
            rotateCmd.textContent = data.rotate_command;
            rotateSection?.classList.remove('d-none');
            if (installLabel) {
                installLabel.textContent = 'คำสั่งติดตั้งเต็ม (ใช้เฉพาะกรณีเครื่องนี้ยังไม่ได้ติดตั้ง Agent — ลบไฟล์ชั่วคราวให้อัตโนมัติหลังรันเสร็จ)';
            }
        } else {
            rotateCmd.textContent = '';
            rotateSection?.classList.add('d-none');
            if (installLabel) {
                installLabel.textContent = 'คำสั่งติดตั้ง (คัดลอกไปวางบน VM ปลายทางได้เลย — ดาวน์โหลด Agent ให้อัตโนมัติและลบไฟล์ชั่วคราวหลังรันเสร็จ)';
            }
        }
        new bootstrap.Modal(document.getElementById('tokenModal')).show();
    }

    function flashCopyBtn(btn) {
        if (!btn) return;
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check me-1"></i>คัดลอกแล้ว';
        setTimeout(() => { btn.innerHTML = orig; }, 1200);
    }

    // Copy buttons
    document.getElementById('btnCopyToken')?.addEventListener('click', (e) => {
        navigator.clipboard?.writeText(document.getElementById('issuedToken').value);
        flashCopyBtn(e.currentTarget);
    });
    document.getElementById('btnCopyRotateCmd')?.addEventListener('click', (e) => {
        navigator.clipboard?.writeText(document.getElementById('issuedRotateCmd').textContent);
        flashCopyBtn(e.currentTarget);
    });
    document.getElementById('btnCopyCmd')?.addEventListener('click', (e) => {
        navigator.clipboard?.writeText(document.getElementById('issuedInstallCmd').textContent);
        flashCopyBtn(e.currentTarget);
    });
    document.querySelectorAll('.btn-copy-target').forEach(btn => {
        btn.addEventListener('click', () => {
            const el = document.querySelector(btn.dataset.target);
            if (!el) return;
            navigator.clipboard?.writeText(el.textContent.trim());
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Copied';
            setTimeout(() => { btn.innerHTML = orig; }, 1200);
        });
    });

    // Card quick actions (Super Admin only)
    document.querySelectorAll('.btn-card-maint').forEach(btn => {
        btn.addEventListener('click', async () => {
            const r = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ hours: parseInt(btn.dataset.hours, 10) })
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                await Swal.fire({ icon: 'success', title: data.message, timer: 1400, showConfirmButton: false });
                window.location.reload();
            }
        });
    });

    document.querySelectorAll('.btn-card-rotate').forEach(btn => {
        btn.addEventListener('click', async () => {
            const confirm = await Swal.fire({
                icon: 'warning',
                title: 'สร้าง Token ใหม่?',
                text: 'Token เดิมจะใช้งานไม่ได้ทันที ต้องนำ Token ใหม่ไปอัปเดตบนเครื่องปลายทาง',
                showCancelButton: true,
                confirmButtonText: 'สร้าง Token ใหม่',
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;
            const r = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                openTokenModal(data, true);
            }
        });
    });

    document.querySelectorAll('.btn-card-delete').forEach(btn => {
        btn.addEventListener('click', async () => {
            const confirm = await Swal.fire({
                icon: 'warning',
                title: 'ลบเครื่อง ' + (btn.dataset.name || '') + '?',
                text: 'ข้อมูลกราฟ Services และประวัติ Alert ของเครื่องนี้จะถูกลบทั้งหมด',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'ลบเลย',
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;
            const r = await fetch(btn.dataset.url, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            });
            if (r.ok) window.location.reload();
        });
    });

    // (Services auto-detected by Go agent when left blank)
})();
</script>
@endpush
