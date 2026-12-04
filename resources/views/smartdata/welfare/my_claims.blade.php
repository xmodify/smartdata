@extends('layouts.module')

@section('title', 'ขอเบิกเงินสวัสดิการของฉัน')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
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

    <div class="welfare-header-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="fas fa-hand-holding-heart me-2" style="color:#0f766e;"></i>ขอเบิกเงินสวัสดิการ / รายการของฉัน
                </h5>
                <div class="text-muted small">
                    เจ้าหน้าที่โรงพยาบาลทุกคนมีสิทธิ์ยื่นขอเบิกสวัสดิการ (เยี่ยมไข้ คลอดบุตร ฌาปนกิจ ฯลฯ) · ผู้ใช้: <strong>{{ $staffProfile['name'] }}</strong>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                        style="background:#0f766e; border-radius:9px;"
                        data-bs-toggle="modal" data-bs-target="#myClaimModal">
                    <i class="fas fa-plus-circle me-1"></i> ยื่นขอเบิกสวัสดิการ
                </button>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">รอพิจารณา</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['pending'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">อนุมัติแล้วรอรับเงิน</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ $stats['approved'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">ได้รับเบิกแล้ว</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $stats['paid_count'] }} <span class="fs-6 fw-normal text-muted">ครั้ง</span></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">ยอดเบิกรวมที่ได้รับ</div>
                <div class="fs-4 fw-bold" style="color:#0f766e;">{{ number_format($stats['paid_total'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span></div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="border-radius:16px 16px 0 0;">
            <h6 class="fw-bold mb-0" style="color:#0f766e;"><i class="fas fa-clock-rotate-left me-2"></i>ประวัติการขอเบิกสวัสดิการของฉัน</h6>
            <span class="badge bg-light text-dark border">{{ $claims->count() }} รายการ</span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="width:100%">
                    <thead>
                        <tr>
                            <th>เลขที่ / วันที่ยื่น</th>
                            <th>ประเภทสวัสดิการ / รายละเอียด</th>
                            <th class="text-end">ขอเบิก / อนุมัติ</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-center">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($claims as $claim)
                            <tr>
                                <td>
                                    <div class="fw-bold" style="color:#0f766e;">{{ $claim->claim_no }}</div>
                                    <div class="text-muted small">{{ DateThai($claim->claim_date->format('Y-m-d')) }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 mb-1">
                                        {{ $claim->category?->name ?? 'สวัสดิการทั่วไป' }}
                                    </span>
                                    <div class="text-dark">{{ $claim->purpose }}</div>
                                    @if($claim->approval_note)
                                        <div class="small {{ $claim->status === 'rejected' ? 'text-danger' : 'text-muted' }}">ความเห็น: {{ $claim->approval_note }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="small text-muted">ขอเบิก: {{ number_format((float)$claim->requested_amount, 2) }}</div>
                                    <div class="fw-bold text-dark">
                                        อนุมัติ: {{ $claim->approved_amount !== null ? number_format((float)$claim->approved_amount, 2) : '-' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $claim->statusBadgeClass() }} px-2.5 py-1.5" style="border-radius:8px; font-size:0.75rem;">
                                        {{ $claim->statusLabel() }}
                                    </span>
                                    @if($claim->returnStatus())
                                        <div class="mt-1">
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size:0.68rem;">เบิกแบบต้องคืน</span>
                                            <span class="badge {{ $claim->returnStatusBadgeClass() }}" style="font-size:0.68rem;">{{ $claim->returnStatusLabel() }}</span>
                                        </div>
                                        @if($claim->outstandingReturn() > 0)
                                            <div class="text-danger fw-semibold" style="font-size:0.72rem;">ค้างคืน {{ number_format($claim->outstandingReturn(), 2) }} บาท</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('welfare.claims.print', $claim->id) }}" target="_blank"
                                           class="btn btn-outline-primary btn-sm py-0.5 px-2">
                                            <i class="fas fa-print me-1"></i>พิมพ์ใบเบิก
                                        </a>
                                        @if($claim->status === 'pending')
                                            @php
                                                $myClaimPayload = [
                                                    'id'                   => $claim->id,
                                                    'claim_no'             => $claim->claim_no,
                                                    'category_id'          => $claim->category_id,
                                                    'requester_position'   => $claim->requester_position,
                                                    'requester_department' => $claim->requester_department,
                                                    'requester_phone'      => $claim->requester_phone,
                                                    'requested_amount'     => (float) $claim->requested_amount,
                                                    'purpose'              => $claim->purpose,
                                                ];
                                            @endphp
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2" title="แก้ไขคำขอ"
                                                    onclick='openEditMyClaimModal(@json($myClaimPayload))'>
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <form action="{{ route('welfare.my_claims.cancel', $claim->id) }}" method="POST" class="m-0"
                                                  onsubmit="return confirm('ยืนยันยกเลิกคำขอเบิก {{ $claim->claim_no }} หรือไม่?');">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ยกเลิกคำขอ">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-hand-holding-heart fa-2x mb-2 opacity-25 d-block"></i>
                                    ยังไม่มีประวัติการขอเบิกสวัสดิการ กดปุ่ม <strong>"ยื่นขอเบิกสวัสดิการ"</strong> ด้านบนเพื่อเริ่มต้น
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal: ยื่นขอเบิกสวัสดิการด้วยตนเอง --}}
<div class="modal fade" id="myClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;"><i class="fas fa-hand-holding-heart me-2"></i>ยื่นคำขอเบิกเงินสวัสดิการ</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.my_claims.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล <span class="text-danger">*</span></label>
                            <input type="text" name="requester_name" class="form-control" value="{{ $staffProfile['name'] }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="requester_position" class="form-control" value="{{ $staffProfile['position'] }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="requester_department" class="form-control" value="{{ $staffProfile['department'] }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="requester_phone" class="form-control" value="{{ $staffProfile['phone'] }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ประเภทสวัสดิการที่ขอเบิก</label>
                            <select name="category_id" class="form-select">
                                <option value="">-- เลือกประเภทสวัสดิการ --</option>
                                @foreach($claimCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">จำนวนเงินที่ขอเบิก (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="requested_amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายละเอียด / เหตุผลการขอเบิก <span class="text-danger">*</span></label>
                            <textarea name="purpose" rows="3" class="form-control" required placeholder="ระบุรายละเอียด เช่น ขอเบิกสวัสดิการคลอดบุตร / เยี่ยมไข้ / ช่วยงานฌาปนกิจ"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">
                        <i class="fas fa-paper-plane me-1"></i> ส่งคำขอเบิก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: แก้ไขคำขอเบิกของฉัน (เฉพาะรอพิจารณา) --}}
<div class="modal fade" id="editMyClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;"><i class="fas fa-pen me-2"></i>แก้ไขคำขอเบิก <span id="emcNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editMyClaimForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="requester_position" id="emc_position" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="requester_department" id="emc_department" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="requester_phone" id="emc_phone" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ประเภทสวัสดิการที่ขอเบิก</label>
                            <select name="category_id" id="emc_category_id" class="form-select">
                                <option value="">-- เลือกประเภทสวัสดิการ --</option>
                                @foreach($claimCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">จำนวนเงินที่ขอเบิก (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="requested_amount" id="emc_amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายละเอียด / เหตุผลการขอเบิก <span class="text-danger">*</span></label>
                            <textarea name="purpose" id="emc_purpose" rows="3" class="form-control" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditMyClaimModal(c) {
    document.getElementById('editMyClaimForm').action = `{{ route('welfare.my_claims.update', ':id') }}`.replace(':id', c.id);
    document.getElementById('emcNo').textContent = c.claim_no;
    document.getElementById('emc_position').value = c.requester_position || '';
    document.getElementById('emc_department').value = c.requester_department || '';
    document.getElementById('emc_phone').value = c.requester_phone || '';
    document.getElementById('emc_category_id').value = c.category_id || '';
    document.getElementById('emc_amount').value = c.requested_amount;
    document.getElementById('emc_purpose').value = c.purpose || '';
    new bootstrap.Modal(document.getElementById('editMyClaimModal')).show();
}
</script>
@endpush
