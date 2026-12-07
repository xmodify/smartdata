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
            document.querySelectorAll('.kpi-stat').forEach(btn => btn.addEventListener('click', () => {
                const on = !btn.classList.contains('on');
                const status = on ? btn.dataset.filter : null;
                document.querySelectorAll('.kpi-stat').forEach(b => b.classList.toggle('on', on && b === btn));
                document.querySelectorAll('.kpi-row[data-status]').forEach(row => row.classList.toggle('hidden', !!status && row.dataset.status !== status));
                document.querySelectorAll('details.kpi-group').forEach(group => {
                    const visible = group.querySelector('.kpi-row[data-status]:not(.hidden)');
                    group.hidden = !visible;
                    if (status) group.open = true;
                });
                document.querySelectorAll('.kpi-watch-card').forEach(card => {
                    const hasRows = card.querySelector('.kpi-row[data-status]');
                    const visible = card.querySelector('.kpi-row[data-status]:not(.hidden)');
                    card.hidden = !!status && (!hasRows || !visible);
                });
            }));
        </script>
    @endpush
@endonce
