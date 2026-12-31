<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
<script>
/**
 * ตัวจัดการแบบประเมิน MRA (ใช้ร่วมกันได้ทั้งหน้าเต็มและ Modal สำหรับทั้ง IPD และ OPD)
 */
window.initMraAuditForm = function (root, opts = {}) {
    const type = opts.type || 'ipd';
    const isOpd = type === 'opd';
    const ajax = Boolean(opts.ajax);
    const onSaved = typeof opts.onSaved === 'function' ? opts.onSaved : null;

    const form = root.querySelector('#auditForm');
    if (!form) return;

    const q = (sel) => root.querySelector(sel);
    const qa = (sel) => [...root.querySelectorAll(sel)];
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    if (typeof initSmartDataStaffSearch === 'function') {
        const retInput = q('#returned_to');
        const retRes = q('#returned_to_results');
        const retClr = q('#returned_to_clear');
        if (retInput && retRes) {
            initSmartDataStaffSearch({
                inputEl: retInput,
                resultsEl: retRes,
                clearBtnEl: retClr,
                onSelect: (p) => {
                    retInput.value = [p.name, p.department].filter(Boolean).join(' - ');
                }
            });
        }
    }

    // วันที่ตรวจ: ปฏิทิน พ.ศ. (static เพื่อให้กดได้ภายใน Modal)
    const auditDate = q('.mra-audit-date');
    if (auditDate && typeof flatpickr !== 'undefined') {
        const showBE = (fp) => {
            const d = fp.selectedDates[0];
            if (d) fp.altInput.value = `${d.getDate()} ${fp.l10n.months.shorthand[d.getMonth()]} ${d.getFullYear() + 543}`;
            if (fp.currentYearElement) fp.currentYearElement.value = fp.currentYear + 543;
        };
        // flatpickr เขียนปี ค.ศ. ทับหลัง event จึงต้องแปลงซ้ำในรอบถัดไป
        const refreshBE = (dates, str, fp) => setTimeout(() => showBE(fp), 0);
        // ใบเดิมที่วันตรวจเก่ากว่าวันต่ำสุด (เช่น วันจำหน่ายใน HOSxP ถูกแก้) ต้องไม่ถูกล้างค่า
        const min = auditDate.dataset.min;
        flatpickr(auditDate, {
            locale: 'th', dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', allowInput: false, static: true,
            minDate: min ? (auditDate.value < min ? auditDate.value : min) : null,
            maxDate: auditDate.dataset.max || null,
            disableMobile: true, // ปฏิทินของเครื่องแสดง พ.ศ. ไม่ได้
            onReady: (dates, str, fp) => {
                showBE(fp);
                // ช่องปีเป็นป้ายแสดงอย่างเดียว (flatpickr รับค่าที่พิมพ์เป็น ค.ศ.) — เปลี่ยนปีด้วยลูกศรเลื่อนเดือน
                const year = fp.currentYearElement;
                if (year) {
                    year.readOnly = true;
                    year.tabIndex = -1;
                    year.parentElement.style.pointerEvents = 'none';
                    year.parentElement.querySelectorAll('span').forEach(arrow => arrow.style.display = 'none');
                }

                const today = document.createElement('div');
                today.className = 'flatpickr-today-button';
                today.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                today.style.cssText = 'text-align:center;padding:8px;cursor:pointer;border-top:1px solid #e6e6e6;font-weight:bold;color:#0d6efd;';
                today.addEventListener('mousedown', e => {
                    e.preventDefault();
                    e.stopPropagation();
                    // ต้องส่งเป็นวันที่ล้วน: ถ้าส่งเวลาปัจจุบันไปจะเกิน maxDate (00:00 ของวันนี้) แล้วช่องถูกล้าง
                    fp.setDate(fp.formatDate(new Date(), 'Y-m-d'), true);
                    fp.close();
                });
                fp.calendarContainer.appendChild(today);
            },
            onOpen: refreshBE,
            onMonthChange: refreshBE,
            onYearChange: refreshBE,
            onValueUpdate: refreshBE,
        });
    }

    const statusLabel = isOpd
        ? { assessed: 'ประเมิน', na: 'NA', missing: 'Missing' }
        : { assessed: 'ประเมิน', na: 'NA', missing: 'Missing', no: 'No' };
    const statusMsg = {
        na: 'ไม่มีการให้บริการนี้ — ไม่นำเรื่องนี้มาคิดคะแนน',
        missing: 'Missing: ควรมีเอกสารแต่ไม่มีให้ตรวจ — ได้ 0 คะแนนทั้งเรื่อง (นับคะแนนเต็ม)',
        no: 'No: มีเอกสารแต่ไม่มีการบันทึก หรือใช้ประเมินไม่ได้ตามคู่มือ — ได้ 0 คะแนนทั้งเรื่อง (นับคะแนนเต็ม)',
    };

    function currentCaseType() {
        return q('.case-type-input:checked')?.value || 'general';
    }
    function currentMinFull() {
        return isOpd ? (currentCaseType() === 'chronic' ? 18 : 14) : 56;
    }

    function evaluate() {
        let sum = 0, full = 0;
        let hasFollowup = false;
        const problems = [];

        qa('.section-block').forEach(sec => {
            const code = sec.dataset.code || '';
            const name = sec.dataset.name || '';
            const status = sec.querySelector('.sec-status-input:checked')?.value || '';
            const rows = [...sec.querySelectorAll('tr.crit-row')];
            const itemsBox = sec.querySelector('.sec-items');
            const msg = sec.querySelector('.sec-status-msg');
            itemsBox.classList.toggle('d-none', status !== 'assessed');
            msg.className = 'sec-status-msg small rounded-3 px-3 py-2 mb-2' + (statusMsg[status] ? ` st-${status}` : ' d-none');
            msg.textContent = statusMsg[status] || '';
            const badge = sec.querySelector('.sec-status');
            badge.textContent = statusLabel[status] || 'ยังไม่เลือก';
            badge.className = 'badge sec-status ' + ({ assessed: 'bg-primary', na: 'bg-secondary', missing: 'bg-warning text-dark', no: 'bg-danger' }[status] || 'bg-light text-danger border');

            if (isOpd && code.startsWith('FOLLOWUP') && status && status !== 'na') {
                hasFollowup = true;
            }

            let sFull = 0, sRaw = 0, bonus = 0, deduct = 0;
            if (!status) {
                problems.push(`ยังไม่เลือกสถานะเอกสาร: ${name}`);
            } else if (status === 'missing' || status === 'no') {
                sFull = rows.length;
            } else if (status === 'assessed') {
                const byNo = {};
                rows.forEach(r => byNo[r.dataset.itemNo] = r.querySelector('input[type=radio]:checked')?.value);
                let unanswered = 0;
                rows.forEach(row => {
                    const v = byNo[row.dataset.itemNo];
                    row.classList.toggle('is-na', v === 'na');
                    if (!v) { unanswered++; return; }
                    if (v === 'na') {
                        const req = row.dataset.naRequires;
                        if (req && byNo[req] !== 'pass') {
                            problems.push(`${name} ข้อ ${row.dataset.itemNo}: ระบุ NA ได้เมื่อผ่านเกณฑ์ข้อ ${req}`);
                        }
                        return;
                    }
                    sFull += 1;
                    if (v === 'pass') sRaw += 1;
                });
                if (unanswered) problems.push(`${name}: ยังไม่ได้ประเมิน ${unanswered} ข้อ`);
                const b = sec.querySelector('.sec-bonus');
                if (b && b.checked) bonus = parseInt(b.dataset.max || '1', 10);
                const d = sec.querySelector('.sec-deduct');
                if (d && d.checked) deduct = Math.min(parseInt(d.dataset.max || '1', 10), sRaw + bonus);
            }
            const sScore = sRaw + bonus - deduct;
            let extra = '';
            if (bonus) extra += ` (+${bonus})`;
            if (deduct) extra += ` (หัก ${deduct})`;
            sec.querySelector('.sec-score').textContent = status === 'na' ? 'NA' : (sFull ? `${sScore}/${sFull}${extra}` : '-');
            sum += sScore; full += sFull;
        });

        if (isOpd && currentCaseType() === 'chronic' && !hasFollowup) {
            problems.push('ผู้ป่วยนอกโรคเรื้อรัง (Chronic case) ต้องประเมิน Follow up อย่างน้อย 1 ครั้ง');
        }

        return { sum, full, problems };
    }

    function recalc() {
        const { sum, full, problems } = evaluate();
        const liveSum = q('#liveSum'); if (liveSum) liveSum.textContent = sum;
        const liveFull = q('#liveFull'); if (liveFull) liveFull.textContent = full;
        const liveMin = q('#liveMinFull'); if (liveMin) liveMin.textContent = currentMinFull();
        const livePct = q('#livePct'); if (livePct) livePct.textContent = full ? (sum / full * 100).toFixed(2) : 0;
        const liveMissing = q('#liveMissing');
        if (liveMissing) {
            liveMissing.innerHTML = problems.length ? `ยังประเมินไม่ครบ ${problems.length} รายการ` : '';
        }

        const results = qa('#codingBody select.code-result').map(s => s.value);
        const ok = results.filter(v => v === 'correct').length;
        const liveCodeOk = q('#liveCodeOk'); if (liveCodeOk) liveCodeOk.textContent = ok;
        const liveCodeTotal = q('#liveCodeTotal'); if (liveCodeTotal) liveCodeTotal.textContent = results.length;
        const liveCodePct = q('#liveCodePct'); if (liveCodePct) liveCodePct.textContent = results.length ? (ok / results.length * 100).toFixed(2) : '-';

        const overallNote = q('#overallNote');
        if (overallNote) {
            overallNote.classList.toggle('d-none', q('.overall-input:checked')?.value !== 'issue');
        }
    }

    qa('.btn-section-pass').forEach(btn => btn.addEventListener('click', () => {
        btn.closest('.section-block').querySelectorAll('input[type=radio][value=pass]').forEach(r => r.checked = true);
        recalc();
    }));

    form.addEventListener('change', recalc);

    let codeIdx = qa('#codingBody tr').length;
    q('#btnAddCode')?.addEventListener('click', () => {
        const tpl = q('#codeRowTpl').innerHTML.replaceAll('__I__', codeIdx++);
        q('#codingBody').insertAdjacentHTML('beforeend', tpl);
        recalc();
    });
    q('#btnCodingAllCorrect')?.addEventListener('click', () => {
        qa('#codingBody select.code-result').forEach(s => { if (!s.value) s.value = 'correct'; });
        recalc();
    });
    q('#codingBody')?.addEventListener('click', e => {
        if (e.target.closest('.btn-del-code')) { e.target.closest('tr').remove(); recalc(); }
    });

    const chk = q('#chkReturn');
    chk?.addEventListener('change', () => q('#returnBox')?.classList.toggle('d-none', !chk.checked));

    q('#btnAutoNote')?.addEventListener('click', () => {
        const lines = [];
        qa('.section-block').forEach(sec => {
            const status = sec.querySelector('.sec-status-input:checked')?.value;
            if (status === 'missing') { lines.push(`• ${sec.dataset.name}: ไม่มีเอกสารให้ตรวจ (Missing)`); return; }
            if (status === 'no') { lines.push(`• ${sec.dataset.name}: มีเอกสารแต่ไม่มีการบันทึก (No)`); return; }
            if (status !== 'assessed') return;
            const items = [];
            sec.querySelectorAll('tr.crit-row').forEach(row => {
                if (row.querySelector('input[type=radio]:checked')?.value === 'fail') items.push(`  - ${row.dataset.label}`);
            });
            const d = sec.querySelector('.sec-deduct');
            if (d && d.checked) items.push(`  - ${d.nextElementSibling.textContent.trim()}`);
            if (items.length) lines.push(`• ${sec.dataset.name}`, ...items);
        });
        qa('#codingBody tr').forEach(row => {
            const r = row.querySelector('select.code-result').value;
            if (r && r !== 'correct') {
                const orig = row.querySelector('.code-orig').value, exp = row.querySelector('.code-exp').value;
                const label = row.querySelector('select.code-result').selectedOptions[0].text;
                lines.push(`• รหัส ${orig || '-'} → ${exp || '-'} (${label})`);
            }
        });
        if (q('#chkFiling')?.checked) lines.push('• การจัดเรียงเวชระเบียนไม่เป็นไปตามมาตรฐาน');
        if (q('#chkSheet')?.checked) lines.push(isOpd ? '• มีเอกสารที่ไม่มีชื่อผู้ป่วย/HN' : '• มีเอกสารที่ไม่มีชื่อผู้ป่วย/HN/AN');
        const noteEl = q('#returnedNote');
        if (noteEl) noteEl.value = lines.join('\n') || 'ไม่พบข้อที่ไม่ผ่าน';
    });

    form.addEventListener('submit', async e => {
        const { full, problems } = evaluate();
        const minFull = currentMinFull();
        const fail = (title, html) => { e.preventDefault(); Swal.fire({ icon: 'warning', title, html }); };
        if (problems.length) {
            return fail('ประเมินยังไม่ครบ', `<div class="text-start small">${problems.map(p => `• ${esc(p)}`).join('<br>')}</div>`);
        }
        if (full < minFull) {
            return fail('คะแนนเต็มต่ำกว่าเกณฑ์', `คะแนนเต็มรวม ${full} ต้องไม่น้อยกว่า ${minFull} คะแนนตามคู่มือ — ตรวจสอบการระบุ NA`);
        }
        for (const s of qa('#codingBody select.code-result')) {
            if (!s.value) return fail('กรุณาระบุผลการตรวจรหัสให้ครบทุกแถว', '');
        }
        const overall = q('.overall-input:checked')?.value;
        if (!overall) return fail('กรุณาเลือก Overall finding', 'เลือกผลการทบทวนในภาพรวม 1 ข้อ');
        if (overall === 'issue' && !q('#overallNote').value.trim()) {
            return fail('กรุณาระบุปัญหาที่ต้องค้นต่อ', '');
        }
        if (chk?.checked) {
            if (!q('#returned_to')?.value.trim()) return fail('กรุณาระบุผู้ที่ต้องแก้ไข', '');
            if (!q('#returnedNote')?.value.trim()) return fail('กรุณาระบุรายการที่ต้องแก้', '');
        }

        if (!ajax) return;

        e.preventDefault();
        const btn = q('button[type="submit"]');
        const errBox = q('#mraFormErrors');
        if (errBox) { errBox.classList.add('d-none'); errBox.innerHTML = ''; }
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>กำลังบันทึก...';
        }

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.ok) {
                if (onSaved) onSaved(data);
                return;
            }
            const errs = data.errors
                ? Object.values(data.errors).flat()
                : [data.message || 'ไม่สามารถบันทึกผลได้ กรุณาลองใหม่'];
            if (errBox) {
                errBox.innerHTML = `<ul class="mb-0">${errs.map(m => `<li>${esc(m)}</li>`).join('')}</ul>`;
                errBox.classList.remove('d-none');
                errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                Swal.fire({ icon: 'error', title: 'บันทึกไม่สำเร็จ', html: errs.map(esc).join('<br>') });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาดในการเชื่อมต่อ', text: err.message });
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    });

    // ─── AI ช่วยประเมินเบื้องต้น (Human-in-the-Loop) ─────────────────
    const aiUrl = form.dataset.aiUrl || '';
    const csrfToken = form.querySelector('input[name="_token"]')?.value || '';
    const aiDraft = { sections: {}, coding: [], missing_codes: [] };
    const aiResLabel = { pass: '✓ ผ่าน', fail: '✗ ไม่ผ่าน', na: 'NA', unknown: 'ตรวจจากเอกสารจริง' };
    const aiCodeLabel = { correct: 'ถูกต้อง', wrong: 'ผิดรหัส', over: 'เกิน (Over)' };

    function renderAiDraft() {
        Object.entries(aiDraft.sections).forEach(([code, sec]) => {
            const secEl = root.querySelector(`.section-block[data-code="${code}"]`);
            if (!secEl) return;
            secEl.querySelector('.ai-sec-badge')?.classList.remove('d-none');
            const noteEl = secEl.querySelector('.ai-sec-note');
            if (noteEl) {
                const notes = [];
                if (sec.note) notes.push(sec.note);
                if (sec.bonus) notes.push('AI แนะนำ: เข้าเกณฑ์เพิ่มคะแนน (+1)');
                if (sec.deduct) notes.push('AI แนะนำ: บันทึกไม่ต่อเนื่องทุกวัน/ทุกเวร (พิจารณาหัก 1 คะแนน)');
                if (notes.length) {
                    noteEl.innerHTML = `<i class="fa-solid fa-robot me-1"></i>${notes.map(esc).join(' · ')}`;
                    noteEl.classList.remove('d-none');
                }
            }
            Object.values(sec.items || {}).forEach(it => {
                const hint = secEl.querySelector(`.ai-item-hint[data-criteria-id="${it.criteria_id}"]`);
                if (!hint) return;
                const lbl = aiResLabel[it.result] || 'ตรวจจากเอกสารจริง';
                hint.className = `ai-item-hint mt-1 ai-${it.result || 'unknown'}`;
                hint.innerHTML = `<i class="fa-solid fa-robot me-1"></i><strong>AI แนะนำ: ${esc(lbl)}</strong>` + (it.reason ? ` — ${esc(it.reason)}` : '');
            });
        });

        const codeMap = {};
        (aiDraft.coding || []).forEach(c => {
            codeMap[String(c.original_code || '').toUpperCase()] = c;
        });
        qa('#codingBody tr').forEach(tr => {
            const orig = String(tr.querySelector('.code-orig')?.value || '').trim().toUpperCase();
            const hint = tr.querySelector('.ai-code-hint');
            if (!hint) return;
            const match = codeMap[orig];
            if (!match) return;
            const lbl = aiCodeLabel[match.result] || match.result;
            const exp = match.expected_code ? ` → ${match.expected_code}` : '';
            hint.className = `ai-code-hint ai-item-hint mt-1 ${match.result === 'correct' ? 'ai-pass' : 'ai-fail'}`;
            hint.innerHTML = `<i class="fa-solid fa-robot me-1"></i><strong>AI: ${esc(lbl + exp)}</strong>` + (match.reason ? ` — ${esc(match.reason)}` : '');
        });

        const missBox = q('#aiMissingCodesBox');
        if (missBox) {
            if (aiDraft.missing_codes && aiDraft.missing_codes.length) {
                missBox.innerHTML = `
                    <div class="alert alert-warning py-2 px-3 small mb-0">
                        <div class="fw-bold mb-1"><i class="fa-solid fa-robot me-1"></i>AI พบรหัสที่อาจขาด (Under) — กดเพื่อเพิ่มแถวตรวจสอบ</div>
                        <div class="d-flex flex-wrap gap-2">
                            ${aiDraft.missing_codes.map((m, idx) => `
                                <button type="button" class="btn btn-sm btn-outline-dark btn-add-missing-code" data-idx="${idx}">
                                    <i class="fa-solid fa-plus me-1"></i><strong>${esc(m.expected_code)}</strong> (${esc(m.code_type)}) — ${esc(m.reason)}
                                </button>
                            `).join('')}
                        </div>
                    </div>`;
                missBox.classList.remove('d-none');
            } else {
                missBox.classList.add('d-none');
                missBox.innerHTML = '';
            }
        }
    }

    q('#aiMissingCodesBox')?.addEventListener('click', e => {
        const btn = e.target.closest('.btn-add-missing-code');
        if (!btn) return;
        const m = aiDraft.missing_codes[parseInt(btn.dataset.idx, 10)];
        if (!m) return;
        const tpl = q('#codeRowTpl').innerHTML.replaceAll('__I__', codeIdx++);
        q('#codingBody').insertAdjacentHTML('beforeend', tpl);
        const lastRow = q('#codingBody tr:last-child');
        if (lastRow) {
            const typeSel = lastRow.querySelector('select[name$="[code_type]"]');
            if (typeSel && m.code_type) typeSel.value = m.code_type;
            const expInput = lastRow.querySelector('.code-exp');
            if (expInput) expInput.value = m.expected_code || '';
            const remInput = lastRow.querySelector('input[name$="[remark]"]');
            if (remInput && m.reason) remInput.value = m.reason;
        }
        btn.disabled = true;
        recalc();
    });

    qa('.btn-ai-assist').forEach(btn => btn.addEventListener('click', async () => {
        if (!aiUrl) return;
        const target = btn.dataset.section || 'all';
        const allBtns = qa('.btn-ai-assist');
        const origHtml = btn.innerHTML;
        allBtns.forEach(b => b.disabled = true);
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>AI กำลังวิเคราะห์...';

        try {
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('section', target);
            const res = await fetch(aiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.ok) {
                throw new Error(data.message || `HTTP ${res.status}`);
            }

            Object.assign(aiDraft.sections, data.sections || {});
            if (target === 'all' || target === 'CODING') {
                aiDraft.coding = data.coding || [];
                aiDraft.missing_codes = data.missing_codes || [];
            }

            const banner = q('#aiResultBanner');
            if (banner) {
                const badgeParts = [
                    data.provider_label || (data.provider === 'bms' ? 'BMS AI (สำรอง)' : 'On-Premise GB10'),
                    data.model || '',
                ].filter(Boolean);
                q('#aiModelBadge').textContent = badgeParts.join(' · ');
                q('#aiSummaryText').textContent = data.summary || 'AI วิเคราะห์ข้อมูลจาก HOSxP เรียบร้อย กรุณาตรวจสอบคำแนะนำในแต่ละเรื่องก่อนกดยืนยัน';
                banner.classList.remove('d-none');
            }
            const stickyActions = q('#aiStickyActions');
            if (stickyActions) {
                stickyActions.classList.remove('d-none');
            }
            renderAiDraft();

            // เปิด accordion ของเรื่องที่ AI วิเคราะห์ให้เห็นผลทันที (เมื่อประเมินส่วน A)
            const openCode = !['all', 'MRA', 'CODING'].includes(target)
                ? target
                : (target !== 'CODING' ? Object.keys(data.sections || {})[0] : null);
            if (openCode) {
                const colEl = root.querySelector(`#sec-${openCode}`);
                if (colEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Collapse.getOrCreateInstance(colEl, { toggle: false }).show();
                }
            }
        } catch (err) {
            Swal.fire({ icon: 'warning', title: 'ไม่สามารถใช้ AI ช่วยประเมินได้', text: err.message });
        } finally {
            allBtns.forEach(b => b.disabled = false);
            btn.innerHTML = origHtml;
        }
    }));

    // Prefill จากผล AI สแกนคิว (ถ้ามี) — แสดงทันทีไม่ต้องรอเรียก AI ซ้ำ
    const prefillEl = form.querySelector('.ai-prefill-json');
    if (prefillEl) {
        try {
            const pf = JSON.parse(prefillEl.textContent || '{}');
            if (pf && typeof pf === 'object' && (pf.sections || pf.coding || pf.missing_codes)) {
                Object.assign(aiDraft.sections, pf.sections || {});
                if (Array.isArray(pf.coding) && pf.coding.length) aiDraft.coding = pf.coding;
                if (Array.isArray(pf.missing_codes) && pf.missing_codes.length) aiDraft.missing_codes = pf.missing_codes;
                const banner = q('#aiResultBanner');
                if (banner) {
                    const badgeParts = [pf.provider_label || 'ผลสแกนคิว AI', pf.model || ''].filter(Boolean);
                    q('#aiModelBadge').textContent = badgeParts.join(' · ');
                    q('#aiSummaryText').textContent = pf.summary || 'ดึงผลร่างจาก AI สแกนคิวแล้ว — ตรวจสอบและกดยืนยันเองได้เลย (หรือกดปุ่ม AI เพื่อประเมินใหม่)';
                    banner.classList.remove('d-none');
                }
                q('#aiStickyActions')?.classList.remove('d-none');
                renderAiDraft();
            }
        } catch (e) {}
    }

    qa('.btn-ai-apply').forEach(btn => btn.addEventListener('click', () => {
        let applied = 0;
        Object.entries(aiDraft.sections).forEach(([code, sec]) => {
            const secEl = root.querySelector(`.section-block[data-code="${code}"]`);
            if (!secEl) return;
            secEl.querySelector('.ai-sec-badge')?.classList.remove('d-none');
            // ถ้ายังไม่เลือกสถานะเอกสาร ให้ตั้งเป็น assessed
            if (!secEl.querySelector('.sec-status-input:checked')) {
                const assessedRadio = secEl.querySelector('.sec-status-input[value="assessed"]');
                if (assessedRadio) assessedRadio.checked = true;
            }
            Object.values(sec.items || {}).forEach(it => {
                if (!['pass', 'fail', 'na'].includes(it.result)) return;
                const already = secEl.querySelector(`input[name="results[${it.criteria_id}][result]"]:checked`);
                if (already) return; // ไม่ทับข้อที่ผู้ตรวจเลือกไว้แล้ว
                const targetRadio = secEl.querySelector(`input[name="results[${it.criteria_id}][result]"][value="${it.result}"]`);
                if (targetRadio) {
                    targetRadio.checked = true;
                    applied++;
                }
            });
            if (sec.bonus) {
                const b = secEl.querySelector('.sec-bonus');
                if (b && !b.checked) { b.checked = true; applied++; }
            }
            if (sec.deduct) {
                const d = secEl.querySelector('.sec-deduct');
                if (d && !d.checked) { d.checked = true; applied++; }
            }
        });

        const codeMap = {};
        (aiDraft.coding || []).forEach(c => {
            codeMap[String(c.original_code || '').toUpperCase()] = c;
        });
        qa('#codingBody tr').forEach(tr => {
            const orig = String(tr.querySelector('.code-orig')?.value || '').trim().toUpperCase();
            const match = codeMap[orig];
            if (!match) return;
            const sel = tr.querySelector('select.code-result');
            if (sel && !sel.value && ['correct', 'wrong', 'over'].includes(match.result)) {
                sel.value = match.result;
                applied++;
            }
            const exp = tr.querySelector('.code-exp');
            if (exp && !exp.value && match.expected_code) {
                exp.value = match.expected_code;
            }
        });

        recalc();
        Swal.fire({
            toast: true, position: 'top-end', icon: 'info',
            title: applied > 0 ? `เติมคำแนะนำ AI แล้ว ${applied} รายการ (กรุณาตรวจสอบก่อนบันทึก)` : 'ไม่มีข้อที่ว่างให้เติมเพิ่มเติม',
            timer: 2600, showConfirmButton: false,
        });
    }));

    qa('.btn-ai-clear').forEach(btn => btn.addEventListener('click', () => {
        aiDraft.sections = {};
        aiDraft.coding = [];
        aiDraft.missing_codes = [];
        q('#aiResultBanner')?.classList.add('d-none');
        q('#aiStickyActions')?.classList.add('d-none');
        qa('.ai-sec-badge').forEach(el => el.classList.add('d-none'));
        qa('.ai-sec-note, .ai-item-hint, .ai-code-hint').forEach(el => { el.classList.add('d-none'); el.innerHTML = ''; });
        const missBox = q('#aiMissingCodesBox');
        if (missBox) { missBox.classList.add('d-none'); missBox.innerHTML = ''; }
    }));

    recalc();

    // ไม่มีสิทธิ์บันทึก: ปิดช่องกรอกและปุ่มแก้ข้อมูลทั้งหมด (หัวข้อยังกดเปิดดูได้)
    if (form.dataset.readonly) {
        form.addEventListener('submit', e => { e.preventDefault(); e.stopImmediatePropagation(); }, true);
        qa('#auditForm input:not([type=hidden]), #auditForm select, #auditForm textarea, .btn-section-pass, #btnAddCode, #btnCodingAllCorrect, .btn-del-code, #btnAutoNote, .btn-ai-assist')
            .forEach(el => el.disabled = true);
    }
};
</script>
