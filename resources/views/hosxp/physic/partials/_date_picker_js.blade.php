{{-- ปฏิทินไทย พ.ศ. ตาม docs/standards/date_picker_standard.md --}}
@once
@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
<script>
    (function () {
        if (typeof flatpickr === 'undefined') return;

        const yearOffset = 543;
        const showBuddhistYear = function (instance) {
            if (instance.currentYearElement) {
                instance.currentYearElement.value = instance.currentYear + yearOffset;
            }
            const date = instance.selectedDates[0] || (instance.input.value ? new Date(instance.input.value + 'T00:00:00') : null);
            if (instance.altInput && date && !isNaN(date.getTime())) {
                const day = date.getDate();
                const month = instance.l10n.months.shorthand[date.getMonth()];
                const year = date.getFullYear() + yearOffset;
                instance.altInput.value = `${day} ${month} ${year}`;
            }
        };
        const refresh = function (selectedDates, dateStr, instance) {
            setTimeout(() => showBuddhistYear(instance), 10);
        };

        const commonConfig = {
            locale: 'th',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'j M Y',
            allowInput: false,
            disableMobile: true,
            onOpen: function (selectedDates, dateStr, instance) {
                const changedInput = document.getElementById('budget_year_changed');
                if (changedInput) changedInput.value = '0';
                refresh(selectedDates, dateStr, instance);
            },
            onChange: refresh,
            onMonthChange: refresh,
            onYearChange: refresh,
            onReady: function (selectedDates, dateStr, instance) {
                showBuddhistYear(instance);
                const container = instance.calendarContainer;
                if (container && !container.querySelector('.flatpickr-today-button')) {
                    const btn = document.createElement('div');
                    btn.className = 'flatpickr-today-button';
                    btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                    btn.addEventListener('mousedown', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const todayStr = instance.formatDate(new Date(), 'Y-m-d');
                        instance.setDate(todayStr, true);
                        instance.close();
                    });
                    container.appendChild(btn);
                }
            }
        };

        const startEl = document.getElementById('start_date');
        const endEl = document.getElementById('end_date');
        const startPicker = startEl ? flatpickr(startEl, commonConfig) : null;
        const endPicker = endEl ? flatpickr(endEl, commonConfig) : null;

        const budgetSelect = document.getElementById('budget_year');
        const changedInput = document.getElementById('budget_year_changed');
        if (budgetSelect) {
            budgetSelect.addEventListener('change', function () {
                const selectedYear = parseInt(this.value, 10);
                if (!isNaN(selectedYear)) {
                    const startDateStr = (selectedYear - 544) + '-10-01';
                    const endDateStr = (selectedYear - 543) + '-09-30';
                    if (changedInput) changedInput.value = '1';
                    setTimeout(() => {
                        if (startPicker) startPicker.setDate(startDateStr, true);
                        if (endPicker) endPicker.setDate(endDateStr, true);
                    }, 30);
                }
            });
        }
    })();
</script>
@endpush
@endonce
