{{-- ตัวกรองวันที่ตรวจ: ปีงบประมาณ + เดือน (หรือทั้งปีงบ) --}}
<form action="" method="GET" class="m-0 header-form-controls">
    <span class="me-1 fw-bold text-muted small">เดือนที่ตรวจ:</span>
    <div class="input-group input-group-sm shadow-sm input-group-budget" style="border-radius: 8px; overflow: hidden; width: 180px;">
        <select class="form-select" name="budget_year" id="periodYear" style="font-size: 0.8rem;">
            @foreach ($budget_year_select as $row)
                <option value="{{ $row->LEAVE_YEAR_ID }}" {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>
                    {{ $row->LEAVE_YEAR_NAME }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="input-group input-group-sm shadow-sm input-group-month" style="border-radius: 8px; overflow: hidden; width: 230px;">
        <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
        <select name="month" id="periodMonth" class="form-select border-start-0 ps-0" style="font-size: 0.8rem;">
            <option value="">ทั้งปีงบ</option>
            @foreach ([10, 11, 12, 1, 2, 3, 4, 5, 6, 7, 8, 9] as $m)
                @php $y = $budget_year - ($m >= 10 ? 544 : 543); @endphp
                <option value="{{ $m }}" @selected($month === $m)>{{ preg_replace('/^\d+\s+/u', '', DateThai(sprintf('%d-%02d-01', $y, $m))) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary px-3" style="font-size: 0.8rem;">
            <i class="fas fa-search"></i> ค้นหา
        </button>
    </div>
</form>
<script>
// เปลี่ยนปีงบประมาณ → ปรับปี พ.ศ. ของตัวเลือกเดือนตาม (ต.ค.-ธ.ค. เป็นปีก่อนหน้า)
document.getElementById('periodYear').addEventListener('change', function () {
    const year = parseInt(this.value, 10);
    if (isNaN(year)) return;
    document.querySelectorAll('#periodMonth option').forEach(o => {
        if (o.value) o.textContent = o.textContent.replace(/\d{4}$/, Number(o.value) >= 10 ? year - 1 : year);
    });
});
</script>
