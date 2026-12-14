{{-- สุ่มเคสเป็น % ของเคสทั้งเดือนตามเงื่อนไข หรือระบุจำนวนเคส --}}
<div class="col-auto d-flex align-items-end gap-1">
    <div class="input-group input-group-sm" style="width: 170px;">
        <input type="number" name="n" id="randomN" value="10" min="1" max="100" class="form-control" aria-label="ขนาดตัวอย่าง">
        <select name="unit" id="randomUnit" class="form-select" style="max-width: 95px;" aria-label="หน่วย">
            <option value="percent" selected>%</option>
            <option value="case">เคส</option>
        </select>
    </div>
    <button type="button" id="btnRandom" @unless($canCreate) data-mra-deny="สุ่มเคสเพื่อประเมิน" @endunless class="btn btn-sm btn-warning text-nowrap {{ $canCreate ? '' : 'opacity-50' }}"><i class="fa-solid fa-shuffle me-1"></i>สุ่มเคส (ยังไม่ตรวจ)</button>
</div>
<script>
document.getElementById('randomUnit').addEventListener('change', function () {
    const n = document.getElementById('randomN');
    n.max = this.value === 'percent' ? 100 : {{ \App\Services\Mra\MraHosxpService::RANDOM_MAX }};
    if (Number(n.value) > Number(n.max)) n.value = n.max;
});
</script>
