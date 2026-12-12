<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
<script>
const WELFARE_YEAR_OFFSET = 543;

function syncWelfareThaiDate(instance) {
    if (!instance) return;
    if (instance.currentYearElement) {
        instance.currentYearElement.value = instance.currentYear + WELFARE_YEAR_OFFSET;
    }
    if (instance.altInput) {
        const date = instance.selectedDates[0] || (instance.input.value ? new Date(instance.input.value) : null);
        if (date && !isNaN(date.getTime())) {
            const day = date.getDate();
            const month = instance.l10n.months.shorthand[date.getMonth()];
            const year = date.getFullYear() + WELFARE_YEAR_OFFSET;
            instance.altInput.value = `${day} ${month} ${year}`;
        }
    }
}

function makeWelfareThaiPicker(selector, extraOptions = {}) {
    if (typeof flatpickr === 'undefined') return null;
    const el = typeof selector === 'string' ? document.querySelector(selector) : selector;
    if (!el) return null;

    return flatpickr(el, Object.assign({
        locale: "th",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "j M Y",
        allowInput: false,
        disableMobile: true,
        onReady: function(selectedDates, dateStr, instance) {
            syncWelfareThaiDate(instance);
            if (instance.currentYearElement) {
                instance.currentYearElement.addEventListener('change', function() {
                    const typed = parseInt(this.value, 10);
                    if (!isNaN(typed) && typed > 2400) {
                        instance.changeYear(typed - WELFARE_YEAR_OFFSET);
                        syncWelfareThaiDate(instance);
                    }
                });
            }
            const container = instance.calendarContainer;
            if (container && !container.querySelector('.flatpickr-today-button')) {
                const btn = document.createElement("div");
                btn.className = "flatpickr-today-button";
                btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                btn.style.cssText = "text-align:center;padding:8px;cursor:pointer;border-top:1px solid #e6e6e6;font-weight:bold;color:#0f766e;";
                btn.addEventListener("mousedown", function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    instance.setDate(new Date(), true);
                    syncWelfareThaiDate(instance);
                    instance.close();
                });
                container.appendChild(btn);
            }
        },
        onOpen: function(s, d, instance) { setTimeout(() => syncWelfareThaiDate(instance), 0); },
        onMonthChange: function(s, d, instance) { setTimeout(() => syncWelfareThaiDate(instance), 0); },
        onYearChange: function(s, d, instance) { setTimeout(() => syncWelfareThaiDate(instance), 0); },
        onChange: function(s, d, instance) { setTimeout(() => syncWelfareThaiDate(instance), 10); }
    }, extraOptions));
}

function calcWelfareInterestJS(principal, hasInterest, interestType, rate, installments, fixedAmount = 0) {
    principal = Math.max(0, parseFloat(principal) || 0);
    installments = Math.max(1, parseInt(installments, 10) || 1);
    rate = Math.max(0, parseFloat(rate) || 0);

    // ดอกเบี้ยจำนวนตายตัว ชำระงวดสุดท้าย (แผนเงินยืม รพ.)
    if (hasInterest && interestType === 'fixed_amount_even') {
        const fixedInt = Math.round(Math.max(0, parseFloat(fixedAmount) || 0) * 100) / 100;
        const total = Math.round((principal + fixedInt) * 100) / 100;
        const per = Math.round((total / installments) * 100) / 100;
        return { principal, interest: fixedInt, total, perInst: per, installments };
    }
    if (hasInterest && interestType === 'fixed_amount_last') {
        const fixedInt = Math.round(Math.max(0, parseFloat(fixedAmount) || 0) * 100) / 100;
        const per = Math.floor((principal / installments) * 100) / 100;
        const last = Math.round((principal - per * (installments - 1) + fixedInt) * 100) / 100;
        return { principal, interest: fixedInt, total: Math.round((principal + fixedInt) * 100) / 100, perInst: per, lastInst: last, installments };
    }

    let interest = 0;
    if (hasInterest && rate > 0 && interestType !== 'none') {
        if (interestType === 'flat_per_month') {
            interest = principal * (rate / 100) * installments;
        } else if (interestType === 'flat_per_year') {
            interest = principal * (rate / 100) * (installments / 12);
        } else if (interestType === 'flat_fixed') {
            interest = principal * (rate / 100);
        }
    }
    interest = Math.round(interest * 100) / 100;
    const total = Math.round((principal + interest) * 100) / 100;
    const perInst = Math.round((total / installments) * 100) / 100;
    return { principal, interest, total, perInst, installments };
}
</script>
