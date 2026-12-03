<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header text-white border-0" style="background: var(--module-gradient, linear-gradient(135deg, #004b99 0%, #0268c7 50%, #0ea5e9 100%));">
                <h5 class="modal-title fw-bold" id="changePasswordModalLabel">
                    <i class="fas fa-key me-2"></i>เปลี่ยนรหัสผ่าน
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="changePasswordForm">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">รหัสผ่านปัจจุบัน</label>
                        <input type="password" name="current_password" class="form-control bg-light border-0 shadow-sm" placeholder="ระบุรหัสผ่านเดิม" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">รหัสผ่านใหม่</label>
                        <input type="password" name="password" class="form-control bg-light border-0 shadow-sm" placeholder="อย่างน้อย 8 ตัวอักษร" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" name="password_confirmation" class="form-control bg-light border-0 shadow-sm" placeholder="ระบุรหัสผ่านใหม่ซ้ำอีกครั้ง" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4 shadow-sm" style="background: var(--module-gradient, linear-gradient(135deg, #004b99 0%, #0268c7 100%)); border: none;">
                        บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
