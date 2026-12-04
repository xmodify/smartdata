@extends('layouts.module')

@section('title', 'ประวัติแก้ไข/ลบรายการบัญชีสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $scopeLabels = [
        \App\Models\WelfareAccount::SCOPE_GENERAL => 'สมุดบัญชีรับ-จ่าย',
        \App\Models\WelfareAccount::SCOPE_LOAN    => 'สมุดบัญชีเงินยืม',
        \App\Models\WelfareAccount::SCOPE_CASH    => 'สมุดบัญชีเงินสด',
    ];
    $bookModule = [
        \App\Models\WelfareAccount::SCOPE_GENERAL => 'welfare.index',
        \App\Models\WelfareAccount::SCOPE_LOAN    => 'welfare.loan_book',
        \App\Models\WelfareAccount::SCOPE_CASH    => 'welfare.cash_book',
    ];
    $fieldLabels = [
        'account_id'  => 'บัญชี',
        'category_id' => 'หมวดหมู่',
        'tx_type'     => 'ประเภท',
        'tx_date'     => 'วันที่',
        'tx_time'     => 'เวลา',
        'amount'      => 'จำนวนเงิน',
        'title'       => 'รายการ',
        'ref_no'      => 'เลขที่อ้างอิง',
        'note'        => 'หมายเหตุ',
    ];
    // แปลงค่าดิบในประวัติให้อ่านง่าย
    $display = function (string $field, $value) use ($accountNames, $categoryNames) {
        if ($value === null || $value === '') return '-';
        return match ($field) {
            'account_id'  => $accountNames[$value] ?? "#{$value}",
            'category_id' => $categoryNames[$value] ?? "#{$value}",
            'tx_type'     => $value === 'income' ? 'รายรับ' : 'รายจ่าย',
            'tx_date'     => DateThai($value),
            'tx_time'     => substr((string) $value, 0, 5),
            'amount'      => number_format((float) $value, 2),
            default       => $value,
        };
    };
    $actionBadge = [
        'update'  => 'bg-primary-subtle text-primary',
        'delete'  => 'bg-danger-subtle text-danger',
        'restore' => 'bg-success-subtle text-success',
    ];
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

    <div class="welfare-header-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="fas fa-clock-rotate-left me-2" style="color:#475569;"></i>ประวัติแก้ไข/ลบรายการบัญชี
                </h5>
                <div class="text-muted small">
                    บันทึกอัตโนมัติทุกครั้งที่มีการแก้ไข ลบ หรือกู้คืนรายการในสมุดบัญชีสวัสดิการ (รายการที่ลบยังเก็บไว้และกู้คืนได้)
                </div>
            </div>
            <form method="GET" class="d-flex flex-wrap gap-2">
                <select name="scope" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="">ทุกสมุดบัญชี</option>
                    @foreach($visibleScopes as $s)
                        <option value="{{ $s }}" {{ $scope === $s ? 'selected' : '' }}>{{ $scopeLabels[$s] }}</option>
                    @endforeach
                </select>
                <select name="action" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="">ทุกการกระทำ</option>
                    <option value="update" {{ $action === 'update' ? 'selected' : '' }}>แก้ไข</option>
                    <option value="delete" {{ $action === 'delete' ? 'selected' : '' }}>ลบ</option>
                    <option value="restore" {{ $action === 'restore' ? 'selected' : '' }}>กู้คืน</option>
                </select>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:140px;">วันเวลา</th>
                            <th style="width:90px;">การกระทำ</th>
                            <th>รายการ / สมุด</th>
                            <th>รายละเอียดการเปลี่ยนแปลง</th>
                            <th style="width:150px;">ผู้กระทำ</th>
                            <th style="width:100px;" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $tx = $log->transaction;
                                $txScope = $tx?->account?->account_scope;
                                $canRestore = $log->action === 'delete'
                                    && $tx?->trashed()
                                    && $tx->loan_id === null && $tx->claim_id === null
                                    && auth()->user()->canModule($bookModule[$txScope] ?? 'welfare.index', 'delete');
                            @endphp
                            <tr>
                                <td class="small">{{ DateThai($log->created_at) }}</td>
                                <td><span class="badge {{ $actionBadge[$log->action] ?? 'bg-light text-dark' }}">{{ $log->actionLabel() }}</span></td>
                                <td>
                                    <div class="fw-semibold">{{ $tx?->title ?? '-' }}</div>
                                    <div class="text-muted small">
                                        {{ $scopeLabels[$txScope] ?? '-' }}
                                        @if($tx?->transfer_group) · <span class="badge bg-light text-dark border">โอนระหว่างบัญชี</span>@endif
                                        @if($tx?->loan_id) · <span class="badge bg-light text-dark border">ใบยืม</span>@endif
                                        @if($tx?->claim_id) · <span class="badge bg-light text-dark border">ใบเบิก</span>@endif
                                    </div>
                                </td>
                                <td class="small">
                                    @if($log->action === 'update')
                                        @foreach($log->new_values ?? [] as $field => $newValue)
                                            @continue(!isset($fieldLabels[$field]))
                                            <div>
                                                <span class="text-muted">{{ $fieldLabels[$field] }}:</span>
                                                <span class="text-danger text-decoration-line-through">{{ $display($field, $log->old_values[$field] ?? null) }}</span>
                                                <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                                <span class="text-success fw-semibold">{{ $display($field, $newValue) }}</span>
                                            </div>
                                        @endforeach
                                    @else
                                        @php $snap = $log->old_values ?? $log->new_values ?? []; @endphp
                                        {{ $display('tx_type', $snap['tx_type'] ?? null) }}
                                        {{ $display('amount', $snap['amount'] ?? null) }} บาท
                                        · {{ $display('account_id', $snap['account_id'] ?? null) }}
                                        · {{ $display('tx_date', $snap['tx_date'] ?? null) }}
                                    @endif
                                </td>
                                <td class="small">{{ $log->user?->name ?? 'ระบบ' }}</td>
                                <td class="text-center">
                                    @if($canRestore)
                                        <form method="POST" action="{{ route('welfare.transactions.restore', $tx->id) }}" class="m-0"
                                              onsubmit="return confirm('{{ $tx->transfer_group ? 'กู้คืนคู่รายการโอนทั้ง 2 ฝั่งหรือไม่?' : 'กู้คืนรายการนี้กลับเข้าสมุดบัญชีหรือไม่?' }}');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-rotate-left me-1"></i>กู้คืน
                                            </button>
                                        </form>
                                    @elseif($log->action === 'delete' && $tx?->trashed() && ($tx->loan_id || $tx->claim_id))
                                        <span class="text-muted small" title="จัดการผ่านเมนูใบยืม/ใบเบิก">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">ยังไม่มีประวัติการแก้ไขหรือลบ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $logs->links() }}</div>
        </div>
    </div>
</div>
@endsection
