@php
    [$cls, $icon, $label] = $statusBadge($h->status);
    $m = $h->latest_metrics ?? [];
    $cpu = (float) ($m['cpu_percent'] ?? 0);
    $mem = (float) ($m['mem_percent'] ?? 0);
    $disk = (float) ($m['disk_percent'] ?? 0);
    $mount = (string) ($m['disk_mount'] ?? '/');
    $svcs = ($h->services ?? collect())->where('service_type', '!=', 'ssl')->take(8);
    $ssls = ($h->services ?? collect())->where('service_type', 'ssl');
@endphp
<div class="srv-card status-{{ $h->status }}">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div class="min-w-0">
            <div class="fw-bold text-dark text-truncate">{{ $h->name }}</div>
            <div class="small text-muted text-truncate">
                {{ $h->os_name ?: strtoupper($h->os_type) }}
                @if($h->ip_address) · <span class="font-monospace">{{ $h->ip_address }}</span> @endif
            </div>
            @if(!empty($h->roleTagBadgeLabels()))
                <div class="d-flex flex-wrap gap-1 mt-1">
                    @foreach($h->roleTagBadgeLabels() as $roleLbl)
                        <span class="badge bg-light text-secondary border fw-normal" style="font-size:0.68rem;">{{ $roleLbl }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <span class="badge border {{ $cls }} flex-shrink-0"><i class="fas {{ $icon }} me-1"></i>{{ $label }}</span>
    </div>

    @if($h->isInMaintenance())
        <div class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-2">
            <i class="fas fa-bell-slash me-1"></i>ปิดเสียงแจ้งเตือนถึง {{ DateThai($h->maintenance_until->format('Y-m-d H:i:s')) }}
        </div>
    @endif

    <div class="d-flex flex-column gap-2 my-3">
        <div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">CPU</span>
                <span class="fw-semibold">{{ number_format($cpu, 1) }}%</span>
            </div>
            <div class="srv-meter"><div class="srv-meter-bar" style="width:{{ min(100, $cpu) }}%;background:{{ $barColor($cpu) }}"></div></div>
        </div>
        <div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">RAM</span>
                <span class="fw-semibold">{{ number_format($mem, 1) }}%
                    @if(!empty($m['mem_total_mb']))
                        <span class="text-muted fw-normal">({{ number_format(($m['mem_used_mb'] ?? 0)/1024, 1) }}/{{ number_format($m['mem_total_mb']/1024, 1) }} GB)</span>
                    @endif
                </span>
            </div>
            <div class="srv-meter"><div class="srv-meter-bar" style="width:{{ min(100, $mem) }}%;background:{{ $barColor($mem) }}"></div></div>
        </div>
        <div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Disk ({{ $mount }})</span>
                <span class="fw-semibold">{{ number_format($disk, 1) }}%</span>
            </div>
            <div class="srv-meter"><div class="srv-meter-bar" style="width:{{ min(100, $disk) }}%;background:{{ $barColor($disk) }}"></div></div>
        </div>
    </div>

    @if($svcs->isNotEmpty())
        <div class="d-flex flex-wrap gap-1 mb-2">
            @foreach($svcs as $s)
                @php
                    $sc = match($s->status) {
                        'running' => 'bg-success-subtle text-success border-success-subtle',
                        'stopped', 'degraded' => 'bg-danger-subtle text-danger border-danger-subtle',
                        default => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                    };
                @endphp
                <span class="srv-svc-pill {{ $sc }}" title="{{ $s->detail }}">
                    <i class="fas {{ $s->status === 'running' ? 'fa-check' : ($s->status === 'unknown' ? 'fa-question' : 'fa-times') }}"></i>
                    {{ $s->service_name }}
                </span>
            @endforeach
        </div>
    @endif

    @if($ssls->isNotEmpty())
        <div class="d-flex flex-wrap gap-1 mb-2">
            @foreach($ssls as $ssl)
                @php
                    $sc = $ssl->status === 'running' ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-danger-subtle text-danger border-danger-subtle';
                @endphp
                <span class="srv-svc-pill {{ $sc }}">
                    <i class="fas fa-lock"></i> {{ $ssl->service_name }} {{ $ssl->days_remaining !== null ? "({$ssl->days_remaining}d)" : '' }}
                </span>
            @endforeach
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted gap-2 flex-wrap">
        <span>
            @if($h->last_seen_at)
                <i class="far fa-clock me-1"></i>{{ DateThai($h->last_seen_at->format('Y-m-d H:i:s')) }}
            @else
                ยังไม่เคยส่งข้อมูล
            @endif
        </span>
        <div class="d-flex align-items-center gap-1">
            @if(($h->sec_24h_count ?? 0) > 0)
                <span class="text-danger fw-semibold me-1"><i class="fas fa-shield-halved me-1"></i>{{ $h->sec_24h_count }}</span>
            @endif
            @if(!empty($isSuperAdmin))
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" data-bs-toggle="dropdown" title="จัดการเครื่อง (เฉพาะผู้ดูแลโปรแกรม)">
                        <i class="fas fa-ellipsis-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                        <li>
                            <button type="button" class="dropdown-item btn-card-maint" data-url="{{ route('admin.servers.maintenance', $h) }}" data-hours="1">
                                <i class="fas fa-bell-slash text-info me-2"></i>หยุดแจ้งเตือน 1 ชม.
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item btn-card-maint" data-url="{{ route('admin.servers.maintenance', $h) }}" data-hours="4">
                                <i class="fas fa-bell-slash text-info me-2"></i>หยุดแจ้งเตือน 4 ชม.
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item btn-card-maint" data-url="{{ route('admin.servers.maintenance', $h) }}" data-hours="0">
                                <i class="fas fa-bell text-success me-2"></i>เปิดแจ้งเตือนตามปกติ
                            </button>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('admin.servers.show', $h) }}#edit">
                                <i class="fas fa-pen text-dark me-2"></i>แก้ไขเครื่อง
                            </a>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item btn-card-rotate" data-url="{{ route('admin.servers.rotate_token', $h) }}">
                                <i class="fas fa-key text-warning me-2"></i>สร้าง Token ใหม่
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item text-danger btn-card-delete" data-url="{{ route('admin.servers.destroy', $h) }}" data-name="{{ $h->name }}">
                                <i class="fas fa-trash me-2"></i>ลบเครื่อง
                            </button>
                        </li>
                    </ul>
                </div>
            @endif
            <a href="{{ route('admin.servers.show', $h) }}" class="btn btn-outline-dark btn-sm py-0 px-2">รายละเอียด →</a>
        </div>
    </div>
</div>
