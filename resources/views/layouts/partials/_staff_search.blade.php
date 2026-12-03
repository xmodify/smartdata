<style>
    .sd-staff-search-results {
        position: absolute;
        left: 0;
        right: 0;
        top: 100%;
        z-index: 1085;
        max-height: 250px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
    }
    .sd-staff-search-results .list-group-item {
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
    }
    .sd-staff-search-results .list-group-item:hover {
        background: #f0fdfa;
    }
</style>
<script>
/**
 * SmartData Standard Live Hospital Staff Search
 * Supports both element IDs (inputId, resultsId, clearBtnId) and direct DOM elements (inputEl, resultsEl).
 */
window.initSmartDataStaffSearch = function ({
    inputId = null,
    resultsId = null,
    clearBtnId = null,
    inputEl = null,
    resultsEl = null,
    clearBtnEl = null,
    endpoint = @json(route('staff.search')),
    emptyHint = 'ไม่พบรายชื่อเจ้าหน้าที่ที่ตรงกัน (สามารถพิมพ์กรอกข้อมูลเองได้)',
    fillInputOnSelect = true,
    onSelect = null
} = {}) {
    const input = inputEl || (inputId ? document.getElementById(inputId) : null);
    const box = resultsEl || (resultsId ? document.getElementById(resultsId) : null);
    const clearBtn = clearBtnEl || (clearBtnId ? document.getElementById(clearBtnId) : null);
    if (!input || !box) return;

    let timer = null;
    let controller = null;

    const escapeHtml = (str) => String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const runSearch = (query) => {
        if (controller) controller.abort();
        controller = new AbortController();

        box.innerHTML = '<div class="list-group-item text-muted small py-2"><i class="fas fa-spinner fa-spin me-2"></i>กำลังค้นหารายชื่อเจ้าหน้าที่...</div>';
        box.style.display = 'block';

        fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: controller.signal
        })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(rows => {
                box.innerHTML = '';
                if (!Array.isArray(rows) || !rows.length) {
                    box.innerHTML = `<div class="list-group-item text-muted small py-2"><i class="fas fa-search me-1"></i>${escapeHtml(emptyHint)}</div>`;
                    box.style.display = 'block';
                    return;
                }
                rows.forEach(item => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action text-start py-2';
                    const subParts = [item.position, item.department, item.cid ? ('CID: ' + item.cid) : ''].filter(Boolean);
                    btn.innerHTML =
                        `<div class="d-flex justify-content-between align-items-center gap-2">` +
                        `  <span class="fw-semibold text-dark">${escapeHtml(item.name)}</span>` +
                        `  <span class="badge bg-light text-secondary border" style="font-size:0.68rem;">${escapeHtml(item.source || 'HRD')}</span>` +
                        `</div>` +
                        `<div class="text-muted small">${escapeHtml(subParts.join(' · ') || '-')}</div>`;
                    btn.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        if (fillInputOnSelect) {
                            input.value = item.name || '';
                        }
                        if (clearBtn) clearBtn.style.display = input.value ? '' : 'none';
                        box.style.display = 'none';
                        if (typeof onSelect === 'function') onSelect(item);
                    });
                    box.appendChild(btn);
                });
                box.style.display = 'block';
            })
            .catch(err => {
                if (err.name === 'AbortError') return;
                box.innerHTML = '<div class="list-group-item text-danger small py-2">ไม่สามารถค้นหารายชื่อได้ในขณะนี้</div>';
                box.style.display = 'block';
            });
    };

    input.addEventListener('input', function () {
        const q = this.value.trim();
        if (clearBtn) clearBtn.style.display = q ? '' : 'none';
        clearTimeout(timer);
        timer = setTimeout(() => runSearch(q), 200);
    });

    input.addEventListener('focus', function () {
        const q = this.value.trim();
        clearTimeout(timer);
        timer = setTimeout(() => runSearch(q), 100);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            input.value = '';
            clearBtn.style.display = 'none';
            box.style.display = 'none';
            input.focus();
        });
    }

    document.addEventListener('click', (e) => {
        if (!input.contains(e.target) && !box.contains(e.target)) {
            box.style.display = 'none';
        }
    });
};

// Backward-compatible alias
window.initWelfareStaffSearch = window.initSmartDataStaffSearch;
</script>
