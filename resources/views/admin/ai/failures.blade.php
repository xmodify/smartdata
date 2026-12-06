@extends('layouts.admin')

@section('title', 'คำถามที่ดองกี้ตอบพลาด - SmartData')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
@endpush

@section('content')
@php
    $kindColor = ['error' => 'danger', 'refused' => 'dark', 'empty' => 'warning', 'repaired' => 'info', 'thumbs_down' => 'secondary'];
    $statusColor = ['new' => 'primary', 'reviewed' => 'info', 'fixed' => 'success', 'ignored' => 'secondary'];
@endphp
<div class="container-fluid py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <div class="mb-3">
        <h4 class="fw-bold mb-1"><i class="fas fa-bug text-danger me-2"></i>คำถามที่ดองกี้ตอบพลาด</h4>
        <div class="text-muted small">
            เก็บเฉพาะเคสที่ผิดปกติ (SQL ผิดพลาด ถูกปฏิเสธ ผลว่าง ต้องแก้ SQL หรือผู้ใช้กด "คำตอบไม่ถูกต้อง") — ไม่เก็บผลลัพธ์ข้อมูล
            ใส่ "SQL ที่ถูกต้อง" ในเคสที่ตรวจแล้ว เพื่อใช้เป็นเฉลยทดสอบเทียบโมเดล (เช่น ตอน GB10 มาถึง) และเป็นตัวอย่างให้โมดูลนั้น
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ทั้งหมด</div><div class="fs-2 fw-bold">{{ $stats['total'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ยังไม่ตรวจ</div><div class="fs-2 fw-bold text-primary">{{ $stats['new'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">มีเฉลย SQL แล้ว</div><div class="fs-2 fw-bold text-success">{{ $stats['with_expected'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small mb-1">แยกตามประเภท</div>
            @forelse($byKind as $k => $n)<span class="badge bg-{{ $kindColor[$k] ?? 'secondary' }} me-1">{{ \App\Models\AiFailureLog::KINDS[$k] ?? $k }} {{ $n }}</span>@empty<span class="text-muted small">-</span>@endforelse
        </div></div></div>
    </div>

    @if($byModule->count() || $byModel->count())
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="fw-bold small mb-2">โมดูลที่พลาดบ่อย</div>
            @foreach($byModule as $m)<span class="badge bg-light text-dark border me-1 mb-1">{{ $m->module_code ?: '-' }} · {{ $m->n }}</span>@endforeach
        </div></div></div>
        <div class="col-12 col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="fw-bold small mb-2">โมเดลที่ตอบพลาด</div>
            @foreach($byModel as $m)<span class="badge bg-light text-dark border me-1 mb-1">{{ $m->model }} · {{ $m->n }}</span>@endforeach
        </div></div></div>
    </div>
    @endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-6 col-md-2">
            <select name="kind" class="form-select"><option value="">ทุกประเภท</option>
                @foreach(\App\Models\AiFailureLog::KINDS as $k => $label)<option value="{{ $k }}" @selected(($filters['kind'] ?? '') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="module_code" class="form-select"><option value="">ทุกโมดูล</option>
                @foreach($modules as $m)<option value="{{ $m }}" @selected(($filters['module_code'] ?? '') === $m)>{{ $m }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="status" class="form-select"><option value="">ทุกสถานะ</option>
                @foreach(\App\Models\AiFailureLog::STATUSES as $k => $label)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="provider" class="form-select"><option value="">ทุกผู้ให้บริการ</option>
                @foreach(['gb10' => 'GB10', 'gemini' => 'Gemini', 'bms' => 'BMS'] as $k => $label)<option value="{{ $k }}" @selected(($filters['provider'] ?? '') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> ค้นหา</button></div>
    </form>

    <div class="card border-0 shadow-sm" style="border-radius: 15px;">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="table-failures" style="width: 100%">
                    <thead>
                        <tr>
                            <th>#</th><th>วันที่</th><th>ประเภท</th><th>โมดูล</th><th>คำถาม</th><th>โมเดล</th><th>สถานะ</th><th>เฉลย</th><th class="no-export">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $r)
                        <tr>
                            <td>{{ $r->id }}</td>
                            <td data-order="{{ $r->created_at?->format('Y-m-d H:i:s') }}">{{ $r->created_at ? DateThai($r->created_at->format('Y-m-d')) . ' ' . $r->created_at->format('H:i') : '-' }}</td>
                            <td><span class="badge bg-{{ $kindColor[$r->kind] ?? 'secondary' }}">{{ \App\Models\AiFailureLog::KINDS[$r->kind] ?? $r->kind }}</span>@if($r->repair_rounds)<div class="small text-muted">แก้ {{ $r->repair_rounds }} รอบ</div>@endif</td>
                            <td>{{ $r->module_code ?: '-' }}</td>
                            <td style="max-width: 380px; white-space: normal;">{{ $r->question }}</td>
                            <td class="small">{{ $r->model ?: '-' }}<div class="text-muted">{{ $r->provider }}</div></td>
                            <td><span class="badge bg-{{ $statusColor[$r->status] ?? 'secondary' }}">{{ \App\Models\AiFailureLog::STATUSES[$r->status] ?? $r->status }}</span></td>
                            <td>{!! $r->expected_sql ? '<i class="fas fa-check-circle text-success"></i>' : '<span class="text-muted">-</span>' !!}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#failModal{{ $r->id }}"><i class="fas fa-search"></i></button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach($rows as $r)
<div class="modal fade" id="failModal{{ $r->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.ai.failures.update', $r->id) }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">เคส #{{ $r->id }} — {{ \App\Models\AiFailureLog::KINDS[$r->kind] ?? $r->kind }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><div class="small text-muted">คำถาม</div><div>{{ $r->question }}</div></div>
                    @if($r->reason)<div class="mb-2"><div class="small text-muted">สาเหตุ / หมายเหตุผู้ใช้</div><div class="text-danger small" style="white-space: pre-wrap;">{{ $r->reason }}</div></div>@endif
                    @if($r->first_sql)<div class="mb-2"><div class="small text-muted">SQL แรกที่โมเดลสร้าง</div><pre class="bg-light p-2 small mb-0" style="white-space: pre-wrap;">{{ $r->first_sql }}</pre></div>@endif
                    @if($r->final_sql && $r->final_sql !== $r->first_sql)<div class="mb-2"><div class="small text-muted">SQL สุดท้ายที่ใช้</div><pre class="bg-light p-2 small mb-0" style="white-space: pre-wrap;">{{ $r->final_sql }}</pre></div>@endif
                    <hr>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">SQL ที่ถูกต้อง (เฉลย)</label>
                        <textarea name="expected_sql" rows="5" class="form-control font-monospace" placeholder="SELECT ... (ไม่ต้องใส่ข้อมูลส่วนบุคคล)">{{ $r->expected_sql }}</textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">สถานะ</label>
                            <select name="status" class="form-select">
                                @foreach(\App\Models\AiFailureLog::STATUSES as $k => $label)<option value="{{ $k }}" @selected($r->status === $k)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">หมายเหตุผู้ดูแล</label>
                            <input type="text" name="admin_note" class="form-control" value="{{ $r->admin_note }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="submit" form="failDel{{ $r->id }}" class="btn btn-outline-danger" onclick="return confirm('ลบเคสนี้?')"><i class="fas fa-trash me-1"></i> ลบ</button>
                    <div><button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button> <button type="submit" class="btn btn-primary">บันทึก</button></div>
                </div>
            </form>
            <form id="failDel{{ $r->id }}" method="POST" action="{{ route('admin.ai.failures.destroy', $r->id) }}">@csrf @method('DELETE')</form>
        </div>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
<script>
$(document).ready(function() {
    $('#table-failures').DataTable({
        dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
            className: 'btn btn-success',
            title: 'คำถามที่ดองกี้ตอบพลาด',
            exportOptions: { columns: ':not(.no-export)' }
        }],
        language: {
            search: "ค้นหา:", lengthMenu: "แสดง _MENU_ รายการ",
            info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
            infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ", zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา", emptyTable: "ยังไม่มีเคสที่ตอบพลาด",
            paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
        },
        order: [[0, 'desc']], pageLength: 10, responsive: true
    });
});
</script>
@endpush
