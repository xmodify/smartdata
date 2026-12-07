{{-- ตารางผลรายเดือนทั้งปีงบ (ต.ค.–ก.ย.) รอบที่ยาวกว่า 1 เดือนแสดงที่เดือนสุดท้ายของรอบ --}}
@php
    use App\Services\Kpi\KpiService as K;
    $months = K::periods($year, 1);
    $monthNames = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $categoryNames = $categories->pluck('name', 'code');
    $categoryOrder = $categories->pluck('code')->flip();
    $rows = $items->sortBy(fn ($i) => [$categoryOrder[$i->category_code] ?? 9999, $i->sort_order, $i->id])->values();
    $teamNames = ($showOwner ?? false) ? \App\Models\KpiTeam::pluck('name', 'code') : collect();
    $marks = ['ok' => ' ✓', 'no' => ' ✕', 'na' => ''];
@endphp
<div class="kpi-card">
    <div class="small text-muted mb-2">
        <span class="kpi-badge kpi-ok">✓ ผ่าน</span>
        <span class="kpi-badge kpi-no">✕ ไม่ผ่าน</span>
        <span class="kpi-badge kpi-wait">ค้าง</span>
        <span class="ms-1">ตัวชี้วัดราย 3 เดือน / 6 เดือน / รายปี แสดงที่เดือนสุดท้ายของรอบ</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle mb-0 kpi-matrix" style="width: 100%"
               data-export-title="{{ $exportTitle }} ปีงบประมาณ {{ $year }}">
            <thead>
                <tr>
                    <th class="kpi-matrix-name">ตัวชี้วัด</th>
                    <th class="kpi-matrix-category">หมวด</th>
                    @if($showOwner ?? false)<th>เจ้าของ</th>@endif
                    <th>เป้า</th>
                    @foreach($months as $month)
                        <th class="text-center kpi-matrix-month">{{ $monthNames[$month->month] }}<div class="fw-normal">{{ ($month->year + 543) % 100 }}</div></th>
                    @endforeach
                    <th class="text-center">สะสม</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $item)
                    @php
                        $t = $item->template;
                        $results = $item->results->keyBy(fn ($r) => $r->period->format('Y-m-d'));
                        // เดือนสุดท้ายของรอบ => วันแรกของรอบ
                        $byEnd = collect(K::periods($year, $t->frequency))
                            ->mapWithKeys(fn ($p) => [K::periodEnd($p, $t->frequency)->format('Y-m') => $p->format('Y-m-d')]);
                        $due = array_map(fn ($p) => $p->format('Y-m-d'), K::duePeriods($year, $t->frequency));
                    @endphp
                    <tr>
                        <td class="kpi-matrix-name">
                            @foreach($item->kpi_strategy_badges ?? [] as $sb)
                                <span class="kpi-sp-chip me-1" style="background:{{ $sb['strategy_color'] }}">{{ $sb['sp_code'] ?: $sb['strategy_code'] }}</span>
                            @endforeach
                            <a href="{{ route('kpi.show', $item) }}" class="text-decoration-none text-dark kpi-open-result">{{ $t->name }}</a>
                        </td>
                        <td>{{ $categoryNames[$item->category_code] ?? '-' }}</td>
                        @if($showOwner ?? false)<td class="text-nowrap">{{ $item->owner_type === 'team' ? ($teamNames[$item->owner_code] ?? $item->owner_code) : $item->owner_name }}</td>@endif
                        <td class="text-nowrap">{{ K::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels) }}</td>
                        @foreach($months as $month)
                            @php
                                $key = $byEnd->get($month->format('Y-m'));
                                $r = $key ? $results->get($key) : null;
                            @endphp
                            @if($r)
                                @php $s = K::judge($r->target_op, $r->target_value, $r->value); @endphp
                                <td class="text-center text-nowrap kpi-cell-{{ $s }}">{{ K::formatValue($r->value, $t->multiplier, $r->no_case, $t->unit_label, $t->scale_labels) }}{{ $marks[$s] }}</td>
                            @elseif($key && in_array($key, $due, true))
                                <td class="text-center kpi-cell-wait">ค้าง</td>
                            @else
                                <td></td>
                            @endif
                        @endforeach
                        <td class="text-center text-nowrap fw-bold">{{ K::formatValue(K::cumulative($item->results, $t->multiplier, $t->aggregation ?? 'auto'), $t->multiplier, false, $t->unit_label, $t->scale_labels) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            const table = $('.kpi-matrix');
            table.DataTable({
                dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-success',
                    title: table.data('export-title'),
                    exportOptions: { format: { header: (data) => $('<div>').html(data.replace('<div', ' <div')).text().trim() } },
                    // ระบายสีช่องตามผล (สไตล์ในตัวของ DataTables: 15=พื้นเขียว 10=พื้นแดง)
                    customize: function (xlsx) {
                        const sheet = xlsx.xl.worksheets['sheet1.xml'];
                        $('row c', sheet).each(function () {
                            const text = $(this).text();
                            if (text.endsWith('✓')) $(this).attr('s', '15');
                            else if (text.endsWith('✕')) $(this).attr('s', '10');
                        });
                    }
                }],
                language: {
                    search: "ค้นหา:",
                    lengthMenu: "แสดง _MENU_ รายการ",
                    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                    infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                    zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
                    emptyTable: "ไม่มีข้อมูล",
                    paginate: {
                        previous: "ก่อนหน้า",
                        next: "ถัดไป"
                    }
                },
                order: [],
                // หมวดซ่อนบนจอ แต่ค้นหาได้และออกใน Excel
                columnDefs: [
                    { visible: false, targets: 'kpi-matrix-category' },
                    { orderable: false, targets: 'kpi-matrix-month' }
                ],
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100]
            });
        });
    </script>
@endpush
