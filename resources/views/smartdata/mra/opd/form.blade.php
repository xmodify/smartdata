@extends('layouts.module')

@section('title', 'SmartData | แบบประเมินเวชระเบียนผู้ป่วยนอก VN ' . $case->vn)

@push('styles')
@include('smartdata.mra.partials._form_styles')
@endpush

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('mra.opd') }}" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left me-1"></i>กลับ</a>
            <span class="fw-bold fs-5">{{ !empty($isPostCreate) ? 'ตรวจซ้ำ (Post-Audit) ' : 'แบบประเมิน' }}เวชระเบียนผู้ป่วยนอก VN {{ $case->vn }}</span>
            @if (!empty($case->is_er))
                <span class="badge bg-danger">ER</span>
            @endif
            @if (!empty($case->an))
                <span class="badge bg-warning text-dark">Admit AN {{ $case->an }}</span>
            @endif
            @if (!empty($isPostCreate))
                <span class="badge bg-warning text-dark">Post-Audit (ตรวจซ้ำ)</span>
            @elseif ($audit)
                <span class="badge bg-info">แก้ไข {{ $audit->audit_stage === 'post' ? 'Post-Audit' : 'Pre-Audit' }} (ตรวจเมื่อ {{ DateThai($audit->audit_date->format('Y-m-d')) }} โดย {{ $audit->auditor_name }})</span>
            @endif
        </div>
        @php $canPrint = auth()->user()->canModule('mra.opd', 'create'); @endphp
        <a @unless($canPrint) data-mra-deny="พิมพ์ OPD Card" @endunless href="{{ route('mra.opd.card', $case->vn) }}" target="_blank" class="btn btn-sm btn-outline-secondary {{ $canPrint ? '' : 'opacity-50' }}"><i class="fa-solid fa-print me-1"></i>พิมพ์ OPD Card</a>
    </div>

    @include('smartdata.mra.opd.partials._form_content')
</div>
@endsection

@push('scripts')
@include('layouts.partials._staff_search')
@include('smartdata.mra.partials._form_js')
@include('smartdata.mra.partials._no_permission', ['label' => 'ผู้ป่วยนอก (OPD)'])
<script>
    window.initMraAuditForm(document, { type: 'opd', ajax: false });
</script>
@endpush
