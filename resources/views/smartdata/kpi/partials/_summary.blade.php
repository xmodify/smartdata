<div class="kpi-stats">
    @foreach(['ok' => ['ผ่าน', 'text-success'], 'no' => ['ไม่ผ่าน', 'text-danger'], 'wait' => ['ยังไม่ส่ง', 'text-warning'], 'na' => ['ดูแนวโน้ม', 'text-info'], 'future' => ['ยังไม่ถึงรอบ', 'text-secondary']] as $key => [$label, $color])
        <button type="button" class="kpi-card kpi-stat" data-filter="{{ $key }}">
            <small class="text-muted">{{ $label }}</small>
            <b class="{{ $color }}">{{ $items->where('kpi_status', $key)->count() }}</b>
        </button>
    @endforeach
</div>

@once
    @push('scripts')
        <script>
            // ตัวกรองร่วมกัน: กล่องสถานะ + ปุ่มขอบเขต (ยุทธศาสตร์/เข็มมุ่ง) + ช่องค้นหาชื่อตัวชี้วัด
            window.kpiFilterState = window.kpiFilterState || { status: null, scope: 'all', q: '' };
            window.kpiApplyFilters = function () {
                const { status, scope, q } = window.kpiFilterState;
                const needle = (q || '').trim().toLowerCase();
                let visibleTotal = 0;

                document.querySelectorAll('.kpi-row[data-status]').forEach(row => {
                    const matchStatus = !status || row.dataset.status === status;
                    const matchScope = scope === 'all'
                        || (scope === 'strategic' && row.dataset.strategic === '1')
                        || (scope === 'focus' && row.dataset.focus === '1');
                    const matchQuery = !needle || row.textContent.toLowerCase().includes(needle);
                    const show = matchStatus && matchScope && matchQuery;
                    row.classList.toggle('hidden', !show);
                    row.classList.remove('d-none');
                    if (show) visibleTotal++;
                });

                const filtering = !!(status || scope !== 'all' || needle);
                document.querySelectorAll('details.kpi-group').forEach(group => {
                    const visible = group.querySelector('.kpi-row[data-status]:not(.hidden)');
                    group.hidden = !visible;
                    group.classList.remove('d-none');
                    if (filtering && visible) group.open = true;
                });
                document.querySelectorAll('.kpi-watch-card').forEach(card => {
                    const hasRows = card.querySelector('.kpi-row[data-status]');
                    const visible = card.querySelector('.kpi-row[data-status]:not(.hidden)');
                    card.hidden = filtering && (!hasRows || !visible);
                });
                const emptyBox = document.getElementById('kpiSearchEmpty');
                if (emptyBox) emptyBox.classList.toggle('d-none', visibleTotal > 0 || !filtering);
            };

            document.querySelectorAll('.kpi-stat').forEach(btn => btn.addEventListener('click', () => {
                const on = !btn.classList.contains('on');
                window.kpiFilterState.status = on ? btn.dataset.filter : null;
                document.querySelectorAll('.kpi-stat').forEach(b => b.classList.toggle('on', on && b === btn));
                window.kpiApplyFilters();
            }));
        </script>
    @endpush
@endonce
