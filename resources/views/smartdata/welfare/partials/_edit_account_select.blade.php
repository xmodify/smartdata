{{--
    ช่องเลือกบัญชีในหน้าต่าง "แก้ไขรายการ" ใช้ร่วมกันทั้ง 3 สมุด
    แสดงบัญชีทุกสมุด (จัดกลุ่มตามประเภท) เพื่อย้ายรายการที่ลงผิดสมุดได้
    ตัวแปร: $selectId (id ของ select), $label (ข้อความหัวช่อง)
--}}
@php
    $editAccountGroups = ($allActiveAccounts ?? $accounts)->groupBy(fn($a) => $a->scopeLabel());
@endphp
<label class="form-label small fw-semibold">{{ $label }} <span class="text-danger">*</span></label>
<select name="account_id" id="{{ $selectId }}" class="form-select" required>
    @foreach($editAccountGroups as $groupLabel => $groupAccounts)
        <optgroup label="{{ $groupLabel }}">
            @foreach($groupAccounts as $acc)
                <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
<div class="form-text" style="font-size:0.72rem;">ลงผิดสมุด? เลือกบัญชีในสมุดที่ถูกต้องเพื่อย้ายรายการได้</div>
