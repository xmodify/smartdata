{{-- เดือนของเคสที่จะค้นหา/สุ่ม: ปีงบประมาณ + เดือน (ค่าเริ่มต้น = เดือนปัจจุบัน) — ส่งเฉพาะ month=Y-m --}}
@php
    $nowMonth = now()->month;
    $nowYear = now()->year + ($nowMonth >= 10 ? 544 : 543);
@endphp
<div class="col-6 col-md-auto">
    <label class="form-label small mb-1" for="searchYear">ปีงบประมาณ</label>
    <div class="input-group input-group-sm shadow-sm input-group-budget" style="border-radius: 8px; overflow: hidden; width: 180px;">
        <select id="searchYear" class="form-select">
            @foreach ($budget_year_select as $row)
                <option value="{{ $row->LEAVE_YEAR_ID }}" @selected((int) $row->LEAVE_YEAR_ID === $nowYear)>{{ $row->LEAVE_YEAR_NAME }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="col-6 col-md-auto">
    <label class="form-label small mb-1" for="searchMonth">{{ $label }}</label>
    <div class="input-group input-group-sm shadow-sm input-group-month" style="border-radius: 8px; overflow: hidden; width: 160px;">
        <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
        <select name="month" id="searchMonth" class="form-select border-start-0 ps-0">
            @foreach ([10, 11, 12, 1, 2, 3, 4, 5, 6, 7, 8, 9] as $m)
                @php $first = sprintf('%d-%02d-01', $nowYear - ($m >= 10 ? 544 : 543), $m); @endphp
                <option value="{{ substr($first, 0, 7) }}" data-month="{{ $m }}" @selected($m === $nowMonth)>{{ preg_replace('/^\d+\s+/u', '', DateThai($first)) }}</option>
            @endforeach
        </select>
    </div>
</div>
<script>
// เปลี่ยนปีงบประมาณ → ปรับค่าและปี พ.ศ. ของตัวเลือกเดือนตาม (ต.ค.-ธ.ค. เป็นปีก่อนหน้า)
document.getElementById('searchYear').addEventListener('change', function () {
    const year = parseInt(this.value, 10);
    if (isNaN(year)) return;
    document.querySelectorAll('#searchMonth option').forEach(o => {
        const m = Number(o.dataset.month);
        const ce = year - (m >= 10 ? 544 : 543);
        o.value = `${ce}-${String(m).padStart(2, '0')}`;
        o.textContent = o.textContent.replace(/\d{4}$/, ce + 543);
    });
});
</script>
