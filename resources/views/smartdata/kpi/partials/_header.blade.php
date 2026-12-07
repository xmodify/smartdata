{{-- โครงหัวหน้าเดียวกับหน้า Audit MRA: ไอคอน + ชื่อ + คำอธิบาย (ซ้าย) ตัวกรอง (ขวา) --}}
<div class="kpi-header d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3" style="min-width: 0;">
        <div class="kpi-icon"><i class="fas {{ $icon ?? 'fa-bullseye' }}"></i></div>
        <div style="min-width: 0;">
            <h5 class="mb-0 fw-bold">{{ $title }}</h5>
            @if(!empty($subtitle))<small class="text-muted">{{ $subtitle }}</small>@endif
        </div>
    </div>
    @isset($years)
        <form method="GET" class="m-0 header-form-controls">
            @foreach(request()->except(array_merge(['year', 'add'], empty($units) ? [] : ['unit'])) as $key => $value)
                @if(is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            @if(!empty($units))
                <select name="unit" class="form-select form-select-sm shadow-sm kpi-unit" aria-label="หน่วยงาน" onchange="this.form.submit()">
                    @foreach($units as $id => $name)
                        <option value="{{ $id }}" @selected((string) $id === (string) $code)>{{ $name }}</option>
                    @endforeach
                </select>
            @endif
            <div class="input-group input-group-sm shadow-sm input-group-budget">
                <select name="year" class="form-select border-end-0" aria-label="ปีงบประมาณ">
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected((int) $y === (int) $year)>ปีงบประมาณ {{ $y }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary px-3"><i class="fas fa-search"></i> ค้นหา</button>
            </div>
        </form>
    @endisset
</div>
