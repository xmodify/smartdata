@extends('layouts.admin')

@section('title', 'จัดการคลังความรู้ AI (RAG & Vector) - SmartData')

@push('styles')
<style>
    .kb-tabs { overflow-x: auto; scrollbar-width: none; }
    .kb-tabs::-webkit-scrollbar { display: none; }
    .kb-tabs .nav-link { white-space: nowrap; font-weight: 600; }
    .kb-module-strip .kb-chip {
        display: inline-flex; align-items: center; gap: .25rem;
        padding: .35rem .75rem; border-radius: 999px; border: 1px solid #e2e8f0;
        background: #fff; color: #334155; font-size: .82rem; text-decoration: none;
    }
    .kb-module-strip .kb-chip:hover { border-color: #94a3b8; }
    .kb-module-strip .kb-chip.active { background: #0f172a; border-color: #0f172a; color: #fff; }
    .kb-module-strip .kb-chip.active i { color: #fff !important; }
    .kb-module-strip .kb-chip-empty:not(.active) { border-style: dashed; border-color: #fca5a5; background: #fff7f7; }
    .kb-chip-count { font-weight: 700; font-size: .75rem; opacity: .8; margin-left: .15rem; }
    /* Upload modal */
    .kb-upload .kb-label { font-weight: 600; color: #1e293b; font-size: .9rem; margin-bottom: .35rem; }
    .kb-upload .kb-input { border: 1px solid #cbd5e1; border-radius: .6rem; padding: .6rem .8rem; font-size: 1rem; background: #fff; }
    .kb-upload .kb-input:focus { border-color: #198754; box-shadow: 0 0 0 .2rem rgba(25,135,84,.15); }
    .kb-upload .form-text { font-size: .8rem; color: #64748b; }
    .kb-drop {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .25rem;
        width: 100%; padding: 1.75rem 1rem; border: 2px dashed #cbd5e1; border-radius: 1rem;
        background: #f8fafc; cursor: pointer; text-align: center; transition: border-color .15s, background .15s;
    }
    .kb-drop:hover, .kb-drop.dragover { border-color: #198754; background: #f0fdf4; }
    .kb-drop.has-file { border-style: solid; border-color: #198754; background: #f0fdf4; }
    .kb-drop-icon { font-size: 2rem; color: #94a3b8; }
    .kb-drop.has-file .kb-drop-icon { color: #198754; }
    .kb-drop-title { font-weight: 600; color: #1e293b; word-break: break-all; }
    .kb-drop-hint { font-size: .8rem; color: #64748b; }
    .kb-drop.is-invalid { border-color: #dc3545; background: #fff5f5; }
    .kb-drop.is-invalid .kb-drop-hint { color: #dc3545; font-weight: 600; }
    @media (max-width: 767.98px) {
        .kb-module-strip { flex-wrap: nowrap !important; overflow-x: auto; scrollbar-width: none; padding-bottom: 2px; }
        .kb-module-strip::-webkit-scrollbar { display: none; }
        .kb-module-strip .kb-chip { flex: 0 0 auto; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-muted"><i class="fas fa-home me-1"></i>Admin</a></li>
                    <li class="breadcrumb-item active" aria-current="page">จัดการคลังความรู้ AI</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fas fa-book-medical text-success me-2"></i>ฐานความรู้ AI (RAG & Vector Training)
            </h2>
            <p class="text-muted small mb-0">อัปโหลดคู่มือมาตรฐาน CPG, SOP, วิสัยทัศน์และนโยบายโรงพยาบาล แยกตามโมดูลเพื่อฝึกสอนดองกี้ AI Copilot (พร้อมรองรับ DGX Spark)</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-info rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#testSearchModal">
                <i class="fas fa-search me-1"></i> ทดสอบสืบค้น Vector
            </button>
            <button type="button" class="btn btn-outline-warning rounded-pill px-3 text-dark" onclick="confirmReEmbedAll()">
                <i class="fas fa-sync-alt me-1"></i> Re-Embed ทั้งหมด
            </button>
            <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="fas fa-plus-circle me-1"></i> อัปโหลดเอกสารใหม่
            </button>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif
    @if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>{{ session('warning') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
        <i class="fas fa-times-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if($modelChange['modules'] || $modelChange['docs'])
    <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4" role="alert">
        <div class="fw-bold"><i class="fas fa-triangle-exclamation me-2"></i>โมเดล Embedding เปลี่ยนเป็น <code>{{ $schemaVectors['embed_model'] }}</code> — ดองกี้ค้นความรู้ที่สร้างด้วยโมเดลเดิมไม่เจอ</div>
        <ul class="small mb-0 mt-1">
            @if($modelChange['modules'])
                <li>ความรู้ด้านข้อมูล {{ $modelChange['modules'] }} โมดูล: กด <strong>อัปเดตทั้งหมด</strong> ในแท็บ "ความรู้ด้านข้อมูล" (สร้างใหม่ทุกหัวข้อ ใช้โควตามาก — Update Version จะไม่ทำให้เอง)</li>
            @endif
            @if($modelChange['docs'])
                <li>เอกสารความรู้ {{ $modelChange['docs'] }} เล่ม: กด <strong>Re-Embed ทั้งหมด</strong></li>
            @endif
        </ul>
    </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary-subtle text-primary p-3 me-3">
                        <i class="fas fa-file-alt fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">เอกสารทั้งหมดในคลัง</div>
                        <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['total_docs']) }} <small class="text-muted fs-6">เล่ม</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success-subtle text-success p-3 me-3">
                        <i class="fas fa-check-double fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">แปลง Vector แล้ว (Indexed)</div>
                        <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['indexed_docs']) }} <small class="text-muted fs-6">เล่ม</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-info-subtle text-info p-3 me-3">
                        <i class="fas fa-layer-group fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">จำนวน Chunks ใน MySQL</div>
                        <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['total_chunks']) }} <small class="text-muted fs-6">ท่อน</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-warning-subtle text-warning p-3 me-3">
                        <i class="fas fa-robot fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">โมเดล Active ขณะนี้</div>
                        <h6 class="fw-bold text-dark mb-0 text-truncate" style="max-width: 170px;" title="{{ $stats['active_provider'] }}">{{ $stats['active_provider'] }}</h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php $activeTab = request('tab') === 'schema' ? 'schema' : 'docs'; @endphp
@php $svMissing = collect($schemaVectors['rows'])->where('current', 0)->count(); @endphp
    <ul class="nav nav-pills kb-tabs gap-2 mb-3 flex-nowrap" id="kbTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'docs' ? 'active' : '' }}" id="kb-tab-docs" data-bs-toggle="pill" data-bs-target="#kb-pane-docs" type="button" role="tab">
                <i class="fas fa-folder-open me-1"></i>เอกสารความรู้
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'schema' ? 'active' : '' }}" id="kb-tab-schema" data-bs-toggle="pill" data-bs-target="#kb-pane-schema" type="button" role="tab">
                <i class="fas fa-database me-1"></i>ความรู้ด้านข้อมูล
                @if($svMissing > 0)<span class="badge bg-danger rounded-pill ms-1" title="มี {{ $svMissing }} โมดูลที่ยังไม่ได้สร้าง">{{ $svMissing }}</span>@endif
            </button>
        </li>
    </ul>

    <div class="tab-content">
    <div class="tab-pane fade {{ $activeTab === 'docs' ? 'show active' : '' }}" id="kb-pane-docs" role="tabpanel">
    <!-- Knowledge per Donkey module (1 main module = 1 Donkey) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-brain text-primary me-2"></i>ความรู้ของดองกี้แต่ละโมดูล</h6>
                <span class="small text-muted">ดองกี้ในแต่ละโมดูลค้นเฉพาะเอกสารของโมดูลนั้น + ข้อมูล รพ. · ตัวเลข = แปลง Vector แล้ว / ทั้งหมด</span>
            </div>
            <div class="kb-module-strip d-flex flex-wrap gap-2">
                <a href="{{ route('admin.ai.knowledge') }}" class="kb-chip {{ $filterModule === '' ? 'active' : '' }}">
                    <i class="fas fa-layer-group me-1"></i>ทั้งหมด <span class="kb-chip-count">{{ $stats['indexed_docs'] }}/{{ $stats['total_docs'] }}</span>
                </a>
                @foreach($moduleStats as $code => $ms)
                    @php $mod = $moduleMap->get($code); @endphp
                    <a href="{{ route('admin.ai.knowledge', ['module' => $code]) }}"
                       class="kb-chip {{ $filterModule === $code ? 'active' : '' }} {{ $ms['indexed'] === 0 ? 'kb-chip-empty' : '' }}"
                       title="{{ $ms['indexed'] === 0 ? 'ดองกี้โมดูลนี้ยังไม่มีความรู้ที่ใช้ค้นได้' : '' }}">
                        @if($mod)
                            <i class="{{ $mod->icon }} me-1" style="color: {{ $mod->color }}"></i>{{ $mod->short_name ?: $mod->name }}
                        @else
                            <i class="fas fa-hospital me-1"></i>ข้อมูล รพ.
                        @endif
                        <span class="kb-chip-count">{{ $ms['indexed'] }}/{{ $ms['total'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Documents Table Card -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fas fa-folder-open text-primary me-2"></i>รายการเอกสารความรู้{{ $filterModule === '' ? 'ทั้งหมด' : ' — ' . ($moduleMap->get($filterModule)->name ?? 'ข้อมูล รพ.') }}
            </h5>
            <span class="text-muted small">จัดเก็บที่ <code>storage/app/private/knowledge/</code></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">ชื่อเอกสาร / ไฟล์</th>
                            <th>ขอบเขตโมดูล AI</th>
                            <th>หมวดหมู่</th>
                            <th>ขนาด</th>
                            <th>สถานะ Vector</th>
                            <th>Chunks</th>
                            <th>โมเดล Embedding</th>
                            <th>วันที่นำเข้า</th>
                            <th class="text-end pe-4">การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($docs as $doc)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="me-3 fs-3">
                                        @if($doc->file_type === 'pdf')
                                            <i class="fas fa-file-pdf text-danger"></i>
                                        @elseif(in_array($doc->file_type, ['doc', 'docx']))
                                            <i class="fas fa-file-word text-primary"></i>
                                        @else
                                            <i class="fas fa-file-alt text-secondary"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $doc->title }}</div>
                                        <div class="small text-muted text-truncate" style="max-width: 250px;">{{ $doc->filename }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @php
                                    $docModCode = $doc->module_code ?: 'global';
                                    $docMod = $moduleMap->get($docModCode);
                                @endphp
                                @if($docMod)
                                    <span class="badge rounded-pill px-2 py-1" style="background: {{ $docMod->color }}18; color: {{ $docMod->color }}; border: 1px solid {{ $docMod->color }}33;">
                                        <i class="{{ $docMod->icon }} me-1"></i>{{ $docMod->short_name ?: $docMod->name }}
                                    </span>
                                @else
                                    <span class="badge bg-dark-subtle text-dark rounded-pill px-2 py-1">
                                        <i class="fas fa-hospital me-1"></i>ข้อมูล รพ.
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $doc->category }}</span>
                            </td>
                            <td class="small text-muted">{{ $doc->formatted_file_size }}</td>
                            <td>
                                @if($doc->status === 'indexed')
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                                        <i class="fas fa-check-circle me-1"></i> Indexed
                                    </span>
                                @elseif($doc->status === 'indexing')
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-1">
                                        <i class="fas fa-spinner fa-spin me-1"></i> กำลังแปลง...
                                    </span>
                                @elseif($doc->status === 'failed')
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1" title="{{ $doc->error_message }}">
                                        <i class="fas fa-exclamation-circle me-1"></i> ผิดพลาด
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                                        <i class="fas fa-clock me-1"></i> ยังไม่แปลง
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">
                                    {{ $doc->chunks_count }}
                                </span>
                            </td>
                            <td class="small text-muted text-truncate" style="max-width: 140px;" title="{{ $doc->embedded_model }}">
                                {{ $doc->embedded_model ?: '-' }}
                            </td>
                            <td class="small text-muted">{{ DateThai($doc->created_at) }}</td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm">
                                    <!-- View/Preview -->
                                    <a href="{{ route('ai.knowledge.view', $doc->id) }}" target="_blank" class="btn btn-light" title="เปิดอ่านพรีวิว">
                                        <i class="fas fa-eye text-primary"></i>
                                    </a>
                                    <!-- Download -->
                                    <a href="{{ route('ai.knowledge.download', $doc->id) }}" class="btn btn-light" title="ดาวน์โหลดไฟล์ต้นฉบับ">
                                        <i class="fas fa-download text-muted"></i>
                                    </a>
                                    <!-- Re-Embed Single -->
                                    <form action="{{ route('admin.ai.knowledge.embed', $doc->id) }}" method="POST" class="d-inline embed-doc-form"
                                          data-title="{{ $doc->title }}">
                                        @csrf
                                        <button type="submit" class="btn btn-light" title="Re-Embed เอกสารนี้ใหม่">
                                            <i class="fas fa-sync-alt text-warning"></i>
                                        </button>
                                    </form>
                                    <!-- Delete Cascade -->
                                    <form action="{{ route('admin.ai.knowledge.destroy', $doc->id) }}" method="POST" class="d-inline delete-doc-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-light" title="ลบเอกสารและ Vector ทั้งหมด" onclick="confirmDelete(this, '{{ addslashes($doc->title) }}')">
                                            <i class="fas fa-trash text-danger"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-folder-open fa-3x mb-3 text-light-emphasis d-block"></i>
                                ยังไม่มีเอกสารในคลังความรู้ AI คลิกปุ่ม <strong>"อัปโหลดเอกสารใหม่"</strong> เพื่อเริ่มต้น
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
    <div class="tab-pane fade {{ $activeTab === 'schema' ? 'show active' : '' }}" id="kb-pane-schema" role="tabpanel">
    <!-- Schema & SQL-example vectors per Donkey module (แยกจากเอกสารความรู้) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-database text-success me-2"></i>ความรู้ด้านข้อมูล (โครงสร้างตาราง &amp; ตัวอย่าง SQL)</h6>
                <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary rounded-pill px-3" id="schema-docs-refresh" title="อ่านโครงสร้างตารางจริงจากฐาน HOSxP/Backoffice (ไม่ดึงข้อมูลผู้ป่วย)">
                    <i class="fas fa-file-circle-check me-1"></i>อัปเดตเอกสารโครงสร้างจากฐานจริง
                </button>
                <button type="button" class="btn btn-success rounded-pill px-3" id="schema-reindex-all" @if(empty($schemaVectors['has_table'])) disabled @endif>
                    <i class="fas fa-rotate me-1"></i>อัปเดตทั้งหมด
                </button>
                </div>
            </div>
            <p class="small text-muted mb-3">
                สร้างโดยผู้ดูแลระบบจากโค้ดของแต่ละโมดูล ไม่ใช่เอกสารที่อัปโหลด · โมเดล Embedding ปัจจุบัน:
                <code>{{ $schemaVectors['embed_model'] ?: '-' }}</code>
                · ปุ่มอัปเดตส่งไปสร้างเฉพาะหัวข้อที่เปลี่ยนหรือยังไม่ครบ (ถ้าเปลี่ยนโมเดลจะสร้างใหม่ทุกหัวข้อ)
            </p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>โมดูล</th><th class="text-center">หัวข้อที่เป็นปัจจุบัน</th><th>สร้างล่าสุด</th><th>สถานะ</th><th>ความสดใหม่ของโครงสร้าง</th><th class="text-end">จัดการ</th></tr>
                    </thead>
                    <tbody>
                        @foreach($schemaVectors['rows'] as $sv)
                            <tr data-module="{{ $sv['code'] }}">
                                <td class="fw-semibold">{{ $sv['name'] }}</td>
                                <td class="text-center">{{ $sv['ready'] }}</td>
                                <td class="small text-muted">{{ DateThai($sv['last_at']) }}</td>
                                <td class="small sv-status">
                                    @if($sv['current'] > 0 && $sv['ready'] < $sv['expected'])
                                        <span class="badge bg-danger-subtle text-danger" title="กดอัปเดต จะทำเฉพาะหัวข้อที่เหลือ">สร้างไม่ครบ ({{ $sv['ready'] }}/{{ $sv['expected'] }})</span>
                                    @elseif($sv['current'] === 0)
                                        <span class="badge bg-danger-subtle text-danger">ยังไม่ได้สร้าง{{ $sv['other'] > 0 ? ' (มีแต่ของโมเดลเก่า ' . $sv['other'] . ')' : '' }}</span>
                                    @elseif($sv['other'] > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis" title="{{ $sv['other_models'] }}">มีของโมเดลเก่าค้าง {{ $sv['other'] }}</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">พร้อมใช้งาน</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @php
                                        $dr = $sv['drift'];
                                        $nNew = $dr ? count($dr['new_tables']) + count($dr['new_columns']) : 0;
                                        $nGone = $dr ? count($dr['removed_columns']) : 0;
                                        $tip = $dr ? collect($dr['new_tables'])->map(fn ($t) => "ตารางใหม่: $t")
                                            ->merge(collect($dr['new_columns'])->map(fn ($c, $t) => "$t + " . implode(', ', array_slice($c, 0, 6))))
                                            ->merge(collect($dr['removed_columns'])->map(fn ($c, $t) => "$t − " . implode(', ', array_slice($c, 0, 6))))
                                            ->take(12)->implode("\n") : '';
                                    @endphp
                                    @if($dr === null)
                                        <span class="text-muted">ตรวจไม่ได้</span>
                                    @elseif($nNew + $nGone > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis" title="{{ $tip }}">ฐานข้อมูลเปลี่ยน — ควรอัปเดตเอกสารโครงสร้างก่อน</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">ตรงกับฐานข้อมูล</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill sv-reindex" data-module="{{ $sv['code'] }}" @if(empty($schemaVectors['has_table'])) disabled @endif>อัปเดต</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4 kb-upload">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="uploadModalLabel">
                        <i class="fas fa-cloud-upload-alt text-success me-2"></i>อัปโหลดเอกสารเข้าคลังความรู้
                    </h5>
                    <div class="text-muted small mt-1">ดองกี้จะใช้เอกสารนี้ตอบคำถามในโมดูลที่เลือก</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <form action="{{ route('admin.ai.knowledge.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body px-4 pb-2">
                    {{-- 1. ไฟล์ --}}
                    <label for="kb_file" class="kb-drop mb-4" id="kb_drop">
                        <input type="file" name="document" id="kb_file" class="visually-hidden" accept=".pdf,.docx,.txt,.md">
                        <i class="fas fa-file-arrow-up kb-drop-icon"></i>
                        <div class="kb-drop-title" id="kb_drop_title">คลิกเพื่อเลือกไฟล์ หรือลากไฟล์มาวาง</div>
                        <div class="kb-drop-hint" id="kb_drop_hint">PDF, DOCX, TXT, MD · ไม่เกิน 50 MB</div>
                    </label>

                    {{-- 2. ชื่อเอกสาร --}}
                    <div class="mb-3">
                        <label for="kb_title" class="form-label kb-label">ชื่อเอกสาร <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="kb_title" class="form-control kb-input" placeholder="เช่น CPG โรคหลอดเลือดสมอง (Stroke) 2568" required>
                    </div>

                    {{-- 3. ใช้กับดองกี้โมดูล + ประเภทเอกสาร --}}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="kb_module" class="form-label kb-label">ใช้กับดองกี้โมดูล <span class="text-danger">*</span></label>
                            {{-- ต้องเลือกเอง (ไม่ตั้งค่าเริ่มต้นเป็นส่วนกลาง) — ถ้ากำลังกรองโมดูลอยู่ เลือกโมดูลนั้นให้ --}}
                            <select name="module_code" id="kb_module" class="form-select kb-input" required>
                                <option value="" disabled {{ $filterModule === '' ? 'selected' : '' }}>เลือกโมดูล</option>
                                @foreach($modules as $mod)
                                    <option value="{{ $mod->code }}" @selected($filterModule === $mod->code)>{{ $mod->name }}</option>
                                @endforeach
                                <option value="global" @selected($filterModule === 'global')>ข้อมูล รพ. (ใช้ร่วมทุกโมดูล)</option>
                            </select>
                            <div class="form-text">เลือก "ข้อมูล รพ." เฉพาะนโยบาย/วิสัยทัศน์/ระเบียบกลางที่ใช้ทั้ง รพ.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="upload_category_select" class="form-label kb-label">ประเภทเอกสาร <span class="text-danger">*</span></label>
                            <select name="category" id="upload_category_select" class="form-select kb-input" required>
                                <option value="" disabled selected>เลือกประเภท</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->name }}" title="{{ $cat->description }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" id="kb_cat_desc">&nbsp;</div>
                        </div>
                    </div>

                    {{-- 4. แปลง Vector --}}
                    <div class="form-check form-switch mt-3 mb-2">
                        <input class="form-check-input" type="checkbox" name="embed_immediately" id="embed_immediately" value="1" checked>
                        <label class="form-check-label" for="embed_immediately">แปลงเป็น Vector ทันทีหลังอัปโหลด <span class="text-muted small">(ปิดไว้ได้ แล้วกดแปลงภายหลัง)</span></label>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">
                        <i class="fas fa-upload me-1"></i> อัปโหลด
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Test Search Modal -->
<div class="modal fade" id="testSearchModal" tabindex="-1" aria-labelledby="testSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-info text-white border-0 rounded-top-4">
                <h5 class="modal-title fw-bold" id="testSearchModalLabel">
                    <i class="fas fa-search me-2"></i>ทดสอบสืบค้นคลังความรู้ (Semantic Vector Search)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">ทดสอบจำลองว่าเมื่อผู้ใช้ถามคำถามนี้ ระบบ Cosine Similarity จะดึงเนื้อหาท่อนใดจาก MySQL และ AI จะตอบอย่างไร</p>
                <div class="input-group mb-3">
                    <input type="text" id="test-search-query" class="form-control bg-light border-0 shadow-sm" placeholder="พิมพ์คำถามทดสอบ เช่น ขั้นตอนการดูแลผู้ป่วย STEMI...">
                    <button class="btn btn-info text-white px-4" type="button" onclick="runSemanticSearch()">
                        <i class="fas fa-search me-1"></i> ค้นหา
                    </button>
                </div>
                <div id="test-search-loading" style="display: none;" class="text-center py-4">
                    <i class="fas fa-spinner fa-spin fa-2x text-info mb-2"></i>
                    <p class="text-muted small">กำลังแปลงคำถามเป็น Vector และคำนวณ Cosine Similarity...</p>
                </div>
                <div id="test-search-result" style="display: none;"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// สร้าง Vector ของ schema ใหม่ทีละโมดูล (ไม่ให้ request เดียวนานเกินไป)
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const urlFor = (m) => @json(route('admin.ai.knowledge.schema_reindex', ['module' => '__M__'])).replace('__M__', encodeURIComponent(m));
    // แสดงสาเหตุที่ล้มใต้ปุ่มของแถวนั้นเลย (ไม่ต้องเอาเมาส์ไปชี้)
    function showErr(btn, msg) {
        const td = btn.closest('td');
        let el = td.querySelector('.sv-err');
        if (!msg) { el?.remove(); return; }
        if (!el) {
            el = document.createElement('div');
            el.className = 'sv-err small text-danger text-end mt-1';
            el.style.cssText = 'max-width:360px;margin-left:auto;white-space:normal;word-break:break-word;';
            td.appendChild(el);
        }
        el.textContent = msg;
    }
    async function run(btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        showErr(btn, '');
        try {
            const r = await fetch(urlFor(btn.dataset.module), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
            let j;
            try { j = await r.json(); } catch (_) { j = { success: false, message: 'เซิร์ฟเวอร์ตอบผิดปกติ (HTTP ' + r.status + ')' }; }
            btn.innerHTML = j.success ? '<i class="fas fa-check"></i>' : '<i class="fas fa-triangle-exclamation"></i>';
            btn.title = j.message || '';
            if (!j.success) showErr(btn, j.message || 'สร้างไม่สำเร็จ');
            return !!j.success;
        } catch (e) {
            btn.innerHTML = '<i class="fas fa-triangle-exclamation"></i>';
            btn.title = e.message;
            showErr(btn, 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้: ' + e.message);
            return false;
        } finally {
            btn.disabled = false;
        }
    }
    document.querySelectorAll('.sv-reindex').forEach(b => b.addEventListener('click', async () => {
        const ok = await run(b);
        if (ok) setTimeout(() => { const u = new URL(location.href); u.searchParams.set('tab', 'schema'); location.href = u.toString(); }, 600);
    }));
    document.getElementById('schema-docs-refresh')?.addEventListener('click', async function () {
        const old = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>กำลังอ่านโครงสร้าง...';
        try {
            const r = await fetch(@json(route('admin.ai.knowledge.schema_docs_refresh')), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
            const j = await r.json();
            alert(j.message || (j.success ? 'สำเร็จ' : 'ไม่สำเร็จ'));
            if (j.success) { const u = new URL(location.href); u.searchParams.set('tab', 'schema'); location.href = u.toString(); return; }
        } catch (e) { alert('เกิดข้อผิดพลาด: ' + e.message); }
        this.disabled = false;
        this.innerHTML = old;
    });
    document.getElementById('schema-reindex-all')?.addEventListener('click', async function () {
        this.disabled = true;
        let fail = 0;
        for (const b of document.querySelectorAll('.sv-reindex')) { if (!(await run(b))) fail++; }
        this.innerHTML = fail ? 'บางโมดูลไม่สำเร็จ' : 'เสร็จแล้ว';
        setTimeout(() => { const u = new URL(location.href); u.searchParams.set('tab', 'schema'); location.href = u.toString(); }, 1200);
    });
})();
</script>
@endpush

@push('scripts')
<script>
// Upload modal: แสดงไฟล์ที่เลือก, เติมชื่อเอกสารจากชื่อไฟล์, ลากวาง, คำอธิบายประเภทเอกสาร
(function () {
    const drop = document.getElementById('kb_drop');
    const file = document.getElementById('kb_file');
    const title = document.getElementById('kb_title');
    const cat = document.getElementById('upload_category_select');
    const catDesc = document.getElementById('kb_cat_desc');
    if (!drop || !file) return;

    const showFile = () => {
        const f = file.files[0];
        drop.classList.toggle('has-file', !!f);
        document.getElementById('kb_drop_title').textContent = f ? f.name : 'คลิกเพื่อเลือกไฟล์ หรือลากไฟล์มาวาง';
        document.getElementById('kb_drop_hint').textContent = f
            ? (f.size / 1048576).toFixed(2) + ' MB · คลิกเพื่อเปลี่ยนไฟล์'
            : 'PDF, DOCX, TXT, MD · ไม่เกิน 50 MB';
        if (f && title && !title.value.trim()) {
            title.value = f.name.replace(/\.[^.]+$/, '').replace(/[_]+/g, ' ');
        }
    };
    file.addEventListener('change', showFile);
    // ช่องไฟล์ถูกซ่อน — ถ้ายังไม่เลือกไฟล์ ให้ไฮไลต์กล่องแทน bubble ของเบราว์เซอร์
    drop.closest('form').addEventListener('submit', e => {
        if (!file.files.length) {
            e.preventDefault();
            drop.classList.add('is-invalid');
            document.getElementById('kb_drop_hint').textContent = 'กรุณาเลือกไฟล์เอกสาร';
        }
    });
    file.addEventListener('change', () => drop.classList.remove('is-invalid'));
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('dragover'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('dragover'); }));
    drop.addEventListener('drop', e => {
        if (e.dataTransfer.files.length) { file.files = e.dataTransfer.files; showFile(); }
    });
    if (cat && catDesc) {
        cat.addEventListener('change', () => {
            catDesc.textContent = cat.selectedOptions[0]?.title || '\u00a0';
        });
    }
})();

function confirmDelete(btn, title) {
    Swal.fire({
        title: 'ยืนยันการลบเอกสาร?',
        html: `ต้องการลบ <strong>"${title}"</strong> ใช่หรือไม่?<br><small class="text-danger">ระบบจะทำการลบไฟล์ต้นฉบับ, Chunks และ Vector ทั้งหมดออกจากฐานข้อมูล MySQL อย่างสะอาด (Cascade Delete)</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-trash me-1"></i> ลบเอกสาร',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            btn.closest('form').submit();
        }
    });
}

function confirmReEmbedAll() {
    Swal.fire({
        title: 'Re-Embed เอกสารทั้งหมด?',
        html: 'ระบบจะทำการสร้าง Vector ใหม่ให้กับทุกเอกสารในคลังโดยใช้ <strong>{{ $stats['active_provider'] }}</strong><br><small class="text-muted">แนะนำให้ทำเมื่อมีการสลับ AI Provider</small>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ffc107',
        confirmButtonText: '<span class="text-dark"><i class="fas fa-sync-alt me-1"></i> เริ่มต้นแปลงใหม่</span>',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            kbEmbedDocs(@json($embedList));
        }
    });
}

document.querySelectorAll('.embed-doc-form').forEach(form => form.addEventListener('submit', e => {
    e.preventDefault();
    kbEmbedDocs([{ title: form.dataset.title, url: form.action }]);
}));

@if(session('embed_doc'))
// เพิ่งอัปโหลดและเลือก "แปลงทันที"
window.addEventListener('load', () => kbEmbedDocs([@json(session('embed_doc'))]));
@endif

// แปลง Vector ทีละเล่ม พร้อมแถบ % (เซิร์ฟเวอร์ทำรอบละไม่กี่วินาทีแล้วรายงานว่าเสร็จกี่ท่อน)
async function kbEmbedDocs(docs) {
    if (!docs.length) {
        Swal.fire('ไม่มีเอกสาร', 'ยังไม่มีเอกสารในคลังความรู้', 'info');
        return;
    }

    Swal.fire({
        title: 'กำลังแปลง Vector',
        html: `<div id="kbp-title" class="fw-bold mb-2 text-break"></div>
               <div class="progress" style="height: 22px;">
                   <div id="kbp-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%">0%</div>
               </div>
               <div id="kbp-note" class="small text-muted mt-2">กำลังอ่านเอกสาร...</div>
               <div class="small text-danger mt-1">ห้ามปิดหน้านี้จนกว่าจะเสร็จ</div>`,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false
    });
    const el = id => document.getElementById(id);
    const draw = (index, done, total) => {
        const percent = Math.floor((index + (total ? done / total : 0)) / docs.length * 100);
        el('kbp-bar').style.width = percent + '%';
        el('kbp-bar').textContent = percent + '%';
        const book = docs.length > 1 ? `เล่มที่ ${index + 1} / ${docs.length} · ` : '';
        el('kbp-note').textContent = book + (total ? `ท่อนที่ ${done} / ${total}` : 'กำลังอ่านเอกสาร...');
    };

    let success = 0;
    let failure = null;
    for (let i = 0; i < docs.length; i++) {
        el('kbp-title').textContent = docs[i].title;
        draw(i, 0, 0);

        let data;
        let lastDone = -1;
        let stalled = 0;
        while (true) {
            data = await kbEmbedStep(docs[i].url);
            if (!data.partial) break;

            draw(i, data.done, data.total);
            stalled = data.done > lastDone ? 0 : stalled + 1;
            lastDone = data.done;
            if (stalled >= 5) {
                data = { success: false, kept_old: data.kept_old, message: data.message };
                break;
            }
            // ชนโควตาต่อนาที: รอแล้วทำต่อเอง
            for (let left = data.wait; left > 0; left--) {
                el('kbp-note').textContent = `ชนโควตาต่อนาที รออีก ${left} วินาทีแล้วทำต่อ · ท่อนที่ ${data.done} / ${data.total}`;
                await new Promise(resolve => setTimeout(resolve, 1000));
            }
        }

        if (data.success) {
            success++;
            draw(i, 1, 1);
            continue;
        }
        failure = { title: docs[i].title, message: data.message || 'ไม่ทราบสาเหตุ', keptOld: data.kept_old };
        const resume = data.done > 0 ? ` ทำไว้แล้ว ${data.done} / ${data.total} ท่อน กดแปลงอีกครั้งจะทำต่อ` : '';
        // โควตาเต็ม เล่มที่เหลือก็ไม่ผ่าน จึงหยุดไว้ก่อน
        if (/429|quota/i.test(failure.message)) {
            failure.message = 'โควตา Embedding ของ Gemini เต็ม' + kbRetryText(failure.message) + resume;
            break;
        }
    }

    const summary = docs.length > 1 ? `สำเร็จ ${success} จาก ${docs.length} เล่ม` : (success ? 'แปลง Vector สำเร็จ' : 'แปลง Vector ไม่สำเร็จ');
    await Swal.fire({
        icon: failure ? 'warning' : 'success',
        title: summary,
        text: failure ? `${failure.title}: ${failure.message}${failure.keptOld ? ' (เอกสารยังค้นด้วย Vector เดิมได้)' : ''}` : '',
        confirmButtonText: 'ตกลง'
    });
    window.location.reload();
}

async function kbEmbedStep(url) {
    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        });
        return await res.json().catch(() => ({
            success: false,
            message: `เซิร์ฟเวอร์ตอบไม่ปกติ (HTTP ${res.status}) กดแปลงอีกครั้งจะทำต่อจากที่ค้าง`
        }));
    } catch (e) {
        return { success: false, message: e.message };
    }
}

// "Please retry in 4h25m52s" → เวลาที่ลองใหม่ได้
function kbRetryText(message) {
    const m = message.match(/retry in (?:(\d+)h)?(?:(\d+)m(?!s))?(?:([\d.]+)s)?/i);
    if (!m || !(m[1] || m[2] || m[3])) return '';
    const seconds = (+m[1] || 0) * 3600 + (+m[2] || 0) * 60 + (+m[3] || 0);
    if (seconds < 120) return ' ลองใหม่ได้ในอีกประมาณ 1-2 นาที';
    const at = new Date(Date.now() + seconds * 1000);
    return ' ลองใหม่ได้ประมาณ ' + at.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }) + ' น.';
}

function runSemanticSearch() {
    const query = document.getElementById('test-search-query').value.trim();
    if (!query) return;

    const loading = document.getElementById('test-search-loading');
    const resultBox = document.getElementById('test-search-result');
    loading.style.display = 'block';
    resultBox.style.display = 'none';

    fetch('{{ route('admin.ai.knowledge.test_search') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ query: query })
    })
    .then(res => res.json())
    .then(data => {
        loading.style.display = 'none';
        resultBox.style.display = 'block';

        if (data.success) {
            let html = `<div class="alert alert-success border-0 rounded-3 mb-3">
                <h6 class="fw-bold mb-1"><i class="fas fa-robot me-1"></i> คำตอบที่ AI สรุปได้:</h6>
                <p class="mb-0" style="white-space: pre-wrap;">${escapeHtml(data.answer)}</p>
            </div>`;

            if (data.sources && data.sources.length > 0) {
                html += `<h6 class="fw-bold text-dark mb-2"><i class="fas fa-book-open me-1"></i> Chunks ที่คะแนนความคล้ายคลึงสูงสุด (Top Matches):</h6>`;
                data.sources.forEach((src, idx) => {
                    html += `<div class="card border-0 bg-light rounded-3 mb-2 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-primary small">#${idx+1} [${escapeHtml(src.title)}] (Chunk #${escapeHtml(src.chunk_index)})</span>
                            <span class="badge bg-success-subtle text-success">Cosine Score: ${escapeHtml(src.score)}</span>
                        </div>
                        <p class="small text-muted mb-0">${escapeHtml(src.snippet)}</p>
                    </div>`;
                });
            }

            resultBox.innerHTML = html;
        } else {
            resultBox.innerHTML = `<div class="alert alert-warning border-0 rounded-3">${escapeHtml(data.answer || data.message)}</div>`;
        }
    })
    .catch(err => {
        loading.style.display = 'none';
        resultBox.style.display = 'block';
        resultBox.innerHTML = `<div class="alert alert-danger border-0 rounded-3">เกิดข้อผิดพลาด: ${escapeHtml(err.message)}</div>`;
    });
}
function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
</script>
@endpush
@endsection
