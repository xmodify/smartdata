@php
    $showShift = $showShift ?? false;
    $icon = $icon ?? 'fas fa-chart-line';
    $subtitle = $subtitle ?? null;
    $shiftOptions = $shift_options ?? \App\Http\Controllers\Hosxp\PhysicController::SHIFT_OPTIONS;
    $currentShift = $shift ?? 'all';
@endphp

<div class="clinic-header d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mt-3">
    <div>
        <h5 class="text-dark mb-0 fw-bold">
            <i class="{{ $icon }} text-clinic me-2"></i>{{ $title }}
        </h5>
        <div class="text-muted small mt-1 d-flex flex-wrap align-items-center gap-2">
            <span>ปีงบประมาณ {{ $budget_year }}</span>
            <span class="text-clinic fw-semibold">
                <i class="fas fa-calendar-alt me-1"></i>{{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}
            </span>
            @if ($showShift && $currentShift !== 'all')
                <span class="badge rounded-pill bg-clinic text-white px-2 py-1">
                    <i class="fas fa-clock me-1"></i>{{ $shiftOptions[$currentShift] ?? $currentShift }}
                </span>
            @endif
        </div>
        @if ($subtitle)
            <div class="text-muted small mt-1">{{ $subtitle }}</div>
        @endif
    </div>

    <form action="" method="GET" id="filter-form" class="m-0 clinic-filter-form">
        <input type="hidden" name="budget_year_changed" id="budget_year_changed" value="0">

        <div class="input-group input-group-sm shadow-sm clinic-date-group" style="border-radius: 8px; overflow: hidden;">
            <span class="input-group-text bg-white border-end-0 text-clinic"><i class="fas fa-calendar-alt"></i></span>
            <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0"
                value="{{ $start_date }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;">
        </div>

        <div class="input-group input-group-sm shadow-sm clinic-date-group" style="border-radius: 8px; overflow: hidden;">
            <span class="input-group-text bg-white border-end-0 text-clinic"><i class="fas fa-calendar-alt"></i></span>
            <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0"
                value="{{ $end_date }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;">
        </div>

        @if ($showShift)
            <div class="input-group input-group-sm shadow-sm clinic-shift-group" style="border-radius: 8px; overflow: hidden;">
                <span class="input-group-text bg-white border-end-0 text-clinic"><i class="fas fa-clock"></i></span>
                <select class="form-select border-start-0 ps-0" name="shift" id="shift" style="font-size: 0.8rem;">
                    @foreach ($shiftOptions as $key => $label)
                        <option value="{{ $key }}" {{ $currentShift === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="input-group input-group-sm shadow-sm clinic-budget-group" style="border-radius: 8px; overflow: hidden;">
            <select class="form-select border-end-0" name="budget_year" id="budget_year" style="font-size: 0.8rem;">
                @foreach ($budget_year_select as $row)
                    <option value="{{ $row->LEAVE_YEAR_ID }}"
                        {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>
                        {{ $row->LEAVE_YEAR_NAME }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-clinic text-white px-3" style="font-size: 0.8rem;">
                <i class="fas fa-search me-1"></i>ค้นหา
            </button>
        </div>
    </form>
</div>
