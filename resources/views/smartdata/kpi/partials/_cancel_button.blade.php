{{-- ยกเลิกผลที่กรอกผิด (เฉพาะผู้ดูแล KPI) สคริปต์อยู่ที่ _entry_host --}}
<button type="button" class="btn btn-sm btn-outline-danger kpi-cancel-result" title="ยกเลิกผลรอบนี้"
        data-url="{{ route('kpi.results.destroy', [$item, $result]) }}" data-token="{{ csrf_token() }}"
        data-period="{{ \App\Services\Kpi\KpiService::periodLabel($result->period, $item->template->frequency) }}">
    <i class="fas fa-rotate-left {{ empty($text) ? '' : 'me-1' }}"></i>{{ $text ?? '' }}
</button>
