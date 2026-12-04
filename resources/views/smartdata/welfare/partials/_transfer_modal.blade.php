{{-- Shared Modal: โอนเงินระหว่างบัญชีสวัสดิการ (บัญชีรับ-จ่าย <-> บัญชีเงินยืม <-> บัญชีเงินสด) --}}
@php
    $transferAccounts = $allActiveAccounts ?? collect();
    $defaultFromId = $accounts->first()?->id ?? $transferAccounts->first()?->id;
    $defaultToId = $transferAccounts->first(fn($a) => $a->id !== $defaultFromId)?->id;
    // บัญชีหลักของแต่ละประเภท (เรียงตาม is_default มาแล้ว) สำหรับปุ่มลัดถอน/ฝากเงินสด
    $bankAccountId = $transferAccounts->first(fn($a) => $a->account_scope === \App\Models\WelfareAccount::SCOPE_GENERAL)?->id;
    $cashAccountId = $transferAccounts->first(fn($a) => $a->account_scope === \App\Models\WelfareAccount::SCOPE_CASH)?->id;
    // จัดกลุ่มตัวเลือกตามประเภทสมุดบัญชี (optgroup) แทนการใส่ [ประเภท] นำหน้าชื่อซึ่งซ้ำกับชื่อบัญชี
    $transferAccountGroups = $transferAccounts->groupBy(fn($a) => $a->scopeLabel());
    // ถ้ามีชื่อบัญชีซ้ำกันข้ามประเภท ให้ต่อท้ายประเภทไว้ เพื่อให้แยกออกตอนปิด dropdown
    $duplicateNames = $transferAccounts->countBy('account_name')->filter(fn($n) => $n > 1)->keys();
    $transferOptionLabel = fn($acc) => $acc->account_name
        . ($duplicateNames->contains($acc->account_name) ? ' - ' . $acc->scopeLabel() : '')
        . ' (คงเหลือ ' . number_format($acc->current_balance, 2) . ' บ.)';
@endphp
<div class="modal fade" id="welfareTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#6d28d9;">
                    <i class="fas fa-right-left me-2"></i>โอนเงินระหว่างบัญชีสวัสดิการ
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.transfers.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border small text-muted mb-3 py-2">
                        <i class="fas fa-info-circle me-1" style="color:#6d28d9;"></i>
                        ระบบจะสร้างรายการ <strong>จ่ายออก</strong> ที่บัญชีต้นทาง และ <strong>รับเข้า</strong> ที่บัญชีปลายทางคู่กันให้อัตโนมัติ (เช่น เบิกเงินสดจากธนาคาร หรือนำเงินสดฝากเข้าธนาคาร)
                    </div>
                    @if($bankAccountId && $cashAccountId)
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-sm rounded-pill px-3 btn-outline-success"
                                    onclick="presetWelfareTransfer({{ $bankAccountId }}, {{ $cashAccountId }}, 'ถอนเงินสดจากธนาคารมาถือไว้จ่าย')">
                                <i class="fas fa-money-bill-wave me-1"></i> ถอนเงินสดจากธนาคาร
                            </button>
                            <button type="button" class="btn btn-sm rounded-pill px-3 btn-outline-primary"
                                    onclick="presetWelfareTransfer({{ $cashAccountId }}, {{ $bankAccountId }}, 'นำเงินสดฝากเข้าธนาคาร')">
                                <i class="fas fa-building-columns me-1"></i> ฝากเงินสดเข้าธนาคาร
                            </button>
                        </div>
                    @endif
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">จากบัญชีต้นทาง (จ่ายออก) <span class="text-danger">*</span></label>
                            <select name="from_account_id" id="transfer_from_account" class="form-select" required>
                                @foreach($transferAccountGroups as $groupLabel => $groupAccounts)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach($groupAccounts as $acc)
                                            <option value="{{ $acc->id }}" {{ $acc->id === $defaultFromId ? 'selected' : '' }}>
                                                {{ $transferOptionLabel($acc) }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 text-center my-0">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="swapWelfareTransferAccounts()">
                                <i class="fas fa-arrows-up-down me-1"></i> สลับต้นทาง ↔ ปลายทาง
                            </button>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">ไปยังบัญชีปลายทาง (รับเข้า) <span class="text-danger">*</span></label>
                            <select name="to_account_id" id="transfer_to_account" class="form-select" required>
                                @foreach($transferAccountGroups as $groupLabel => $groupAccounts)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach($groupAccounts as $acc)
                                            <option value="{{ $acc->id }}" {{ $acc->id === $defaultToId ? 'selected' : '' }}>
                                                {{ $transferOptionLabel($acc) }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-semibold">จำนวนเงินโอน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control fw-bold" style="color:#6d28d9;" placeholder="0.00" required>
                        </div>
                        <div class="col-7 col-sm-4">
                            <label class="form-label small fw-semibold">วันที่โอน <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="transfer_tx_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-5 col-sm-3">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" class="form-control px-1" value="{{ date('H:i') }}">
                        </div>

                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง/สลิป</label>
                            <input type="text" name="ref_no" class="form-control" placeholder="(ถ้ามี)">
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" class="form-control" placeholder="เช่น ถอนเงินสดมาถือไว้จ่ายหน้างาน / ฝากเงินสดเข้าธนาคาร">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4 fw-semibold" style="background:#6d28d9;">
                        <i class="fas fa-right-left me-1"></i> ยืนยันโอนระหว่างบัญชี
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
let welfareTransferDatePicker = null;
function openWelfareTransferModal() {
    if (!welfareTransferDatePicker && typeof makeWelfareThaiPicker === 'function') {
        welfareTransferDatePicker = makeWelfareThaiPicker('#transfer_tx_date');
    }
    if (welfareTransferDatePicker) {
        welfareTransferDatePicker.setDate(new Date(), true);
    }
    new bootstrap.Modal(document.getElementById('welfareTransferModal')).show();
}
function swapWelfareTransferAccounts() {
    const fromSel = document.getElementById('transfer_from_account');
    const toSel = document.getElementById('transfer_to_account');
    const tmp = fromSel.value;
    fromSel.value = toSel.value;
    toSel.value = tmp;
}
function presetWelfareTransfer(fromId, toId, note) {
    const modal = document.getElementById('welfareTransferModal');
    document.getElementById('transfer_from_account').value = fromId;
    document.getElementById('transfer_to_account').value = toId;
    const noteInput = modal.querySelector('input[name="note"]');
    // เติมหมายเหตุให้เฉพาะตอนว่าง หรือยังเป็นข้อความจากปุ่มลัดเดิม (ไม่ทับที่ผู้ใช้พิมพ์เอง)
    if (noteInput && (!noteInput.value.trim() || noteInput.value === noteInput.dataset.preset)) {
        noteInput.value = note;
        noteInput.dataset.preset = note;
    }
    modal.querySelector('input[name="amount"]')?.focus();
}
</script>
