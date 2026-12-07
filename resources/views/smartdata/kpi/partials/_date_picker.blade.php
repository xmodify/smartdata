{{-- ปฏิทินไทย พ.ศ. ตาม docs/standards/date_picker_standard.md — ใช้กับช่อง .kpi-date (ค่าที่ส่งยังเป็น Y-m-d) --}}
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

                const showBuddhistYear = instance => {
                    if (instance.currentYearElement) instance.currentYearElement.value = instance.currentYear + 543;
                    const date = instance.selectedDates[0];
                    if (instance.altInput && date) {
                        instance.altInput.value = `${date.getDate()} ${instance.l10n.months.shorthand[date.getMonth()]} ${date.getFullYear() + 543}`;
                    }
                };
                const refresh = (selected, value, instance) => setTimeout(() => showBuddhistYear(instance), 10);

                window.kpiDatePickers = root => root.querySelectorAll('input.kpi-date').forEach(el => el._flatpickr || flatpickr(el, {
                    locale: 'th',
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'j M Y',
                    allowInput: false,
                    disableMobile: true,
                    onOpen: refresh,
                    onChange: refresh,
                    onMonthChange: refresh,
                    onYearChange: refresh,
                    onReady: (selected, value, instance) => {
                        showBuddhistYear(instance);
                        const button = document.createElement('div');
                        button.className = 'flatpickr-today-button';
                        button.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                        button.addEventListener('mousedown', e => {
                            e.preventDefault();
                            instance.setDate(new Date(), true);
                            instance.close();
                        });
                        instance.calendarContainer.appendChild(button);
                    }
                }));
                window.kpiDatePickers(document);
            })();
        </script>
    @endpush
@endonce
