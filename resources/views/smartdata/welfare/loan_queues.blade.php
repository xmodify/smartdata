@extends('layouts.module')

@section('title', 'จัดการคิวขอยืมเงินสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $user      = auth()->user();
    $canCreate = $user->canModule('welfare.loan_queues', 'create');
    $canEdit   = $user->canModule('welfare.loan_queues', 'edit');
    $canDelete = $user->canModule('welfare.loan_queues', 'delete');
@endphp
<div class="container-fluid px-2 px-md-3 py-2">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Header --}}
    <div class="welfare-header-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="fas fa-list-ol me-2" style="color:#0f766e;"></i>จัดการคิวขอยืมเงินสวัสดิการ
                </h5>
                <div class="text-muted small">
                    เจ้าหน้าที่ทุกคนเข้าหน้า <strong>ขอยืมสวัสดิการ</strong> เพื่อดูประวัติและสถานะคิวได้ แต่จะกดปุ่มยื่นขอยืมได้เฉพาะรายชื่อที่ <strong>เปิดสิทธิ์</strong> เท่านั้น
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                @if($canEdit)
                    <form action="{{ route('welfare.loan_queues.mode') }}" method="POST" class="d-flex align-items-center gap-2 m-0 bg-light border rounded-3 px-2.5 py-1">
                        @csrf
                        @method('PUT')
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="require_loan_queue" value="1"
                                   id="setting_require_loan_queue" {{ $requireLoanQueue ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="form-check-label small fw-semibold" for="setting_require_loan_queue">
                                จำกัดสิทธิ์ตามคิว
                            </label>
                        </div>
                    </form>
                @else
                    <span class="badge {{ $requireLoanQueue ? 'bg-success' : 'bg-secondary' }} px-2.5 py-1.5">
                        {{ $requireLoanQueue ? 'เปิดโหมดจำกัดสิทธิ์ตามคิว' : 'ปิดโหมดคิว (ยืมได้ทุกคน)' }}
                    </span>
                @endif
                @if($canCreate)
                    <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                            style="background:#0f766e; border-radius:9px;"
                            data-bs-toggle="modal" data-bs-target="#addLoanQueueModal">
                        <i class="fas fa-user-plus me-1"></i> เพิ่มรายชื่อเข้าคิว
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if(!$requireLoanQueue)
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-3 small">
            <i class="fas fa-circle-info me-1"></i>
            ขณะนี้ <strong>ปิดโหมดจำกัดสิทธิ์ตามคิว</strong> อยู่ — เจ้าหน้าที่ที่เปิดใช้งานทุกคนสามารถกดปุ่มยื่นขอยืมเงินได้โดยไม่ต้องรอคิว
        </div>
    @endif

    {{-- KPI Summary --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <a href="{{ route('welfare.loan_queues', ['status' => 'waiting']) }}" class="text-decoration-none">
                <div class="welfare-kpi-card shadow-sm p-3 h-100 {{ $statusFilter === 'waiting' ? 'border border-warning border-2' : '' }}">
                    <div class="text-muted small fw-semibold">รอคิว</div>
                    <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['waiting'] }} <span class="fs-6 fw-normal text-muted">คน</span></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('welfare.loan_queues', ['status' => 'open']) }}" class="text-decoration-none">
                <div class="welfare-kpi-card shadow-sm p-3 h-100 {{ $statusFilter === 'open' ? 'border border-success border-2' : '' }}">
                    <div class="text-muted small fw-semibold">เปิดสิทธิ์ให้ยืม</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ $stats['open'] }} <span class="fs-6 fw-normal text-muted">คน</span></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('welfare.loan_queues', ['status' => 'used']) }}" class="text-decoration-none">
                <div class="welfare-kpi-card shadow-sm p-3 h-100 {{ $statusFilter === 'used' ? 'border border-secondary border-2' : '' }}">
                    <div class="text-muted small fw-semibold">ใช้สิทธิ์แล้ว</div>
                    <div class="fs-4 fw-bold text-secondary mt-1">{{ $stats['used'] }} <span class="fs-6 fw-normal text-muted">คน</span></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('welfare.loan_queues', ['status' => 'suspended']) }}" class="text-decoration-none">
                <div class="welfare-kpi-card shadow-sm p-3 h-100 {{ $statusFilter === 'suspended' ? 'border border-danger border-2' : '' }}">
                    <div class="text-muted small fw-semibold">ระงับ / ข้ามคิว</div>
                    <div class="fs-4 fw-bold text-danger mt-1">{{ $stats['suspended'] }} <span class="fs-6 fw-normal text-muted">คน</span></div>
                </div>
            </a>
        </div>
    </div>

    {{-- Queue List --}}
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius:16px 16px 0 0;">
            <h6 class="fw-bold mb-0" style="color:#0f766e;">
                <i class="fas fa-users me-2"></i>รายชื่อและลำดับคิวผู้มีสิทธิ์ยืมเงิน
            </h6>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('welfare.loan_queues') }}" class="btn btn-sm {{ $statusFilter === 'all' ? 'text-white' : 'btn-outline-secondary' }}"
                   style="{{ $statusFilter === 'all' ? 'background:#0f766e;' : '' }}">
                    ทั้งหมด ({{ array_sum($stats) }})
                </a>
                <a href="{{ route('welfare.loan_queues', ['status' => 'open']) }}" class="btn btn-sm {{ $statusFilter === 'open' ? 'btn-success' : 'btn-outline-success' }}">
                    เปิดสิทธิ์ ({{ $stats['open'] }})
                </a>
                <a href="{{ route('welfare.loan_queues', ['status' => 'waiting']) }}" class="btn btn-sm {{ $statusFilter === 'waiting' ? 'btn-warning' : 'btn-outline-warning' }}">
                    รอคิว ({{ $stats['waiting'] }})
                </a>
                <a href="{{ route('welfare.loan_queues', ['status' => 'used']) }}" class="btn btn-sm {{ $statusFilter === 'used' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                    ใช้สิทธิ์แล้ว ({{ $stats['used'] }})
                </a>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" style="width:100%;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width:76px;">คิวที่</th>
                            <th>เจ้าหน้าที่</th>
                            <th class="text-center">สถานะ</th>
                            <th>การแจ้งเตือนล่าสุด</th>
                            <th>หมายเหตุ</th>
                            @if($canEdit || $canDelete)
                                <th class="text-center" style="min-width:250px;">จัดการ / แจ้งเตือน</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loanQueues as $q)
                            @php
                                $hasCid13 = preg_match('/^\d{13}$/', trim((string) $q->cid)) === 1;
                                $notifiedText = $q->notified_at
                                    ? DateThai($q->notified_at->format('Y-m-d')) . ' ' . $q->notified_at->format('H:i')
                                    : null;
                                $editQueuePayload = [
                                    'id'        => $q->id,
                                    'full_name' => $q->full_name,
                                    'queue_no'  => $q->queue_no,
                                    'status'    => $q->status,
                                    'note'      => $q->note,
                                ];
                            @endphp
                            <tr>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border fs-6 fw-bold px-2.5 py-1">{{ $q->queue_no }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark d-flex align-items-center flex-wrap gap-1">
                                        <span>{{ $q->full_name }}</span>
                                        @if($hasCid13)
                                            <i class="fas fa-paper-plane text-success" style="font-size:0.72rem;" title="รองรับ MOPH Alert"></i>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border" style="font-size:0.65rem;">
                                                แจ้งเฉพาะในระบบ
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        {{ $q->position ?: '-' }}
                                        @if($q->department) · {{ $q->department }} @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $q->statusBadgeClass() }} px-2.5 py-1.5" style="border-radius:8px; font-size:0.74rem;">
                                        {{ $q->statusLabel() }}
                                    </span>
                                    @if($q->loan)
                                        <div class="text-muted mt-1" style="font-size:0.7rem;">ใบยืม: {{ $q->loan->loan_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($notifiedText)
                                        <div class="fw-semibold text-dark">{{ $notifiedText }}</div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-0.5" style="font-size:0.7rem;">
                                            <span class="text-muted">ส่งแล้ว {{ $q->notify_count }} ครั้ง</span>
                                            @if($q->last_moph_status === 'sent')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">MOPH สำเร็จ</span>
                                            @elseif($q->last_moph_status === 'failed')
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">MOPH ไม่สำเร็จ</span>
                                            @else
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border">เฉพาะในระบบ</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted">{{ $q->note ?: '-' }}</span>
                                </td>
                                @if($canEdit || $canDelete)
                                    <td class="text-center">
                                        <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                            @if($canEdit)
                                                @if($q->status !== 'open')
                                                    <form action="{{ route('welfare.loan_queues.status', $q->id) }}" method="POST" class="m-0">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="status" value="open">
                                                        <button type="submit" class="btn btn-outline-success btn-sm py-0.5 px-2" title="เปิดสิทธิ์ให้ยืมเงิน">
                                                            <i class="fas fa-unlock me-1"></i>เปิดสิทธิ์
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('welfare.loan_queues.notify', $q->id) }}" method="POST" class="m-0"
                                                          onsubmit="return confirm('ส่งแจ้งเตือนเปิดสิทธิ์ขอยืมเงินไปยัง {{ $q->full_name }} (หน้าขอยืมสวัสดิการ และ MOPH Alert) หรือไม่?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm text-white py-0.5 px-2" style="background:#0f766e;"
                                                                title="แจ้งเตือนในหน้าขอยืมสวัสดิการ + MOPH Alert">
                                                            <i class="fas fa-bell me-1"></i>แจ้งเตือน
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('welfare.loan_queues.status', $q->id) }}" method="POST" class="m-0">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="status" value="waiting">
                                                        <button type="submit" class="btn btn-outline-warning btn-sm py-0.5 px-2" title="เปลี่ยนกลับเป็นรอคิว">
                                                            รอคิว
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2"
                                                        title="แก้ไขคิว"
                                                        onclick='openEditLoanQueueModal(@json($editQueuePayload))'>
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                            @endif
                                            @if($canDelete)
                                                <form action="{{ route('welfare.loan_queues.destroy', $q->id) }}" method="POST" class="m-0"
                                                      onsubmit="return confirm('ลบรายชื่อ {{ $q->full_name }} (คิวที่ {{ $q->queue_no }}) ออกจากคิวหรือไม่?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ลบออกจากคิว">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canEdit || $canDelete) ? 6 : 5 }}" class="text-center text-muted py-5">
                                    <i class="fas fa-list-ol fa-2x mb-2 opacity-25 d-block"></i>
                                    @if($statusFilter !== 'all')
                                        ไม่พบรายชื่อในสถานะที่เลือก
                                    @else
                                        ยังไม่มีรายชื่อในคิวผู้มีสิทธิ์ยืมเงิน กดปุ่ม <strong>"เพิ่มรายชื่อเข้าคิว"</strong> ด้านบนเพื่อเริ่มต้น
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal: เพิ่มรายชื่อเข้าคิวผู้มีสิทธิ์ยืมเงิน --}}
@if($canCreate)
<div class="modal fade" id="addLoanQueueModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;"><i class="fas fa-user-plus me-2"></i>เพิ่มรายชื่อเข้าคิวผู้มีสิทธิ์ยืมเงิน</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.loan_queues.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 position-relative">
                            <label class="form-label small fw-semibold">ค้นหาเจ้าหน้าที่ รพ.</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-search" style="color:#0f766e;"></i></span>
                                <input type="text" id="queueStaffSearchInput" class="form-control" placeholder="คลิกหรือพิมพ์ชื่อ-สกุล / ตำแหน่ง / กลุ่มงาน..." autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary" id="queueStaffSearchClear" style="display:none;" title="ล้างคำค้นหา"><i class="fas fa-times"></i></button>
                            </div>
                            <div id="queueStaffSearchResults" class="list-group staff-search-results" style="display:none;"></div>
                            <input type="hidden" name="user_id" id="queue_user_id">
                            <input type="hidden" name="cid" id="queue_cid">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" id="queue_full_name" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="position" id="queue_position" class="form-control">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="department" id="queue_department" class="form-control">
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-semibold">ลำดับคิว</label>
                            <input type="number" name="queue_no" id="queue_no" class="form-control" min="1" value="{{ $nextQueueNo }}">
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-semibold">สถานะเริ่มต้น</label>
                            <select name="status" id="queue_status" class="form-select" onchange="toggleQueueNotifyOption()">
                                <option value="waiting">รอคิว (ยังไม่เปิดให้ยื่น)</option>
                                <option value="open">เปิดสิทธิ์ให้ยืมทันที</option>
                                <option value="suspended">ระงับ / ข้ามคิว</option>
                            </select>
                        </div>
                        <div class="col-12" id="queueNotifyWrap" style="display:none;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="send_notify" value="1" id="queue_send_notify" checked>
                                <label class="form-check-label small fw-semibold" for="queue_send_notify">
                                    ส่งแจ้งเตือนทันที (หน้าขอยืมสวัสดิการ + MOPH Alert)
                                </label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ (แสดงให้เจ้าหน้าที่เห็นได้เมื่อเปิดสิทธิ์)</label>
                            <input type="text" name="note" class="form-control" maxlength="500" placeholder="เช่น รอบเดือน ม.ค. 2570">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">บันทึกรายชื่อเข้าคิว</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal: แก้ไขคิวผู้มีสิทธิ์ยืมเงิน --}}
