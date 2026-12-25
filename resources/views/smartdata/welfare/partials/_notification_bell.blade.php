@php
    $notifItems = $welfareNotifications ?? collect();
    $unreadCount = $unreadNotificationCount ?? 0;
@endphp
<div class="dropdown">
    <button class="btn btn-light btn-sm position-relative border shadow-sm px-2.5 py-1.5"
            type="button"
            id="welfareNotifDropdownBtn"
            data-bs-toggle="dropdown"
            data-bs-auto-close="outside"
            aria-expanded="false"
            style="border-radius: 10px;"
            title="แจ้งเตือนโมดูลสวัสดิการ">
        <i class="fas fa-bell text-teal" style="color: #0f766e;"></i>
        <span class="d-none d-sm-inline ms-1 fw-semibold" style="font-size: 0.82rem;">แจ้งเตือน</span>
        @if($unreadCount > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.68rem;">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div class="dropdown-menu dropdown-menu-end p-0 welfare-notif-dropdown" aria-labelledby="welfareNotifDropdownBtn">
        <div class="d-flex justify-content-between align-items-center px-3 py-2.5 border-bottom bg-light" style="border-radius: 14px 14px 0 0;">
            <span class="fw-bold small text-dark">
                <i class="fas fa-bell me-1" style="color: #0f766e;"></i> แจ้งเตือนสวัสดิการ ({{ $unreadCount }})
            </span>
            @if($unreadCount > 0)
                <form action="{{ route('welfare.notifications.read_all') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none small" style="color: #0f766e;">
                        อ่านทั้งหมด
                    </button>
                </form>
            @endif
        </div>

        @forelse($notifItems as $notif)
            <div class="welfare-notif-item {{ !$notif->is_read ? 'unread' : '' }}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="fw-semibold small text-dark">{{ $notif->title }}</div>
                    @if(!$notif->is_read)
                        <form action="{{ route('welfare.notifications.read', $notif->id) }}" method="POST" class="m-0 flex-shrink-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1.5" style="font-size: 0.68rem;" title="ทำเครื่องหมายว่าอ่านแล้ว">
                                อ่านแล้ว
                            </button>
                        </form>
                    @endif
                </div>
                <div class="text-muted mt-1" style="font-size: 0.78rem; white-space: pre-line;">{{ $notif->message }}</div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-1.5" style="font-size: 0.7rem;">
                    <span class="text-muted">
                        <i class="far fa-clock me-1"></i>{{ $notif->created_at?->diffForHumans() }}
                    </span>
                    <div class="d-flex align-items-center gap-1">
                        @if($notif->moph_alert_status === 'sent')
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                <i class="fas fa-paper-plane me-1"></i>MOPH Alert ส่งแล้ว
                            </span>
                        @elseif($notif->moph_alert_status === 'failed')
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" title="{{ $notif->moph_alert_error }}">
                                <i class="fas fa-exclamation-triangle me-1"></i>MOPH Alert ไม่สำเร็จ
                            </span>
                        @endif
                        @if($notif->loan_id)
                            <a href="{{ route('welfare.loans.print', $notif->loan_id) }}" target="_blank" class="text-decoration-none fw-semibold" style="color:#0f766e;">
                                ดูใบยืม
                            </a>
                        @endif
                        @if($notif->claim_id)
                            <a href="{{ route('welfare.claims.print', $notif->claim_id) }}" target="_blank" class="text-decoration-none fw-semibold" style="color:#0f766e;">
                                ดูใบเบิก
                            </a>
                        @endif
                        @if($notif->event_type === 'loan_queue_opened')
                            <a href="{{ route('welfare.my_loans') }}" class="text-decoration-none fw-semibold" style="color:#0f766e;">
                                ไปหน้าขอยืม
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-4 px-3 small">
                <i class="far fa-bell-slash fa-lg mb-2 d-block opacity-50"></i>
                ยังไม่มีรายการแจ้งเตือน
            </div>
        @endforelse
    </div>
</div>
