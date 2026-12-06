{{--
    ตัวเลือกคลังของดองกี้ระบบคลัง — ต้องเลือกคลังก่อนถาม (1 คำถาม = 1 คลัง) เพื่อให้ค้นเฉพาะคลังนั้นได้แม่นยำ
    ใช้ร่วมกันทั้งหน้าแชตและวิดเจ็ตลอย: <x> @include('ai.partials._warehouse_picker') ในบริเวณเหนือช่องพิมพ์
    JS: window.DonkeyWarehouse.get() คืนรหัสคลังที่เลือก (หรือ null) · .require() คืน false และเตือนถ้ายังไม่เลือก
--}}
@php($sdWarehouses = \App\Services\Ai\Modules\WarehouseAgent::warehouses())
<div class="sd-wh-picker" role="group" aria-label="เลือกคลัง">
    <div class="sd-wh-label">เลือกคลังที่ต้องการถาม</div>
    <div class="sd-wh-chips">
        @foreach($sdWarehouses as $code => $w)
            <button type="button" class="sd-wh-chip" data-wh="{{ $code }}" onclick="window.DonkeyWarehouse.set('{{ $code }}')">
                <span>{{ $w['icon'] }}</span> {{ $w['short'] }}
            </button>
        @endforeach
    </div>
</div>

@once
<style>
    .sd-wh-picker { margin-bottom: .5rem; }
    .sd-wh-label { font-size: .75rem; color: #64748b; font-weight: 600; margin-bottom: .25rem; }
    .sd-wh-chips { display: flex; gap: .4rem; overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch; padding-bottom: 2px; }
    .sd-wh-chips::-webkit-scrollbar { display: none; }
    .sd-wh-chip { flex: 0 0 auto; border: 1px solid #fed7aa; background: #fff; color: #9a3412; border-radius: 999px; padding: .3rem .8rem; font-size: .8rem; font-weight: 600; white-space: nowrap; }
    .sd-wh-chip.active { background: #ea580c; border-color: #ea580c; color: #fff; }
    .sd-wh-picker.sd-wh-warn .sd-wh-chips { animation: sdWhShake .4s; }
    .sd-wh-picker.sd-wh-warn .sd-wh-label { color: #dc2626; }
    @keyframes sdWhShake { 0%,100% { transform: translateX(0); } 25% { transform: translateX(-4px); } 75% { transform: translateX(4px); } }
</style>
<script>
window.DonkeyWarehouse = window.DonkeyWarehouse || (function () {
    const KEY = 'donkey_warehouse';
    const valid = @json(array_keys($sdWarehouses));
    const labels = @json(array_map(fn ($w) => $w['label'], $sdWarehouses));
    const prompts = @json(array_combine(array_keys($sdWarehouses), array_map(fn ($c) => \App\Services\Ai\Modules\WarehouseAgent::quickPromptsFor($c), array_keys($sdWarehouses))));
    function get() { const v = localStorage.getItem(KEY); return valid.includes(v) ? v : null; }
    function paint() {
        const cur = get();
        document.querySelectorAll('.sd-wh-chip').forEach(b => b.classList.toggle('active', b.dataset.wh === cur));
        document.querySelectorAll('.sd-wh-picker').forEach(p => p.classList.remove('sd-wh-warn'));
        document.querySelectorAll('#messageInput, #widgetMessageInput').forEach(i => {
            if (!i.dataset.basePh) i.dataset.basePh = i.placeholder;
            i.placeholder = cur ? ('ถามเรื่อง' + labels[cur] + '...') : 'เลือกคลังด้านบนก่อนถาม...';
        });
    }
    function notify() { document.dispatchEvent(new CustomEvent('donkey-warehouse-change', { detail: { code: get() } })); }
    function set(code) { if (valid.includes(code)) { localStorage.setItem(KEY, code); } paint(); notify(); }
    function require() {
        if (get()) return true;
        document.querySelectorAll('.sd-wh-picker').forEach(p => { p.classList.remove('sd-wh-warn'); void p.offsetWidth; p.classList.add('sd-wh-warn'); });
        return false;
    }
    document.addEventListener('DOMContentLoaded', function () { paint(); notify(); });
    return { get, set, require, label: c => labels[c] || '', prompts: c => prompts[c] || [] };
})();
</script>
@endonce