@if($canEdit)
<div class="modal fade" id="editLoanQueueModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary"><i class="fas fa-pen me-2"></i>แก้ไขคิวผู้มีสิทธิ์ยืมเงิน</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editLoanQueueForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="small text-muted">เจ้าหน้าที่</div>
                        <div class="fw-bold text-dark" id="edit_queue_name"></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-semibold">ลำดับคิว <span class="text-danger">*</span></label>
                            <input type="number" name="queue_no" id="edit_queue_no" class="form-control" min="1" required>
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-semibold">สถานะ <span class="text-danger">*</span></label>
                            <select name="status" id="edit_queue_status" class="form-select" required>
                                <option value="waiting">รอคิว</option>
                                <option value="open">เปิดสิทธิ์ให้ยืม</option>
                                <option value="used">ใช้สิทธิ์แล้ว</option>
                                <option value="suspended">ระงับ / ข้ามคิว</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" id="edit_queue_note" class="form-control" maxlength="500">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@include('smartdata.welfare.partials._staff_search_js')
<script>
function toggleQueueNotifyOption() {
    const sel = document.getElementById('queue_status');
    const wrap = document.getElementById('queueNotifyWrap');
    if (!sel || !wrap) return;
    wrap.style.display = sel.value === 'open' ? '' : 'none';
}

function openEditLoanQueueModal(item) {
    document.getElementById('editLoanQueueForm').action = `{{ route('welfare.loan_queues.update', ':id') }}`.replace(':id', item.id);
    document.getElementById('edit_queue_name').textContent = item.full_name || '';
    document.getElementById('edit_queue_no').value = item.queue_no || 1;
    document.getElementById('edit_queue_status').value = item.status || 'waiting';
    document.getElementById('edit_queue_note').value = item.note || '';
    new bootstrap.Modal(document.getElementById('editLoanQueueModal')).show();
}

document.addEventListener('DOMContentLoaded', function() {
    toggleQueueNotifyOption();

    if (document.getElementById('queueStaffSearchInput')) {
        initWelfareStaffSearch({
            inputId: 'queueStaffSearchInput',
            resultsId: 'queueStaffSearchResults',
            clearBtnId: 'queueStaffSearchClear',
            onSelect: (item) => {
                document.getElementById('queue_user_id').value = item.user_id || '';
                document.getElementById('queue_cid').value = item.cid || '';
                document.getElementById('queue_full_name').value = item.name || '';
                document.getElementById('queue_position').value = item.position || '';
                document.getElementById('queue_department').value = item.department || '';
            }
        });
    }
});
</script>
@endpush
