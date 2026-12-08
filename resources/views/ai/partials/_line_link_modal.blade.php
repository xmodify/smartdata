<!-- Self-Service LINE OA Account Linking Modal (สำหรับ จนท. ที่มี allow_copilot = Y) -->
<div class="modal fade" id="lineLinkModal" tabindex="-1" aria-labelledby="lineLinkModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h5 class="modal-title fw-bold text-dark" id="lineLinkModalLabel">
                    <i class="fab fa-line text-success me-2"></i>ผูก LINE ดองกี้ (แชตส่วนตัว 1:1)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div id="line-link-loading" class="text-center py-4 text-muted small">
                    <div class="spinner-border spinner-border-sm text-success me-2"></div>กำลังตรวจสอบสถานะการผูกบัญชี LINE...
                </div>

                <!-- Linked State -->
                <div id="line-link-connected" style="display: none;">
                    <div class="alert alert-success border-0 rounded-3 small mb-3">
                        <div class="fw-bold mb-1"><i class="fas fa-check-circle me-1"></i> ผูกบัญชี LINE เรียบร้อยแล้ว</div>
                        <div>ชื่อ LINE: <strong id="line-connected-name">-</strong></div>
                        <div>โมดูลปัจจุบันบน LINE: <code id="line-connected-module">-</code></div>
                        <div class="text-muted mt-1" style="font-size: 0.78rem;">ผูกเมื่อ <span id="line-connected-at">-</span> • ถามแล้ว <span id="line-connected-count">0</span> ครั้ง</div>
                    </div>
                    <div class="p-3 bg-light rounded-3 small mb-3">
                        <div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3">
                            <div class="flex-grow-1">
                                <div class="fw-bold text-dark mb-1">วิธีใช้งานบน LINE ส่วนตัว:</div>
                                <ul class="mb-0 ps-3 text-muted">
                                    <li>พิมพ์คำถามได้ทันที (ไม่ต้องพิมพ์คำว่า "ดองกี้" นำหน้า)</li>
                                    <li>พิมพ์ <code>/home</code> หรือกดปุ่ม <strong>🏠 หน้าหลัก</strong> เพื่อสลับระหว่างโมดูลที่คุณมีสิทธิ์</li>
                                    <li>สิทธิ์ข้อมูลอ้างอิงจากบัญชี SmartData ของคุณโดยตรง</li>
                                </ul>
                            </div>
                            <div class="text-center flex-shrink-0">
                                <a href="{{ asset('images/L_addfriends_donkey.png') }}" target="_blank" title="คลิกเพื่อขยาย QR Code">
                                    <img src="{{ asset('images/M_addfriends_donkey.png') }}" alt="QR Code เพิ่มเพื่อน LINE ดองกี้"
                                         class="bg-white p-1 rounded-3 border shadow-sm" style="width: 108px; height: 108px; object-fit: contain;">
                                </a>
                                <div class="text-muted mt-1" style="font-size: 0.7rem;">สแกนเปิดแชตดองกี้</div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="unlinkLineAccount()">
                            <i class="fas fa-unlink me-1"></i> ยกเลิกการผูก LINE
                        </button>
                    </div>
                </div>

                <!-- Unlinked State -->
                <div id="line-link-unconnected" style="display: none;">
                    <div id="line-disabled-notice" class="alert alert-warning border-0 rounded-3 small mb-3" style="display: none;">
                        <i class="fas fa-info-circle me-1"></i> ผู้ดูแลระบบยังไม่ได้เปิดใช้งาน LINE OA ในหน้าตั้งค่า AI Engine (ยังสามารถสร้างรหัสเตรียมไว้ได้)
                    </div>
                    <p class="small text-muted mb-3">
                        ผูกบัญชี SmartData ของคุณกับ LINE ส่วนตัว เพื่อคุยกับดองกี้ในทุกโมดูลที่คุณมีสิทธิ์ได้จากมือถือ (ปลอดภัยตามสิทธิ์ SmartData + PDPA)
                    </p>

                    <div class="p-3 bg-light border rounded-3 text-center mb-3">
                        <div class="small fw-bold text-dark mb-2">
                            <span class="badge bg-success rounded-pill me-1">1</span>สแกน QR Code เพื่อเพิ่มเพื่อน LINE ดองกี้
                        </div>
                        <a href="{{ asset('images/L_addfriends_donkey.png') }}" target="_blank" title="คลิกเพื่อขยาย QR Code">
                            <img src="{{ asset('images/M_addfriends_donkey.png') }}" alt="QR Code เพิ่มเพื่อน LINE ดองกี้"
                                 class="bg-white p-2 rounded-3 border shadow-sm" style="width: 168px; height: 168px; object-fit: contain;">
                        </a>
                        <div class="text-muted mt-2" style="font-size: 0.75rem;">
                            เปิดแอป LINE → เพิ่มเพื่อน → สแกน QR Code (คลิกที่รูปเพื่อขยาย)
                        </div>
                    </div>

                    <div id="line-code-box" class="p-3 bg-light border rounded-3 text-center mb-3" style="display: none;">
                        <div class="small text-muted mb-1">
                            <span class="badge bg-success rounded-pill me-1">2</span>ส่งข้อความนี้ไปที่แชตส่วนตัวของบอท LINE ดองกี้ (อายุรหัส 10 นาที):
                        </div>
                        <div class="d-flex justify-content-center align-items-center flex-wrap gap-2 my-2">
                            <code id="line-code-command" class="fs-4 fw-bold text-success px-3 py-1 bg-white rounded-3 border">link 000000</code>
                            <button type="button" id="btn-copy-line-code" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="copyLineLinkCommand()">
                                <i class="fas fa-copy me-1"></i> คัดลอก
                            </button>
                        </div>
                        <div class="text-muted" style="font-size: 0.75rem;">หลังจากส่งรหัสใน LINE แล้ว กดปุ่มตรวจสอบสถานะเพื่อยืนยัน</div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm" onclick="generateLineLinkCode()">
                            <i class="fas fa-key me-1"></i> สร้างรหัสผูก LINE (6 หลัก)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="loadLineLinkStatus()">
                            <i class="fas fa-sync-alt me-1"></i> ตรวจสอบสถานะ
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openLineLinkModal() {
    const modalEl = document.getElementById('lineLinkModal');
    if (!modalEl) return;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
    loadLineLinkStatus();
}

