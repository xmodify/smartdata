@extends('layouts.admin')

@section('title', 'Schema Explorer (3 DB) - SmartData')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-database text-primary me-2"></i>Schema Explorer (ทั้ง 3 DB)</h4>
            <div class="text-muted small">
                เครื่องมือเฉพาะ <b>ผู้ดูแลโปรแกรม</b> สำหรับค้นโครงสร้างตารางและคอลัมน์จริงแบบ <b>Read-Only Metadata</b>
                (ไม่ดึงข้อมูลแถวผู้ป่วย/เจ้าหน้าที่ • ซ่อนคอลัมน์ PDPA/รหัสผ่านจากคำขอที่ส่งให้ AI)
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2" id="dbTabs">
            @foreach($dbs as $key => $label)
                <button type="button"
                        class="btn btn-sm rounded-pill px-3 db-tab-btn {{ $loop->first ? 'btn-primary' : 'btn-outline-secondary' }}"
                        data-db="{{ $key }}"
                        onclick="selectSchemaDb('{{ $key }}')">
                    {{ $label }}
                    <span class="badge bg-light text-dark ms-1">{{ number_format($counts[$key] ?? 0) }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- AI Schema Helper -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
            <label class="form-label small fw-bold text-dark mb-2" for="schemaAskInput">
                <i class="fas fa-robot text-primary me-1"></i>ถาม AI ช่วยหาตาราง/คอลัมน์ (ค้น Metadata สดจาก DB ที่เลือก)
            </label>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <input type="text" id="schemaAskInput" class="form-control" placeholder="เช่น ตารางไหนเก็บระยะเวลารอคอย OPD หรือเวลาจ่ายยา / เตียงว่าง IPD" onkeydown="if(event.key==='Enter'){askSchemaAi();}">
                <button type="button" id="schemaAskBtn" class="btn btn-primary px-4 flex-shrink-0" onclick="askSchemaAi()">
                    <i class="fas fa-search me-1"></i>ถาม AI
                </button>
            </div>
            <div id="schemaAskResult" class="mt-3 d-none"></div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Left: Table List -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-0 pt-3 px-3 pb-2">
                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="tableSearchInput" class="form-control bg-light border-start-0" placeholder="ค้นชื่อตาราง เช่น ovst, service_time, ipt..." oninput="debouncedLoadTables()">
                    </div>
                    <div class="form-check form-switch small mb-0">
                        <input class="form-check-input" type="checkbox" id="hideBakToggle" checked onchange="loadTables()">
                        <label class="form-check-label text-muted" for="hideBakToggle">ซ่อนตารางสำรอง (`_bak`, `backup`)</label>
                    </div>
                </div>
                <div class="card-body p-2 overflow-auto" id="tableListBox" style="max-height: 62dvh;">
                    <div class="text-center text-muted small py-4">กำลังโหลดรายชื่อตาราง...</div>
                </div>
            </div>
        </div>

        <!-- Right: Columns & Indexes -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3" id="tableDetailBox">
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-table fa-2x mb-2 opacity-25"></i>
                        <div class="small">คลิกเลือกตารางทางซ้ายเพื่อดูคอลัมน์, Index และสถานะที่ดองกี้เข้าถึงได้</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let currentSchemaDb = 'hosxp';
let tableSearchTimer = null;

function escSchema(s) {
    const div = document.createElement('div');
    div.textContent = s == null ? '' : String(s);
    return div.innerHTML;
}

function selectSchemaDb(db) {
    currentSchemaDb = db;
    document.querySelectorAll('.db-tab-btn').forEach(btn => {
        const active = btn.dataset.db === db;
        btn.classList.toggle('btn-primary', active);
        btn.classList.toggle('btn-outline-secondary', !active);
    });
    document.getElementById('schemaAskResult').classList.add('d-none');
    loadTables();
}

function debouncedLoadTables() {
    clearTimeout(tableSearchTimer);
    tableSearchTimer = setTimeout(loadTables, 250);
}

function loadTables() {
    const box = document.getElementById('tableListBox');
    const q = document.getElementById('tableSearchInput').value.trim();
    const hideBak = document.getElementById('hideBakToggle').checked ? '1' : '0';
    box.innerHTML = '<div class="text-center text-muted small py-4"><i class="fas fa-spinner fa-spin me-1"></i>กำลังค้นหา...</div>';

    const params = new URLSearchParams({ db: currentSchemaDb, q, hide_bak: hideBak, limit: '100' });
    fetch('{{ route('admin.ai.schema_explorer.tables') }}?' + params.toString(), {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            box.innerHTML = `<div class="alert alert-danger small m-2">${escSchema(data.message || 'โหลดไม่สำเร็จ')}</div>`;
            return;
        }
        if (!data.tables || !data.tables.length) {
            box.innerHTML = '<div class="text-center text-muted small py-4">ไม่พบตารางที่ตรงเงื่อนไข</div>';
            return;
        }
        box.innerHTML = data.tables.map(t => {
            const mods = (t.modules || []).map(m => `<span class="badge bg-success-subtle text-success border ms-1" style="font-size:0.65rem;">${escSchema(m)}</span>`).join('');
            return `<button type="button" class="btn btn-light border-0 w-100 text-start p-2 rounded-3 mb-1 schema-table-btn" onclick="loadColumns('${escSchema(t.name)}')">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="font-monospace small fw-semibold text-dark text-truncate">${escSchema(t.name)}</span>
                </div>
                ${mods ? `<div class="mt-1">${mods}</div>` : ''}
            </button>`;
        }).join('');
    })
    .catch(err => {
        box.innerHTML = `<div class="alert alert-danger small m-2">${escSchema(err.message)}</div>`;
    });
}

