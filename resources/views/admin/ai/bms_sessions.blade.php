@extends('layouts.admin')

@section('title', 'BMS Session (HOSxP) - SmartData')

@section('content')
<div class="container-fluid py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-shield-alt text-primary me-2"></i>BMS Session Pool (HOSxP)</h4>
            <div class="text-muted small">Session ที่ได้จากการเปิด SmartData ผ่านโปรแกรม HOSxP — ใช้เรียก BMS Cloud AI เมื่อเลือก Provider "BMS Session" หรือใช้เป็นระบบสำรองเมื่อโควตา Gemini เต็ม</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="{{ route('admin.ai.bms_sessions.sync') }}">@csrf
                <button class="btn btn-primary rounded-pill"><i class="fas fa-sync-alt me-1"></i> ตรวจสอบสถานะสด</button>
            </form>
            <form method="POST" action="{{ route('admin.ai.bms_sessions.purge') }}" onsubmit="return confirm('ลบ session ที่หมดอายุทั้งหมด?')">@csrf
                <button class="btn btn-outline-danger rounded-pill"><i class="fas fa-trash me-1"></i> ลบที่หมดอายุ</button>
            </form>
        </div>
    </div>

    <div class="alert alert-info border-0 small">
        <i class="fas fa-microchip me-1"></i> ตัวให้บริการ AI ตอนนี้: <strong>{{ strtoupper($current["provider"]) }}</strong>
        — Fast: <code>{{ $current["fast"] }}</code> • Deep: <code>{{ $current["deep"] }}</code>
        @if($current["provider"] === 'gemini' && !empty($current["fallback"]))
            • <span class="badge bg-success">สำรองอัตโนมัติ BMS เปิดอยู่</span>
        @endif
        <span class="text-muted">(แอดมินเห็นชื่อโมเดลที่ตอบใต้คำตอบดองกี้ทุกข้อ)</span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ทั้งหมด</div><div class="fs-2 fw-bold">{{ $stats['total'] }}</div></div></div></div>
        <div class="col-6 col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">พร้อมใช้งาน</div><div class="fs-2 fw-bold text-success">{{ $stats['active'] }}</div></div></div></div>
        <div class="col-6 col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">หมดอายุ</div><div class="fs-2 fw-bold text-danger">{{ $stats['expired'] }}</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="fw-bold mb-1">URL สำหรับตั้งใน HOSxP (System Setting → Dashboard Setting)</div>
            <div class="input-group">
                <input type="text" id="bmsLaunchUrl" class="form-control font-monospace" value="{{ $launchUrl }}" readonly>
                <button class="btn btn-primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('bmsLaunchUrl').value); this.textContent='คัดลอกแล้ว'">คัดลอก URL</button>
            </div>
            <div class="small text-muted mt-1">เมื่อเปิดจาก HOSxP ระบบจะรับ bms-session-id มาเก็บในตารางนี้ (ไม่ใช้เลขบัตรประชาชน ไม่ login อัตโนมัติ)</div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>#</th><th>สถานะ</th><th>ผู้ใช้ HOSxP</th><th>Session ID</th><th>รพ.</th><th>หมดอายุ</th><th>ใช้งานล่าสุด</th><th>ใช้เรียก AI (ครั้ง)</th><th>โควตา token</th><th></th></tr></thead>
                    <tbody>
                    @forelse($sessions as $s)
                        @php $ok = $s->is_active === 'Y' && (!$s->expires_at || $s->expires_at->isFuture()); @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="badge {{ $ok ? 'bg-success' : 'bg-secondary' }}">{{ $ok ? 'พร้อมใช้งาน' : 'หมดอายุ' }}</span></td>
                            <td>{{ $s->user_name ?: '-' }}<div class="small text-muted">{{ $s->department }}</div></td>
                            <td class="font-monospace small">{{ $s->maskedId() }}</td>
                            <td>{{ $s->hospital_code ?: '-' }}</td>
                            <td data-order="{{ $s->expires_at?->format('Y-m-d H:i:s') }}">{{ $s->expires_at ? DateThai($s->expires_at->format('Y-m-d')) . ' ' . $s->expires_at->format('H:i') : '-' }}<div class="small text-muted">{{ $s->expires_at?->diffForHumans() }}</div></td>
                            <td>{{ $s->last_used_at?->diffForHumans() ?: '-' }}</td>
                            <td>{{ number_format($s->use_count) }}</td>
                            <td class="small">@php $u = $usage[$s->id] ?? null; $p = $u ? max($u["hour_pct"], $u["day_pct"]) : null; @endphp @if($u)<span class="badge {{ $p >= 90 ? "bg-danger" : ($p >= 70 ? "bg-warning text-dark" : "bg-success") }}">ชม. {{ rtrim(rtrim(number_format($u["hour_pct"], 1), "0"), ".") }}% • วัน {{ rtrim(rtrim(number_format($u["day_pct"], 1), "0"), ".") }}%</span>@if($u["exempt"])<div class="text-muted">ไม่จำกัด</div>@endif @else <span class="text-muted">-</span> @endif</td>
                            <td>
                                <form method="POST" action="{{ route('admin.ai.bms_sessions.destroy', $s->id) }}" onsubmit="return confirm('ลบ session นี้?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">ยังไม่มี Session — เปิดผ่าน HOSxP หรือใช้คำสั่ง <code>php artisan bms:add-session &lt;id&gt;</code></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