// ปุ่ม "ผูก LINE" ในหัวหน้าแชต: ผูกแล้ว → เขียว "เชื่อมแล้ว ✓" · ยังไม่ผูก → "ผูก LINE" · แอดมินปิด LINE และยังไม่ผูก → ซ่อนปุ่ม
function applyLineLinkButtonState(data) {
    if (!data || !data.success) return;
    document.querySelectorAll('.sd-line-link-btn').forEach(function (btn) {
        const label = btn.querySelector('.line-btn-label');
        const linkedText = btn.dataset.linkedText || 'LINE เชื่อมแล้ว ✓';
        const unlinkedText = btn.dataset.unlinkedText || 'ผูก LINE';
        if (data.linked) {
            btn.style.display = '';
            btn.classList.remove('btn-outline-success');
            btn.classList.add('btn-success');
            if (label) label.textContent = linkedText;
            btn.title = 'บัญชี LINE ผูกแล้ว — ดูวิธีใช้งานหรือยกเลิกการผูก';
        } else if (!data.line_enabled) {
            btn.style.display = 'none';
        } else {
            btn.style.display = '';
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-success');
            if (label) label.textContent = unlinkedText;
            btn.title = 'ผูกบัญชี LINE ส่วนตัวเพื่อคุยกับดองกี้บนมือถือ';
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    if (!document.querySelector('.sd-line-link-btn')) return;
    fetch('{{ route('ai.line_link.status') }}', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(applyLineLinkButtonState)
        .catch(() => {});
});

function loadLineLinkStatus() {
    const loading = document.getElementById('line-link-loading');
    const conn = document.getElementById('line-link-connected');
    const unconn = document.getElementById('line-link-unconnected');
    if (loading) loading.style.display = 'block';
    if (conn) conn.style.display = 'none';
    if (unconn) unconn.style.display = 'none';

    fetch('{{ route('ai.line_link.status') }}', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            if (loading) loading.style.display = 'none';
            if (!data.success) return;
            applyLineLinkButtonState(data);
            if (data.linked) {
                if (conn) conn.style.display = 'block';
                document.getElementById('line-connected-name').textContent = data.line_display_name || '(เชื่อมต่อแล้ว)';
                document.getElementById('line-connected-module').textContent = data.active_module_code || '-';
                document.getElementById('line-connected-at').textContent = data.linked_at || '-';
                document.getElementById('line-connected-count').textContent = data.message_count || 0;
            } else {
                if (unconn) unconn.style.display = 'block';
                const notice = document.getElementById('line-disabled-notice');
                if (notice) notice.style.display = data.line_enabled ? 'none' : 'block';
                const codeBox = document.getElementById('line-code-box');
                if (data.link_command && codeBox) {
                    document.getElementById('line-code-command').textContent = data.link_command;
                    codeBox.style.display = 'block';
                } else if (codeBox) {
                    codeBox.style.display = 'none';
                }
            }
        });
}

function generateLineLinkCode() {
    fetch('{{ route('ai.line_link.generate') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            alert(data.message || 'ไม่สามารถสร้างรหัสได้');
            return;
        }
        document.getElementById('line-code-command').textContent = data.link_command;
        document.getElementById('line-code-box').style.display = 'block';
    });
}

function copyLineLinkCommand() {
    const text = document.getElementById('line-code-command')?.textContent || '';
    if (!text) return;
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.getElementById('btn-copy-line-code');
        if (btn) {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check me-1"></i> คัดลอกแล้ว';
            setTimeout(() => { btn.innerHTML = orig; }, 1500);
        }
    });
}

function unlinkLineAccount() {
    if (!confirm('ยืนยันยกเลิกการผูกบัญชี LINE ของคุณ?')) return;
    fetch('{{ route('ai.line_link.unlink') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(r => r.json())
    .then(() => loadLineLinkStatus());
}
</script>
