{{-- modal ของตัวชี้วัด (ดูผล / กรอกผล / เพิ่มแก้ไข) ใช้ร่วมทุกหน้า คู่กับ _item_actions --}}
    <div class="modal fade" id="kpiItemModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"></div>
    </div>

    <div class="modal fade" id="kpiResultModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"></div>
    </div>

@include('smartdata.kpi.partials._entry_host')

@push('scripts')
    @include('layouts.partials._staff_search')
<script>
    (function () {
        const itemModalEl = document.getElementById('kpiItemModal');

        function setupItemForm(form) {
            // เจ้าของเป็นองค์กรอยู่แล้ว ไม่ต้องเลือก "แสดงในหน้า KPI องค์กร"
            const owner = form.querySelector('.kpi-owner');
            const toggleShowOrg = () => form.querySelector('.kpi-show-org').hidden = owner.value === 'org:ORG';
            if (owner) {
                owner.addEventListener('change', toggleShowOrg);
                toggleShowOrg();
            }

            // ไม่กำหนดเป้า = ปิดช่องค่าเป้าหมายให้ชัดเจน
            const targetOp = form.querySelector('[name="target_op"]');
            const targetVal = form.querySelector('[name="target_value"]');
            if (targetOp && targetVal) {
                const syncTarget = () => {
                    const hasOp = targetOp.value !== '';
                    targetVal.disabled = !hasOp;
                    targetVal.placeholder = hasOp ? '' : 'ไม่ต้องกรอก';
                    if (!hasOp) targetVal.value = '';
                };
                targetOp.addEventListener('change', syncTarget);
                syncTarget();
            }

            const assigned = form.querySelector('.kpi-assigned');
            const staffInput = form.querySelector('.kpi-staff');
            const staffClear = form.querySelector('.kpi-staff-clear');
            assigned.addEventListener('click', e => e.target.closest('.btn-close')?.closest('[data-user]').remove());
            initSmartDataStaffSearch({
                inputEl: staffInput,
                resultsEl: form.querySelector('.kpi-staff-results'),
                clearBtnEl: staffClear,
                fillInputOnSelect: false,
                emptyHint: 'ไม่พบรายชื่อเจ้าหน้าที่ที่ตรงกัน',
                onSelect: staff => {
                    const id = Number(staff.user_id);
                    if (!id) {
                        Swal.fire({ icon: 'warning', title: 'ยังไม่มีบัญชีผู้ใช้', text: 'ให้ผู้ดูแลระบบสร้างบัญชีให้เจ้าหน้าที่คนนี้ก่อน' });
                        return;
                    }
                    if (!assigned.querySelector(`[data-user="${id}"]`)) {
                        const chip = document.createElement('span');
                        chip.className = 'badge text-bg-light border fs-6 fw-normal';
                        chip.dataset.user = id;
                        chip.textContent = staff.name + ' ';
                        chip.insertAdjacentHTML('beforeend', `<input type="hidden" name="user_ids[]" value="${id}"><button type="button" class="btn-close ms-1" style="font-size:.6rem" aria-label="นำออก"></button>`);
                        assigned.appendChild(chip);
                    }
                    if (staffInput) staffInput.value = '';
                    if (staffClear) staffClear.style.display = 'none';
                }
            });

            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (owner?.dataset.hasResults === '1' && owner.value !== owner.dataset.original) {
                    const answer = await Swal.fire({ icon: 'warning', title: 'ย้ายเจ้าของตัวชี้วัด?', text: 'ผลที่บันทึกไว้จะย้ายไปอยู่กับเจ้าของใหม่ด้วย', showCancelButton: true, confirmButtonText: 'ย้าย', cancelButtonText: 'ยกเลิก' });
                    if (!answer.isConfirmed) return;
                }
                const button = form.querySelector('[type="submit"]');
                const error = form.querySelector('.kpi-modal-error');
                button.disabled = true;
                error.classList.add('d-none');
                try {
                    const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    const data = await response.json();
                    if (response.ok) {
                        // หน้าตั้งค่าไปยังตัวกรองของรายการที่บันทึก หน้าอื่นอยู่ที่เดิม
                        if (window.location.pathname.endsWith('/kpi/settings')) window.location.assign(data.redirect);
                        else window.location.reload();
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

        async function openItemModal(url) {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) {
                Swal.fire({ icon: 'error', text: 'เปิดแบบฟอร์มไม่สำเร็จ' });
                return;
            }
            const dialog = itemModalEl.querySelector('.modal-dialog');
            dialog.innerHTML = await response.text();
            setupItemForm(dialog.querySelector('form'));
            bootstrap.Modal.getOrCreateInstance(itemModalEl).show();
        }

        // ผูกที่ document เพราะ DataTables ถอดแถวหน้าอื่นออกจาก DOM
        document.addEventListener('click', e => {
            const trigger = e.target.closest('.kpi-open-item');
            if (!trigger) return;
            openItemModal(trigger.dataset.url);
        });

        // กดที่ว่างของแถวในหน้าติดตาม = ดูผลของตัวนั้น
        document.addEventListener('click', e => {
            const row = e.target.closest('.kpi-row[data-status]');
            if (row && !e.target.closest('a, button, .dropdown')) row.querySelector('a.kpi-open-result')?.click();
        });

        // ผลการดำเนินงานเปิดเป็น modal (กด Ctrl/ปุ่มกลางยังเปิดหน้าเต็มในแท็บใหม่ได้)
        const resultModalEl = document.getElementById('kpiResultModal');
        window.kpiOpenResultModal = async function (href) {
            const url = new URL(href, window.location.origin);
            url.searchParams.set('modal', '1');
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) {
                window.location.assign(href);
                return;
            }
            resultModalEl.querySelector('.modal-dialog').innerHTML = await response.text();
            bootstrap.Modal.getOrCreateInstance(resultModalEl).show();
        };
        document.addEventListener('click', e => {
            const link = e.target.closest('.kpi-open-result');
            if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
            e.preventDefault();
            window.kpiOpenResultModal(link.href);
        });

        // modal ดึงหน่วยงาน: ค้นหาและเลือกทั้งหมดเฉพาะที่แสดง
        const importModal = document.getElementById('kpiImportModal');
        importModal?.addEventListener('input', e => {
            const rows = [...importModal.querySelectorAll('.kpi-import-row')];
            if (e.target.matches('.kpi-import-search')) {
                const q = e.target.value.trim().toLowerCase();
                rows.forEach(row => row.classList.toggle('d-none', !row.textContent.toLowerCase().includes(q)));
            }
            if (e.target.matches('.kpi-import-all')) {
                rows.filter(row => !row.classList.contains('d-none')).forEach(row => row.querySelector('input').checked = e.target.checked);
            }
        });

        // มาจากปุ่ม "เพิ่มตัวชี้วัดองค์กร" ในหน้า KPI องค์กร
        if (new URLSearchParams(window.location.search).has('add')) {
            const add = document.getElementById('kpiAddItem');
            if (add) openItemModal(add.dataset.url);
        }
    })();
</script>
@endpush
