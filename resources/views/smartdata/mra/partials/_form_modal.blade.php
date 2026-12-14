{{-- Modal แบบประเมินเวชระเบียน (ไม่สลับหน้า เพื่อคงรายการสุ่ม/ค้นหาไว้ตลอด) --}}
<div class="modal fade" id="mraFormModal" tabindex="-1" data-bs-backdrop="static" aria-labelledby="mraModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-lg-down modal-dialog-scrollable mra-modal-dialog">
        <div class="modal-content border-0 shadow-lg mra-modal-content">
            <div class="modal-header mra-modal-header py-2 px-3 px-md-4">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h6 class="modal-title fw-bold mb-0 text-white" id="mraModalTitle">แบบประเมินเวชระเบียน</h6>
                    <span id="mraModalBadges" class="d-inline-flex flex-wrap gap-1"></span>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <a href="#" id="mraModalCardLink" target="_blank" class="btn btn-sm btn-outline-light d-none">
                        <i class="fa-solid fa-print me-1"></i>พิมพ์ OPD Card
                    </a>
                    <a href="#" id="mraModalFullLink" target="_blank" class="btn btn-sm btn-outline-light" title="เปิดในแท็บใหม่">
                        <i class="fa-solid fa-up-right-from-square"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-light fw-semibold shadow-sm" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i>ปิด
                    </button>
                </div>
            </div>
            <div class="modal-body p-3 p-md-4" id="mraModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2"></div>
                    <div>กำลังโหลดแบบประเมิน...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.initMraAuditModal = function ({ type, searchTable, keyField }) {
    const modalEl = document.getElementById('mraFormModal');
    const titleEl = document.getElementById('mraModalTitle');
    const badgesEl = document.getElementById('mraModalBadges');
    const fullLinkEl = document.getElementById('mraModalFullLink');
    const bodyEl = document.getElementById('mraModalBody');
    const cardLinkEl = document.getElementById('mraModalCardLink');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let openedFromSearch = false;
    let openedTabHash = '#tab-audited';
    let needsRefreshOnTabSwitch = false;

    // กู้แท็บเดิมหลังรีเฟรช (เช่น รีเฟรชจากแท็บ รอแก้ไข)
    if (window.location.hash) {
        const btn = document.querySelector(`button[data-bs-target="${CSS.escape(window.location.hash)}"]`);
        if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
    }

    // ถ้าบันทึกเคสจากแท็บสุ่ม/ค้นหาไว้แล้ว แล้วผู้ใช้สลับไปดูแท็บ ตรวจแล้ว/รอแก้ไข ให้รีเฟรชเพื่ออัปเดตการ์ดและตาราง
    document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', e => {
            const target = e.target.getAttribute('data-bs-target');
            if (needsRefreshOnTabSwitch && target !== '#tab-search') {
                window.location.hash = target;
                window.location.reload();
            }
        });
    });

    async function openAuditModal(url, fromSearch, tabHash) {
        openedFromSearch = fromSearch;
        openedTabHash = tabHash || '#tab-audited';
        titleEl.textContent = 'กำลังโหลดแบบประเมิน...';
        badgesEl.innerHTML = '';
        fullLinkEl.href = url;
        cardLinkEl.classList.add('d-none');
        bodyEl.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2"></div><div>กำลังดึงข้อมูลเคสจาก HOSxP...</div></div>';
        bsModal.show();

        try {
            const sep = url.includes('?') ? '&' : '?';
            const res = await fetch(`${url}${sep}modal=1`, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || !data.html) {
                throw new Error(data?.message || `HTTP ${res.status}`);
            }

            titleEl.textContent = data.title || 'แบบประเมินเวชระเบียน';
            fullLinkEl.href = data.full_url || url;
            if (data.card_url) {
                cardLinkEl.href = data.card_url;
                cardLinkEl.classList.remove('d-none');
                cardLinkEl.classList.toggle('opacity-50', Boolean(data.card_denied));
                if (data.card_denied) cardLinkEl.dataset.mraDeny = 'พิมพ์ OPD Card';
                else delete cardLinkEl.dataset.mraDeny;
            }
            const badgeList = Array.isArray(data.badges)
                ? data.badges
                : (data.badge ? [{ text: data.badge, class: 'bg-info' }] : []);
            badgesEl.innerHTML = badgeList.map(b => `<span class="badge ${esc(b.class)}">${esc(b.text)}</span>`).join('');

            bodyEl.innerHTML = data.html;
            bodyEl.scrollTop = 0;

            window.initMraAuditForm(bodyEl, {
                type,
                ajax: true,
                onSaved: (saved) => {
                    bsModal.hide();
                    Swal.fire({
                        toast: true, position: 'top-end', icon: 'success',
                        title: saved.message || 'บันทึกผลเรียบร้อย',
                        timer: 2200, showConfirmButton: false,
                    });

                    if (openedFromSearch && searchTable) {
                        needsRefreshOnTabSwitch = true;
                        // อัปเดตเฉพาะแถวที่เพิ่งตรวจในตารางค้นหา/สุ่ม โดยไม่ล้างรายการอื่น
                        searchTable.rows().every(function () {
                            const rowData = this.data();
                            if (rowData && String(rowData[keyField]) === String(saved.key)) {
                                rowData.audit_id = saved.audit_id;
                                this.invalidate();
                            }
                        });
                        searchTable.draw(false);
                    } else {
                        window.location.hash = openedTabHash;
                        window.location.reload();
                    }
                },
            });
        } catch (err) {
            bodyEl.innerHTML = `<div class="alert alert-danger m-3"><i class="fa-solid fa-triangle-exclamation me-1"></i>ไม่สามารถโหลดแบบประเมินได้: ${esc(err.message)}</div>`;
        }
    }

    document.addEventListener('click', e => {
        const link = e.target.closest('a.btn-open-audit');
        if (!link) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        const pane = link.closest('.tab-pane');
        const tabHash = pane ? `#${pane.id}` : '#tab-audited';
        openAuditModal(link.href, tabHash === '#tab-search', tabHash);
    });
};
</script>
