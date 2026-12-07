{{-- modal กรอกผลแบบตาราง: ปุ่ม .kpi-open-entry data-url="{kpi.show}?modal=entry" --}}
<div class="modal fade" id="kpiEntryModal" tabindex="-1" data-bs-backdrop="static" data-bs-focus="false" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-lg-down"></div>
</div>

@include('smartdata.kpi.partials._date_picker')

@push('scripts')
    <script>
        (function () {
            const modalEl = document.getElementById('kpiEntryModal');

            // คำนวณให้ดูทันที ค่าจริงคำนวณซ้ำฝั่ง server
            function refreshRow(form, row) {
                const mult = Number(form.dataset.mult);
                const isRatio = mult >= 100;
                const unit = form.dataset.unit || '';
                const scales = JSON.parse(form.dataset.scales || '{}');
                const a = row.querySelector('.kpi-grid-a');
                const b = row.querySelector('.kpi-grid-b');
                const noCase = row.querySelector('.kpi-grid-nocase')?.checked;
                if (b && !a.disabled) {
                    a.readOnly = b.readOnly = !!noCase;
                    if (noCase) a.value = b.value = '';
                }
                let value = null;
                if (!noCase && a.value !== '') value = !isRatio ? Number(a.value) : (Number(b.value) > 0 ? Math.round(a.value / b.value * mult * 100) / 100 : null);

                const op = row.dataset.op, target = Number(row.dataset.target);
                let pass = null;
                if (value !== null && op) pass = { '>=': value >= target, '>': value > target, '<=': value <= target, '<': value < target, '=': Math.abs(value - target) < 0.001 }[op];

                const scaleText = value !== null ? (scales[String(value)] ?? scales[String(Math.round(value))] ?? null) : null;
                row.querySelector('.kpi-grid-value').textContent = value === null ? '-' : (scaleText || (value.toLocaleString() + (mult === 100 ? '%' : (unit ? ' ' + unit : ''))));
                row.querySelector('.kpi-grid-status').innerHTML = noCase ? '<span class="kpi-badge kpi-na">ไม่มีเคส</span>'
                    : pass === null ? '' : '<span class="kpi-badge kpi-' + (pass ? 'ok">✓ ผ่าน' : 'no">✕ ไม่ผ่าน') + '</span>';
                row.querySelector('.kpi-grid-analysis').placeholder = pass === false ? 'ไม่ผ่านเกณฑ์ ระบุสาเหตุและแนวทาง' : '';
            }

            function setup(form) {
                const rows = [...form.querySelectorAll('.kpi-grid-table tbody tr')];
                rows.forEach(row => refreshRow(form, row));
                window.kpiDatePickers?.(form);

                const onEdit = e => {
                    const row = e.target.closest('.kpi-grid-table tr');
                    if (!row) return;
                    refreshRow(form, row);
                    if (row.dataset.confirmed === '1') form.querySelector('.kpi-grid-reason').classList.remove('d-none');
                };
                form.addEventListener('input', onEdit);
                form.addEventListener('change', onEdit);

                // Enter = ลงช่องเดียวกันของรอบถัดไป (ไม่ส่งฟอร์ม)
                form.addEventListener('keydown', e => {
                    if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
                    e.preventDefault();
                    const row = e.target.closest('tr');
                    if (!row) return;
                    const column = ['kpi-grid-a', 'kpi-grid-b', 'kpi-grid-analysis'].find(c => e.target.classList.contains(c));
                    const next = column && rows[rows.indexOf(row) + 1]?.querySelector('.' + column);
                    if (next && !next.disabled) next.focus();
                });

                form.addEventListener('submit', async e => {
                    e.preventDefault();
                    const button = form.querySelector('[type="submit"]');
                    const error = form.querySelector('.kpi-modal-error');
                    button.disabled = true;
                    error.classList.add('d-none');
                    try {
                        const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                        const data = await response.json();
                        if (response.ok) {
                            window.location.reload();
                            return;
                        }
                        error.textContent = Object.values(data.errors || {}).flat()[0] || data.message || 'บันทึกไม่สำเร็จ';
                    } catch (err) {
                        error.textContent = 'บันทึกไม่สำเร็จ กรุณาลองใหม่';
                    }
                    error.classList.remove('d-none');
                    error.scrollIntoView({ block: 'nearest' });
                    button.disabled = false;
                });
            }

            document.addEventListener('click', async e => {
                const button = e.target.closest('.kpi-cancel-result');
                if (!button) return;
                const answer = await Swal.fire({
                    icon: 'warning',
                    title: 'ยกเลิกผลรอบ ' + button.dataset.period + '?',
                    text: 'รอบนี้จะกลับเป็น "ยังไม่ส่ง" ค่าเดิมเก็บไว้ในประวัติ',
                    input: 'text',
                    inputPlaceholder: 'เหตุผลที่ยกเลิก (จำเป็น)',
                    inputAttributes: { maxlength: 500 },
                    inputValidator: value => value.trim() ? undefined : 'กรุณาระบุเหตุผล',
                    showCancelButton: true,
                    confirmButtonText: 'ยกเลิกผล',
                    confirmButtonColor: '#dc2626',
                    cancelButtonText: 'ปิด',
                });
                if (!answer.isConfirmed) return;
                const response = await fetch(button.dataset.url, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': button.dataset.token },
                    body: JSON.stringify({ reason: answer.value.trim() }),
                });
                if (response.ok) window.location.reload();
                else Swal.fire({ icon: 'error', text: 'ยกเลิกผลไม่สำเร็จ' });
            });

            document.addEventListener('click', async e => {
                const trigger = e.target.closest('.kpi-open-entry');
                if (!trigger) return;
                e.preventDefault();
                const response = await fetch(trigger.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) {
                    Swal.fire({ icon: 'error', text: 'เปิดแบบกรอกผลไม่สำเร็จ' });
                    return;
                }
                bootstrap.Modal.getInstance(document.getElementById('kpiResultModal'))?.hide();
                const dialog = modalEl.querySelector('.modal-dialog');
                dialog.innerHTML = await response.text();
                setup(dialog.querySelector('form'));
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        })();
    </script>
@endpush
