{{-- แผนผัง Mind Map โต้ตอบได้ (ใช้ข้อมูลสดจากฐานข้อมูล รองรับโหมดศึกษาแผน ↔ โหมดแสดงผล KPI สด + เต็มจอ) --}}
@php
    $mm = $dash['mindmap'];
    $initialLive = !empty($liveMode);
@endphp

<div class="kpi-mm-shell" id="kpiMindmapShell">
    <div class="kpi-mm-bar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="โหมดแสดงผลแผนผัง">
                <button type="button" class="btn {{ !$initialLive ? 'btn-primary' : 'btn-outline-secondary bg-white text-dark' }}" data-mm-mode="study">
                    <i class="fas fa-book-open me-1"></i>โหมดศึกษาแผน
                </button>
                <button type="button" class="btn {{ $initialLive ? 'btn-primary' : 'btn-outline-secondary bg-white text-dark' }}" data-mm-mode="live">
                    <i class="fas fa-signal me-1"></i>โหมดแสดงผล KPI สด
                </button>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="ระดับความลึก">
                <button type="button" class="btn btn-outline-secondary bg-white text-dark" data-mm-depth="2">พันธกิจ–ยุทธศาสตร์</button>
                <button type="button" class="btn btn-outline-secondary bg-white text-dark" data-mm-depth="4">ถึงกลยุทธ์</button>
                <button type="button" class="btn btn-dark" data-mm-depth="5">ถึง KPI</button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white text-dark" id="mmFit"><i class="fas fa-compress-arrows-alt me-1"></i>พอดีจอ</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white text-dark" id="mmZin" title="ซูมเข้า">＋</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white text-dark" id="mmZout" title="ซูมออก">－</button>
            <button type="button" class="btn btn-sm btn-outline-primary bg-white" id="mmFullscreen"><i class="fas fa-expand me-1"></i>เต็มจอ</button>
        </div>
    </div>

    <div class="kpi-mm-legend">
        <span><i class="kpi-mm-dot" style="background:#e8892b"></i>★ เข็มมุ่ง {{ $mm['budget_year'] }}</span>
        @foreach($dash['strategies'] as $st)
            <span><i class="kpi-mm-dot" style="background:{{ $st['color'] }}"></i>{{ $st['code'] }} ({{ \App\Services\Kpi\KpiService::number($st['weight']) }}%)</span>
        @endforeach
        <span class="kpi-mm-live-only" style="{{ $initialLive ? '' : 'display:none;' }}">
            · <i class="kpi-mm-dot" style="background:#16a34a"></i>ผ่าน
            <i class="kpi-mm-dot ms-1" style="background:#dc2626"></i>ไม่ผ่าน
            <i class="kpi-mm-dot ms-1" style="background:#ca8a04"></i>ค้างส่ง
            <i class="kpi-mm-dot ms-1" style="background:#94a3b8"></i>รอผล · คลิกกล่อง KPI เพื่อดูกราฟและบทวิเคราะห์
        </span>
    </div>

    <div class="kpi-mm-viewport" id="kpiMmViewport">
        <div class="kpi-mm-world" id="kpiMmWorld">
            <svg class="kpi-mm-links" id="kpiMmLinks"></svg>
        </div>
    </div>

    @if(!empty($mm['roadmap']) || !empty($mm['investment_gates']))
        <div class="kpi-mm-footer">
            @if(!empty($mm['roadmap']))
                <div class="kpi-mm-road">
                    @foreach($mm['roadmap'] as $rm)
                        <div class="kpi-mm-yr {{ $rm['is_current'] ? 'is-now' : '' }}">
                            <b>{{ $rm['year'] }} {{ $rm['title'] }} @if($rm['is_current'])<span style="color:#b5651a">★ ปีที่ดู</span>@endif</b>
                            <span>{{ $rm['detail'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
            @if(!empty($mm['investment_gates']))
                <div class="small text-muted mt-2">
                    <b class="text-dark">เกณฑ์ผ่านประตูลงทุน:</b> {{ implode(' • ', $mm['investment_gates']) }}
                </div>
            @endif
        </div>
    @endif
</div>

@push('scripts')
<script>
(() => {
    const PAYLOAD = @json($mm);
    const shell = document.getElementById('kpiMindmapShell');
    const vp = document.getElementById('kpiMmViewport');
    const world = document.getElementById('kpiMmWorld');
    const svg = document.getElementById('kpiMmLinks');
    if (!vp || !world || !svg) return;

    let liveMode = @json($initialLive);
    const COLW = [285, 200, 225, 225, 235, 275];
    const HGAP = 44;
    const CW = 305;
    let nodeId = 0;

    const DATA = structuredClone(PAYLOAD.data);

    function prep(n, depth, color, side, parent) {
        n.id = nodeId++;
        n.depth = depth;
        n.parent = parent;
        if (depth === 1) {
            color = n.color || '#0e7490';
            side = n.side || 'r';
        }
        if (depth === 2 && n.color) color = n.color;
        n.col = color;
        n.side = side;
        n.open = true;
        (n.kids || []).forEach(k => prep(k, depth + 1, color, side, n));
    }
    prep(DATA, 0, '#174a3c', 'r', null);

    function countKpi(n) {
        return n.kpi ? 1 : (n.kids || []).reduce((a, k) => a + countKpi(k), 0);
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function statusMeta(st) {
        return {
            ok: { color: '#16a34a', bg: '#dcfce7', text: '#15803d', label: '✓ ผ่าน' },
            no: { color: '#dc2626', bg: '#fee2e2', text: '#b91c1c', label: '✕ ไม่ผ่าน' },
            wait: { color: '#ca8a04', bg: '#fef9c3', text: '#854d0e', label: '… ค้างส่ง' },
            future: { color: '#64748b', bg: '#f1f5f9', text: '#475569', label: '○ ยังไม่ถึงรอบ' },
        }[st] || { color: '#94a3b8', bg: '#f1f5f9', text: '#475569', label: '– รอผล' };
    }

    function nodeHtml(n) {
        const c = n.col || '#174a3c';
        let h = '';
        if (n.depth === 0) {
            const scoreLine = liveMode
                ? (PAYLOAD.overall_score !== null
                    ? `<span class="mm-okr ${PAYLOAD.overall_status === 'ok' ? 'ok' : 'no'}">🎯 ${esc(PAYLOAD.sp_code)}: <b>${PAYLOAD.overall_score}%</b> (เป้า ≥ ${PAYLOAD.target_score}%)</span>`
                    : `<span class="mm-okr">🎯 ${esc(PAYLOAD.sp_code)}: ยังไม่มีผลประเมิน (เป้า ≥ ${PAYLOAD.target_score}%)</span>`)
                : `<span class="mm-okr">🎯 ตัวชี้วัดความสำเร็จของแผน (${esc(PAYLOAD.sp_code)})<br>คะแนนถ่วงน้ำหนัก ≥ ${PAYLOAD.target_score}%</span>`;
            h = `${esc(n.t)}<span class="mm-sub">${esc(n.sub)}${scoreLine}</span>`;
        } else if (n.depth === 1) {
            h = `<span class="mm-mtag" style="background:${c}">${esc(n.m)}</span>${esc(n.t)}<span class="mm-sub">${esc(n.sub)}</span>`;
        } else if (n.depth === 2) {
            const liveBadge = liveMode
                ? `<span class="mm-live-pill">${n.score !== null ? 'คะแนน ' + n.score + '%' : 'รอผล'} · ผ่าน ${n.pass}/${n.total}${n.fail ? ' · ไม่ผ่าน ' + n.fail : ''}</span>`
                : '';
            h = `<span class="mm-w" style="color:${c}">${esc(n.w)}</span>${esc(n.t)}<span class="mm-sub">${esc(n.sub)}</span>${liveBadge}`;
        } else if (n.depth === 3) {
            h = `${n.t}<span class="mm-sub">${esc(n.sub)}</span>`;
        } else if (n.depth === 4) {
            const sc = (liveMode && n.score !== null) ? `<span class="mm-tactic-score">${n.score}%</span>` : '';
            h = `<span class="mm-tag" style="background:${c}1f;color:${c}">${esc(n.tag)}</span>${sc}${esc(n.t)}<span class="mm-sub">${esc(n.sub)}</span>`;
        } else if (n.depth === 5) {
            const sp = n.sp_code ? `<b class="mm-spc">${esc(n.sp_code)}</b> ` : '';
            const src = n.code ? `<span class="mm-src" style="background:${c}1c;color:${c}">${esc(n.code)}</span>` : '';
            const fx = n.fx ? `<span class="mm-src fx">★ เข็มมุ่ง</span>` : '';
            let liveBar = '';
            if (liveMode) {
                const sm = statusMeta(n.status);
                liveBar = `<span class="mm-kpi-live" style="background:${sm.bg};color:${sm.text}"><b>${sm.label}</b> · ผล ${esc(n.actual)} <span style="opacity:.75">(เป้า ${esc(n.target)})</span></span>`;
            }
            h = `<span class="mm-tag" style="background:${c};color:#fff">KPI</span>${sp}${esc(n.t)}${src}${fx}${liveBar}`;
        }
        if (n.kids && n.kids.length && n.depth > 0) {
            h += `<span class="mm-cnt" style="background:${c};display:none"></span>`;
        }
        return h;
    }

    function makeEl(n) {
        const el = document.createElement('div');
        el.className = 'mm-node lv' + n.depth + (n.kpi && n.doc ? ' doc' : '') + (n.fx ? ' fxn' : '') + ' side-' + (n.side || 'r');
        el.style.width = COLW[n.depth] + 'px';
        const c = n.col || '#174a3c';
        if (n.depth === 1) { el.style.borderColor = c; el.style.background = c + '14'; }
        else if (n.depth === 2) { el.style.background = c; }
        else if (n.depth === 3) { el.style.background = c + '14'; el.style.borderColor = c; }
        else if (n.depth === 4 || n.depth === 5) { el.style.borderColor = c; }

        el.innerHTML = nodeHtml(n);
        if (n.kids && n.kids.length && n.depth > 0) {
            el.classList.add('has-kids');
            el.addEventListener('click', () => {
                if (moved) return;
                n.open = !n.open;
                render();
            });
        } else if (n.kpi && n.url) {
            el.classList.add('is-clickable');
            el.addEventListener('click', () => {
                if (moved) return;
                if (window.kpiOpenResultModal) {
                    window.kpiOpenResultModal(n.url);
                } else {
                    window.location.href = n.url;
                }
            });
        }
        world.appendChild(el);
        n.el = el;
        (n.kids || []).forEach(makeEl);
    }
    makeEl(DATA);

    // Center cards: Focus (top), VALUE + Core Competency (bottom)
    const centerEls = [];
    const focusEl = document.createElement('div');
    focusEl.className = 'mm-node mm-focus';
    focusEl.style.width = CW + 'px';
    const focusItems = (PAYLOAD.annual_focuses || []).map(t => `<li>${esc(t)}</li>`).join('');
    focusEl.innerHTML = (PAYLOAD.long_focus ? `<span class="hd">◆ เข็มมุ่ง ${PAYLOAD.end_year}</span>${esc(PAYLOAD.long_focus)}` : '')
        + (focusItems ? `<span class="f70"><span class="hd">◆ เข็มมุ่ง ปี ${PAYLOAD.budget_year}</span><ol>${focusItems}</ol></span>` : '');
    if (focusEl.innerHTML.trim()) {
        world.appendChild(focusEl);
        centerEls.push({ el: focusEl, pos: 'top', color: '#e8892b' });
    }

    if ((PAYLOAD.values || []).length) {
        const valEl = document.createElement('div');
        valEl.className = 'mm-node mm-values';
        valEl.style.width = CW + 'px';
        valEl.innerHTML = `<span class="hd">ค่านิยมองค์กร <em>VALUE</em></span>`
            + (PAYLOAD.motto ? `<span class="motto">“${esc(PAYLOAD.motto)}”</span>` : '')
            + PAYLOAD.values.map(v => `<div class="val"><i style="background:${esc(v.color || '#23845e')}">${esc(v.letter)}</i><div><b style="color:${esc(v.color || '#23845e')}">${esc(v.title)}</b><span>${esc(v.desc)}</span></div></div>`).join('');
        world.appendChild(valEl);
        centerEls.push({ el: valEl, pos: 'bottom', color: '#174a3c' });
    }

    const cc = PAYLOAD.core_competencies || {};
    if (cc.slogan || (cc.items && cc.items.length)) {
        const coreEl = document.createElement('div');
        coreEl.className = 'mm-node mm-core';
        coreEl.style.width = CW + 'px';
        coreEl.innerHTML = `<span class="hd">◆ สมรรถนะหลักองค์กร <em>Core Competency</em></span>`
            + (cc.slogan ? `<span class="cslogan">“${esc(cc.slogan)}”</span>` : '')
            + (cc.items || []).map((c, idx) => `<div class="cc"><i>${c.no || (idx + 1)}</i><div><b>${esc(c.title)}</b><span>${esc(c.desc)}</span></div></div>`).join('');
        world.appendChild(coreEl);
        centerEls.push({ el: coreEl, pos: 'bottom', color: '#0f766e' });
    }

    function all(n, f) { f(n); (n.kids || []).forEach(k => all(k, f)); }
    function visible(n) { let p = n.parent; while (p) { if (!p.open) return false; p = p.parent; } return true; }
    function colX(depth, side) {
        if (depth === 0) return -COLW[0] / 2;
        let x = COLW[0] / 2 + HGAP;
        for (let d = 1; d < depth; d++) x += COLW[d] + HGAP;
        return side === 'r' ? x : -x - COLW[depth];
    }
    function gapFor(d) { return d === 1 ? 28 : d === 2 ? 18 : d === 3 ? 16 : 9; }
    function measure(n) {
        n.h = n.el.offsetHeight;
        const ks = (n.open && n.kids) ? n.kids : [];
        if (!ks.length) { n.sub = n.h; return n.sub; }
        let s = 0;
        ks.forEach((k, i) => { s += measure(k) + (i ? gapFor(k.depth) : 0); });
        n.kidsH = s;
        n.sub = Math.max(n.h, s);
        return n.sub;
    }
    function place(n, top) {
        n.y = top + n.sub / 2 - n.h / 2;
        n.x = colX(n.depth, n.side);
        const ks = (n.open && n.kids) ? n.kids : [];
        let t = top + (n.sub - (n.kidsH || 0)) / 2;
        ks.forEach(k => { place(k, t); t += k.sub + gapFor(k.depth); });
    }

    let bounds = { w: 1, h: 1 }, S = 1, TX = 0, TY = 0, moved = false;

    function refreshTexts() {
        all(DATA, n => {
            n.el.innerHTML = nodeHtml(n);
            if (n.depth === 5) {
                const sm = statusMeta(n.status);
                n.el.style.borderLeftWidth = liveMode ? '4px' : '';
                n.el.style.borderLeftColor = liveMode ? sm.color : (n.col || '#174a3c');
            }
        });
    }

    function render() {
        all(DATA, n => {
            const v = visible(n);
            n.el.style.display = v ? '' : 'none';
            const cnt = n.el.querySelector('.mm-cnt');
            if (cnt) {
                if (!n.open) {
                    cnt.style.display = 'flex';
                    cnt.textContent = n.depth >= 4 ? (n.kids || []).length : countKpi(n);
                } else {
                    cnt.style.display = 'none';
                }
            }
        });
        DATA.h = DATA.el.offsetHeight;
        const sides = { r: (DATA.kids || []).filter(k => k.side === 'r'), l: (DATA.kids || []).filter(k => k.side === 'l') };
        for (const sd of ['r', 'l']) {
            const ks = DATA.open ? sides[sd] : [];
            let total = 0;
            ks.forEach((k, i) => total += measure(k) + (i ? gapFor(1) : 0));
            let t = -total / 2;
            ks.forEach(k => { place(k, t); t += k.sub + gapFor(1); });
        }
        DATA.x = -COLW[0] / 2;
        DATA.y = -DATA.h / 2;

        const CG = 30;
        const cpos = [];
        let topCursor = DATA.y;
        centerEls.filter(c => c.pos === 'top').forEach(c => {
            const h = c.el.offsetHeight;
            topCursor -= CG + h;
            cpos.push({ el: c.el, x: -CW / 2, y: topCursor, h, color: c.color, isTop: true });
        });
        let botCursor = DATA.y + DATA.h;
        centerEls.filter(c => c.pos === 'bottom').forEach(c => {
            const h = c.el.offsetHeight;
            const y = botCursor + CG;
            cpos.push({ el: c.el, x: -CW / 2, y, h, prevY: botCursor, color: c.color, isTop: false });
            botCursor = y + h;
        });

        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        cpos.forEach(c => { minX = Math.min(minX, c.x); maxX = Math.max(maxX, c.x + CW); minY = Math.min(minY, c.y); maxY = Math.max(maxY, c.y + c.h); });
        all(DATA, n => { if (!visible(n)) return; minX = Math.min(minX, n.x); minY = Math.min(minY, n.y); maxX = Math.max(maxX, n.x + COLW[n.depth]); maxY = Math.max(maxY, n.y + n.h); });
        const pad = 36, ox = -minX + pad, oy = -minY + pad;
        bounds = { w: maxX - minX + pad * 2, h: maxY - minY + pad * 2 };
        world.style.width = bounds.w + 'px';
        world.style.height = bounds.h + 'px';
        svg.setAttribute('width', bounds.w);
        svg.setAttribute('height', bounds.h);

        let paths = '';
        cpos.forEach(c => {
            c.el.style.left = (c.x + ox) + 'px';
            c.el.style.top = (c.y + oy) + 'px';
            const y1 = c.isTop ? (c.y + c.h) : c.prevY;
            const y2 = c.isTop ? DATA.y : c.y;
            paths += `<path d="M${ox},${y1 + oy} L${ox},${y2 + oy}" stroke="${c.color}" stroke-width="3" stroke-dasharray="${c.isTop ? '0' : '5 4'}"/>`;
        });
        all(DATA, n => {
            if (!visible(n)) return;
            n.el.style.left = (n.x + ox) + 'px';
            n.el.style.top = (n.y + oy) + 'px';
            if (n.parent) {
                const p = n.parent, r = n.side === 'r';
                const x1 = (r ? p.x + COLW[p.depth] : p.x) + ox, y1 = p.y + p.h / 2 + oy;
                const x2 = (r ? n.x : n.x + COLW[n.depth]) + ox, y2 = n.y + n.h / 2 + oy;
                const mx = (x1 + x2) / 2;
                const sw = [0, 3.8, 3, 2.3, 1.7, 1.2][n.depth];
                paths += `<path d="M${x1},${y1} C${mx},${y1} ${mx},${y2} ${x2},${y2}" fill="none" stroke="${n.col || '#999'}" stroke-opacity="${n.depth === 5 ? .55 : .85}" stroke-width="${sw}"/>`;
            }
        });
        svg.innerHTML = paths;
    }

    function apply() { world.style.transform = `translate(${TX}px,${TY}px) scale(${S})`; }
    function fit() {
        const r = vp.getBoundingClientRect();
        if (!r.width || !r.height) return;
        S = Math.min(r.width / bounds.w, r.height / bounds.h, 1.15);
        TX = (r.width - bounds.w * S) / 2;
        TY = (r.height - bounds.h * S) / 2;
        apply();
    }
    function zoomAt(f, cx, cy) {
        const ns = Math.min(2.8, Math.max(0.15, S * f));
        TX = cx - (cx - TX) * (ns / S);
        TY = cy - (cy - TY) * (ns / S);
        S = ns;
        apply();
    }

    vp.addEventListener('wheel', e => {
        e.preventDefault();
        const r = vp.getBoundingClientRect();
        zoomAt(e.deltaY < 0 ? 1.12 : 1 / 1.12, e.clientX - r.left, e.clientY - r.top);
    }, { passive: false });

    let drag = null;
    const pts = new Map();
    vp.addEventListener('pointerdown', e => {
        pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        drag = { x: e.clientX, y: e.clientY, tx: TX, ty: TY };
        moved = false;
    });
    window.addEventListener('pointermove', e => {
        if (!pts.has(e.pointerId)) return;
        const prev = pts.get(e.pointerId);
        pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pts.size === 2) {
            const [a, b] = [...pts.values()];
            const other = [...pts.entries()].find(([k]) => k !== e.pointerId)[1];
            const d1 = Math.hypot(prev.x - other.x, prev.y - other.y), d2 = Math.hypot(a.x - b.x, a.y - b.y);
            const r = vp.getBoundingClientRect();
            if (d1 > 0) zoomAt(d2 / d1, (a.x + b.x) / 2 - r.left, (a.y + b.y) / 2 - r.top);
            moved = true;
            return;
        }
        if (!drag) return;
        const dx = e.clientX - drag.x, dy = e.clientY - drag.y;
        if (Math.abs(dx) + Math.abs(dy) > 4) { moved = true; vp.classList.add('drag'); }
        if (moved) { TX = drag.tx + dx; TY = drag.ty + dy; apply(); }
    });
    window.addEventListener('pointerup', e => {
        pts.delete(e.pointerId);
        if (!pts.size) { drag = null; vp.classList.remove('drag'); setTimeout(() => moved = false, 0); }
    });

    shell.querySelectorAll('[data-mm-depth]').forEach(btn => btn.addEventListener('click', () => {
        const d = +btn.dataset.mmDepth;
        all(DATA, n => { if (n.kids) n.open = n.depth < d; });
        DATA.open = true;
        shell.querySelectorAll('[data-mm-depth]').forEach(b => {
            b.classList.toggle('btn-dark', b === btn);
            b.classList.toggle('btn-outline-secondary', b !== btn);
            b.classList.toggle('bg-white', b !== btn);
            b.classList.toggle('text-dark', b !== btn);
        });
        render(); fit();
    }));

    shell.querySelectorAll('[data-mm-mode]').forEach(btn => btn.addEventListener('click', () => {
        liveMode = btn.dataset.mmMode === 'live';
        shell.querySelectorAll('[data-mm-mode]').forEach(b => {
            const on = b === btn;
            b.classList.toggle('btn-primary', on);
            b.classList.toggle('btn-outline-secondary', !on);
            b.classList.toggle('bg-white', !on);
            b.classList.toggle('text-dark', !on);
        });
        shell.querySelectorAll('.kpi-mm-live-only').forEach(el => el.style.display = liveMode ? '' : 'none');
        refreshTexts();
        render();
        fit();
    }));

    document.getElementById('mmFit')?.addEventListener('click', fit);
    document.getElementById('mmZin')?.addEventListener('click', () => { const r = vp.getBoundingClientRect(); zoomAt(1.2, r.width / 2, r.height / 2); });
    document.getElementById('mmZout')?.addEventListener('click', () => { const r = vp.getBoundingClientRect(); zoomAt(1 / 1.2, r.width / 2, r.height / 2); });
    document.getElementById('mmFullscreen')?.addEventListener('click', () => {
        shell.classList.toggle('is-fullscreen');
        const btn = document.getElementById('mmFullscreen');
        const fs = shell.classList.contains('is-fullscreen');
        btn.innerHTML = fs ? '<i class="fas fa-compress me-1"></i>ออกเต็มจอ' : '<i class="fas fa-expand me-1"></i>เต็มจอ';
        setTimeout(() => { render(); fit(); }, 60);
    });

    function init() { refreshTexts(); render(); fit(); }
    (document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(init);
    window.addEventListener('resize', fit);
})();
</script>
@endpush