function loadColumns(tableName) {
    const box = document.getElementById('tableDetailBox');
    box.innerHTML = `<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin me-1"></i>กำลังอ่านคอลัมน์ของ <code>${escSchema(tableName)}</code>...</div>`;

    const params = new URLSearchParams({ db: currentSchemaDb, table: tableName });
    fetch('{{ route('admin.ai.schema_explorer.columns') }}?' + params.toString(), {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            box.innerHTML = `<div class="alert alert-danger small">${escSchema(data.message || 'โหลดไม่สำเร็จ')}</div>`;
            return;
        }
        const modBadges = (data.modules && data.modules.length)
            ? data.modules.map(m => `<span class="badge bg-success-subtle text-success border">${escSchema(m)}</span>`).join(' ')
            : '<span class="badge bg-secondary-subtle text-secondary border">ยังไม่อยู่ใน allowedTables ของดองกี้</span>';
        const rowsHtml = (data.columns || []).map(c => {
            const keyBadge = c.key ? `<span class="badge bg-warning-subtle text-dark border">${escSchema(c.key)}</span>` : '';
            const lockBadge = c.sensitive ? ' <span class="badge bg-danger-subtle text-danger border" title="PDPA / Secret">🔒</span>' : '';
            return `<tr class="${c.sensitive ? 'table-danger bg-opacity-25' : ''}">
                <td class="font-monospace small fw-semibold text-nowrap">${escSchema(c.name)}${lockBadge}</td>
                <td class="font-monospace small text-muted text-nowrap">${escSchema(c.type)}</td>
                <td class="small text-center">${escSchema(c.nullable)}</td>
                <td class="small text-center">${keyBadge}</td>
                <td class="font-monospace small text-muted">${c.default === null ? '<span class="opacity-50">NULL</span>' : escSchema(c.default)}</td>
            </tr>`;
        }).join('');

        const idxHtml = (data.indexes && data.indexes.length)
            ? `<div class="mt-3 pt-2 border-top"><div class="small fw-bold text-muted mb-1">Indexes</div><div class="d-flex flex-wrap gap-1">${data.indexes.map(ix => `<span class="badge bg-light text-dark border font-monospace fw-normal">${escSchema(ix.name)}: (${escSchema((ix.columns || []).join(', '))})</span>`).join('')}</div></div>`
            : '';

        window.lastSelectPreview = data.select_preview || data.table;
        box.innerHTML = `
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <h5 class="fw-bold font-monospace mb-1">${escSchema(data.db)}.${escSchema(data.table)}</h5>
                    <div class="d-flex flex-wrap align-items-center gap-1 small">
                        <span class="badge bg-primary-subtle text-primary border">${data.columns.length} คอลัมน์</span>
                        ${data.sensitive_count ? `<span class="badge bg-danger-subtle text-danger border">🔒 ${data.sensitive_count} คอลัมน์อ่อนไหว</span>` : ''}
                        ${modBadges}
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="copyText(window.lastSelectPreview)">
                    <i class="fas fa-copy me-1"></i>Copy SELECT
                </button>
            </div>
            <div class="table-responsive border rounded-3" style="max-height: 50dvh;">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>คอลัมน์</th>
                            <th>ชนิดข้อมูล</th>
                            <th class="text-center">Null</th>
                            <th class="text-center">Key</th>
                            <th>Default</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
            ${idxHtml}
        `;
    })
    .catch(err => {
        box.innerHTML = `<div class="alert alert-danger small">${escSchema(err.message)}</div>`;
    });
}

function askSchemaAi() {
    const input = document.getElementById('schemaAskInput');
    const btn = document.getElementById('schemaAskBtn');
    const box = document.getElementById('schemaAskResult');
    const question = input.value.trim();
    if (!question) return;

    box.classList.remove('d-none');
    box.innerHTML = '<div class="alert alert-secondary small mb-0"><i class="fas fa-spinner fa-spin me-1"></i>กำลังให้ AI ค้นชื่อตารางและอ่าน Metadata...</div>';
    btn.disabled = true;

    fetch('{{ route('admin.ai.schema_explorer.ask') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ db: currentSchemaDb, question })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            box.innerHTML = `<div class="alert alert-danger small mb-0">${escSchema(data.message || 'ไม่สำเร็จ')}</div>`;
            return;
        }
        const chips = (data.tables || []).map(t => `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 font-monospace" onclick="loadColumns('${escSchema(t)}')">${escSchema(t)}</button>`).join(' ');
        const kwText = (data.keywords || []).length ? `<div class="text-muted mb-2" style="font-size:0.75rem;">คำค้นที่ AI ใช้: <code>${escSchema(data.keywords.join(', '))}</code></div>` : '';
        box.innerHTML = `
            <div class="p-3 rounded-3 bg-light border">
                ${kwText}
                ${chips ? `<div class="d-flex flex-wrap gap-1 mb-2">${chips}</div>` : ''}
                <div class="small" style="white-space: pre-wrap;">${escSchema(data.answer || '')}</div>
            </div>
        `;
    })
    .catch(err => {
        box.innerHTML = `<div class="alert alert-danger small mb-0">${escSchema(err.message)}</div>`;
    })
    .finally(() => {
        btn.disabled = false;
    });
}

function copyText(text) {
    navigator.clipboard.writeText(String(text || '')).then(() => {
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกแล้ว', showConfirmButton: false, timer: 1400 });
        }
    });
}

document.addEventListener('DOMContentLoaded', loadTables);
</script>
@endpush
@endsection
