{{-- Checkbox เลือกเส้นกราฟ (แบบ Task Manager) — ใช้คู่กับ window.srvBindSeriesToggle() ใน show.blade.php · ลำดับต้องตรงกับ datasets --}}
<div class="d-flex flex-wrap align-items-center gap-3 small srv-series-toggle mb-2" id="{{ $id }}">
    <span class="text-muted">แสดง:</span>
    @foreach([['CPU %', '#2563eb'], ['Memory %', '#16a34a'], ['Disk %', '#9333ea'], ['Network (kbps)', '#ea580c']] as $i => [$lbl, $color])
        <label class="d-inline-flex align-items-center gap-1 mb-0 user-select-none" style="cursor:pointer;">
            <input class="form-check-input mt-0" type="checkbox" data-series="{{ $i }}" checked style="--c: {{ $color }};">
            <span class="d-inline-block rounded" style="width:16px;height:4px;background:{{ $color }};"></span>
            {{ $lbl }}
        </label>
    @endforeach
</div>
