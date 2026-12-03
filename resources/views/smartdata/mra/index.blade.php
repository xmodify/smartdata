@extends('layouts.module')

@section('title', 'SmartData | Audit เวชระเบียน (' . strtoupper($type) . ')')

@section('content')
<div class="container-fluid px-1 px-md-2">
    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="rounded-4 d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 48px; height: 48px; background: var(--module-gradient);">
            <i class="fas {{ $type === 'ipd' ? 'fa-bed-pulse' : 'fa-hospital-user' }} fa-lg"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0 text-dark">ระบบ Audit เวชระเบียน (MRA) — {{ $type === 'ipd' ? 'ผู้ป่วยใน (IPD)' : 'ผู้ป่วยนอก (OPD)' }}</h4>
            <p class="text-muted small mb-0">ตรวจสอบและประเมินความสมบูรณ์ของเวชระเบียนตามเกณฑ์มาตรฐาน</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 72px; height: 72px; background: #ffe4e6; color: #e11d48;">
            <i class="fas fa-folder-open fa-2x"></i>
        </div>
        <h5 class="fw-bold text-dark mb-2">โมดูล Audit เวชระเบียน ({{ strtoupper($type) }}) พร้อมรองรับการพัฒนาต่อ</h5>
        <p class="text-muted small mb-0 mx-auto" style="max-width: 540px;">
            โครงสร้างสิทธิ์การเข้าถึง (ดู / เพิ่ม / แก้ไข / ลบ) และหน้า Template มาตรฐานถูกจัดเตรียมไว้เรียบร้อยแล้ว สามารถเพิ่มแบบประเมินและตารางบันทึกผล Audit ได้ทันที
        </p>
    </div>
</div>
@endsection
