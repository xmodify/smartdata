@extends('layouts.module')

@section('title', 'SmartData | แบบประเมินเวชระเบียน AN ' . $case->an)

@push('styles')
@include('smartdata.mra.partials._form_styles')
@endpush

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <a href="{{ route('mra.ipd') }}" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left me-1"></i>กลับ</a>
            <span class="ms-2 fw-bold fs-5">{{ !empty($isPostCreate) ? 'ตรวจซ้ำ (Post-Audit) ' : 'แบบประเมิน' }}เวชระเบียนผู้ป่วยใน AN {{ $case->an }}</span>
            @if (!empty($isPostCreate))
                <span class="badge bg-warning text-dark ms-2">Post-Audit (ตรวจซ้ำ)</span>
            @elseif ($audit)
                <span class="badge bg-info ms-2">แก้ไข {{ $audit->audit_stage === 'post' ? 'Post-Audit' : 'Pre-Audit' }} (ตรวจเมื่อ {{ DateThai($audit->audit_date->format('Y-m-d')) }} โดย {{ $audit->auditor_name }})</span>
            @endif
        </div>
    </div>

    @include('smartdata.mra.ipd.partials._form_content')
</div>
@endsection

@push('scripts')
@include('layouts.partials._staff_search')
@include('smartdata.mra.partials._form_js')
<script>
    window.initMraAuditForm(document, { type: 'ipd', ajax: false });
</script>
@endpush
