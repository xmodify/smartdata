{{-- นำเข้าตัวชี้วัดจาก Excel: อ่านไฟล์ในเบราว์เซอร์ → ตรวจที่ server → ยืนยัน (ดู App\Services\Kpi\KpiExcel) --}}
<div class="modal fade" id="kpiExcelModal" tabindex="-1" data-bs-backdrop="static" aria-labelledby="kpiExcelTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content border-0 shadow-lg rounded-4 overflow-hidden" id="kpiExcelForm"
              action="{{ route('kpi.settings.import') }}" data-template-url="{{ route('kpi.settings.import.template') }}">
            @csrf
            <input type="hidden" name="budget_year" value="{{ $year }}">
            <div class="modal-header kpi-modal-header border-0">
                <h5 class="modal-title fw-bold" id="kpiExcelTitle"><i class="fas fa-file-excel me-2"></i>นำเข้าจาก Excel · ปีงบ {{ $year }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">1. นำเข้าให้ใคร</label>
                    <select name="owner" class="form-select" required>
                        <option value="">— เลือกเจ้าของตัวชี้วัด —</option>
                        <optgroup label="องค์กร"><option value="org:ORG" @selected($level === 'org')>ตัวชี้วัดองค์กร</option></optgroup>
                        <optgroup label="ทีมนำ">
                            @foreach($teams as $team)
                                <option value="team:{{ $team->code }}" @selected($level === 'team' && $owner === $team->code)>{{ $team->name }}</option>
                            @endforeach
                        </optgroup>
                        @if($unitRows->isNotEmpty())
                            <optgroup label="หน่วยงาน">
                                @foreach($unitRows as $unit)
                                    <option value="unit:{{ $unit->code }}" @selected($level === 'unit' && $owner === (string) $unit->code)>{{ $unit->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
                <div class="mb-3">
                    <div class="form-label fw-semibold">2. ดาวน์โหลดแบบฟอร์ม แล้วกรอก</div>
                    <a class="btn btn-sm btn-outline-success" href="{{ route('kpi.settings.import.template') }}"><i class="fas fa-download me-1"></i>แบบฟอร์มเปล่า</a>
                    <a class="btn btn-sm btn-outline-secondary d-none" id="kpiExcelCurrent" href="#"><i class="fas fa-download me-1"></i>รายการที่มีอยู่ของเจ้าของนี้</a>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold" for="kpiExcelFile">3. เลือกไฟล์ที่กรอกแล้ว</label>
                    <input type="file" class="form-control" id="kpiExcelFile" accept=".xlsx,.xls">
                </div>
                <div class="alert alert-danger d-none mb-2" id="kpiExcelError"></div>
                <div class="d-none" id="kpiExcelPreview">
                    <div class="d-flex flex-wrap gap-2 my-2" id="kpiExcelCounts"></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>แถว</th><th>ตัวชี้วัด</th><th>ผลการตรวจ</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="small text-muted mt-2">ระบบเพิ่มเฉพาะตัวใหม่ ไม่เขียนทับของเดิม · ผู้รับผิดชอบเลือกบนหน้าเว็บหลังนำเข้า</div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4" disabled><i class="fas fa-file-import me-1"></i> <span>นำเข้า</span></button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="{{ asset('vendor/xlsx.full.min.js') }}"></script>
<script>
    (function () {
        const form = document.getElementById('kpiExcelForm');
        if (!form) return;
        const file = document.getElementById('kpiExcelFile');
        const error = document.getElementById('kpiExcelError');
        const preview = document.getElementById('kpiExcelPreview');
        const button = form.querySelector('[type="submit"]');
        const current = document.getElementById('kpiExcelCurrent');
        const STATUS = { ready: ['พร้อม', 'success'], duplicate: ['ซ้ำ', 'secondary'], error: ['ผิด', 'danger'] };
        let rows = [];
        let request = 0;

        const showError = message => { error.textContent = message; error.classList.remove('d-none'); };

        const reset = () => {
            error.classList.add('d-none');
            preview.classList.add('d-none');
            button.disabled = true;
            button.querySelector('span').textContent = 'นำเข้า';
        };

        const send = async confirm => {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
                body: JSON.stringify({ owner: form.elements.owner.value, budget_year: form.elements.budget_year.value, rows, confirm }),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message);
            return data;
        };

        const check = async () => {
            reset();
            if (!rows.length) return;
            if (!form.elements.owner.value) return showError('กรุณาเลือกเจ้าของตัวชี้วัดก่อน');
            const ticket = ++request;
            try {
                const { results } = await send(false);
                if (ticket !== request) return;
                const body = preview.querySelector('tbody');
                body.replaceChildren(...results.map(r => {
                    const tr = document.createElement('tr');
                    const [label, color] = STATUS[r.status];
                    [r.row, r.name || '-'].forEach(value => tr.insertCell().textContent = value);
                    const cell = tr.insertCell();
                    cell.innerHTML = `<span class="badge text-bg-${color} me-1">${label}</span>`;
                    cell.append(r.status === 'ready' ? r.message.replace('พร้อมนำเข้า', '').replace(' · ', '') : r.message);
                    return tr;
                }));
                const count = status => results.filter(r => r.status === status).length;
                document.getElementById('kpiExcelCounts').innerHTML = Object.entries(STATUS)
                    .map(([status, [label, color]]) => `<span class="badge rounded-pill text-bg-${color} fs-6 fw-normal">${label} ${count(status)}</span>`).join('');
                preview.classList.remove('d-none');
                button.disabled = !count('ready');
                button.querySelector('span').textContent = `นำเข้า ${count('ready')} ตัว`;
                if (!results.length) showError('ไม่พบข้อมูลในไฟล์');
            } catch (e) {
                showError(e.message || 'ตรวจไฟล์ไม่สำเร็จ');
            }
        };

        file.addEventListener('change', async () => {
            rows = [];
            reset();
            if (!file.files[0]) return;
            try {
                const book = XLSX.read(await file.files[0].arrayBuffer(), { type: 'array' });
                const sheet = book.Sheets['{{ \App\Services\Kpi\KpiExcel::SHEET }}'] || book.Sheets[book.SheetNames[0]];
                rows = XLSX.utils.sheet_to_json(sheet, { defval: '', raw: false });
                if (!rows.length) return showError('ไม่พบข้อมูลในไฟล์');
                if (!Object.keys(rows[0]).some(header => header.startsWith('ชื่อตัวชี้วัด'))) {
                    rows = [];
                    return showError('ไฟล์ไม่ตรงกับแบบฟอร์ม กรุณาดาวน์โหลดแบบฟอร์มแล้วกรอกใหม่');
                }
                check();
            } catch (e) {
                showError('อ่านไฟล์ไม่ได้ กรุณาใช้ไฟล์ Excel (.xlsx)');
            }
        });

        const syncOwner = () => {
            const owner = form.elements.owner.value;
            current.classList.toggle('d-none', !owner);
            current.href = `${form.dataset.templateUrl}?owner=${encodeURIComponent(owner)}&year=${form.elements.budget_year.value}`;
        };
        form.elements.owner.addEventListener('change', () => { syncOwner(); check(); });
        syncOwner();

        form.addEventListener('submit', async e => {
            e.preventDefault();
            button.disabled = true;
            try {
                window.location.assign((await send(true)).redirect);
            } catch (err) {
                showError(err.message || 'นำเข้าไม่สำเร็จ');
                button.disabled = false;
            }
        });
    })();
</script>
@endpush
