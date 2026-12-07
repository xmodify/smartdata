@extends('layouts.app')

@section('title', 'คู่มือการใช้งาน - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
<style>
    .manual-card { background:#fff; border:none; border-radius:16px; box-shadow:0 4px 16px rgba(15,23,42,.05); padding:1.25rem 1.4rem; margin-bottom:1rem; }
    .manual-card h5 { font-weight:700; color:var(--module-accent, #0e7490); margin-bottom:.85rem; }
    .manual-card h6 { font-weight:700; margin-top:1rem; }
    .manual-card p, .manual-card li { font-size:.92rem; line-height:1.7; }
    .manual-tabs .nav-link { border-radius:12px; font-weight:600; color:#475569; padding:.55rem 1rem; border:1px solid #e2e8f0; background:#fff; }
    .manual-tabs .nav-link.active { background:var(--module-gradient, #0e7490); color:#fff; border-color:transparent; box-shadow:0 4px 12px rgba(14,116,144,.22); }
    .step-flow { display:flex; flex-wrap:wrap; gap:.6rem; align-items:stretch; }
    .step-flow .step { flex:1 1 170px; background:#f0fdfa; border:1px solid #ccfbf1; border-radius:12px; padding:.75rem .9rem; font-size:.88rem; }
    .step-flow .step .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:var(--module-accent, #0e7490); color:#fff; font-weight:700; align-items:center; justify-content:center; margin-right:.35rem; font-size:.8rem; }
    .ui-chip { display:inline-block; padding:.1rem .5rem; border-radius:6px; font-size:.8rem; font-weight:600; white-space:nowrap; }
    .table-manual td, .table-manual th { font-size:.88rem; vertical-align:middle; }
    .tip { background:#f0f9ff; border-left:4px solid #0ea5e9; border-radius:8px; padding:.6rem .9rem; font-size:.88rem; margin:.75rem 0; }
    .warn { background:#fff7ed; border-left:4px solid #f97316; border-radius:8px; padding:.6rem .9rem; font-size:.88rem; margin:.75rem 0; }
    @media (max-width: 767.98px) {
        .manual-tabs { flex-wrap:nowrap; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
        .manual-tabs::-webkit-scrollbar { display:none; }
        .manual-tabs .nav-link { white-space:nowrap; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="kpi-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="kpi-icon"><i class="fas fa-book-open"></i></div>
            <div>
                <h5 class="mb-0 fw-bold">คู่มือการใช้งานระบบ Smart KPI</h5>
                <small class="text-muted">แนวทางการใช้งานตั้งแต่ผู้รับผิดชอบบันทึกผล · ทีมนำ/หน่วยงาน · ผู้บริหาร · จนถึงผู้ดูแลตั้งค่าแผนยุทธศาสตร์</small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kpi.mine') }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-list-check me-1"></i>งานของฉัน</a>
            <a href="{{ route('kpi.strategy') }}" class="btn btn-sm btn-outline-success"><i class="fas fa-compass me-1"></i>แผนยุทธศาสตร์ รพ.</a>
            <a href="{{ route('kpi.org') }}" class="btn btn-sm btn-primary"><i class="fas fa-hospital me-1"></i>KPI องค์กร</a>
        </div>
    </div>

    {{-- 4 แท็บแยกตามบทบาทชัดเจน --}}
    <ul class="nav nav-pills manual-tabs gap-2 mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#kpi-manual-overview" type="button">
                <i class="fas fa-route me-1"></i>ภาพรวมและกติกากลาง
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#kpi-manual-entry" type="button">
                <i class="fas fa-pen-to-square me-1"></i>ผู้รับผิดชอบ (บันทึกผล)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#kpi-manual-exec" type="button">
                <i class="fas fa-chart-line me-1"></i>ผู้บริหาร / ทีมนำ / หน่วยงาน
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#kpi-manual-admin" type="button">
                <i class="fas fa-sliders-h me-1"></i>ผู้ดูแล KPI (ตั้งค่า & ข้ามปีงบ)
            </button>
        </li>
    </ul>

    <div class="tab-content">

        {{-- ==================== TAB 1: ภาพรวมและกติกากลาง ==================== --}}
        <div class="tab-pane fade show active" id="kpi-manual-overview">

            <div class="manual-card">
                <h5><i class="fas fa-route me-2"></i>1. แนวคิด “กรอกครั้งเดียว ไหลขึ้นถึงวิสัยทัศน์”</h5>
                <p>Smart KPI เชื่อมโยงการทำงานของทุกหน่วยงานเข้ากับ <strong>แผนยุทธศาสตร์โรงพยาบาล (พ.ศ. 2570–2574 และรอบถัดไป)</strong> โดยไม่สร้างตัวชี้วัดซ้ำซ้อน ผู้รับผิดชอบบันทึกผลเพียงครั้งเดียว ตัวเลขจะไหลขึ้นทุกระดับโดยอัตโนมัติ</p>
                <div class="step-flow">
                    <div class="step"><span class="num">1</span><strong>วางโครงแผน 5 ปี</strong><br>วิสัยทัศน์ → พันธกิจ (M1–M4) → ยุทธศาสตร์ (S1–S4) → เป้าประสงค์ → กลยุทธ์</div>
                    <div class="step"><span class="num">2</span><strong>ผูกตัวชี้วัด (Single Source)</strong><br>ผูก KPI ขององค์กร ทีมนำ (เช่น PCT) หรือหน่วยงาน เข้ากลยุทธ์พร้อมรหัส <code>SPx.x.xx</code></div>
                    <div class="step"><span class="num">3</span><strong>ผู้รับผิดชอบกรอกผล</strong><br>กรอกที่หน้า “งานของฉัน” เมื่อจบรอบ พร้อมระบุสาเหตุ/แนวทางเมื่อไม่ผ่านเกณฑ์</div>
                    <div class="step"><span class="num">4</span><strong>คำนวณคะแนนอัตโนมัติ</strong><br>ผลไหลขึ้นทีมนำ/หน่วยงาน → คะแนน S1–S4 → เกจความสำเร็จแผน <code>SP0.0.01</code></div>
                    <div class="step"><span class="num">5</span><strong>ติดตามและตัดสินใจ</strong><br>ผู้บริหารดู Early Warning, ฉาย Live Mind Map ประชุมรายเดือน และเทียบแนวโน้มข้ามปี</div>
                </div>
            </div>

            <div class="manual-card">
                <h5><i class="fas fa-sitemap me-2"></i>2. เมนูทั้งหมดของ Smart KPI (แต่ละหน้าตอบคำถามเดียว)</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-manual mb-0">
                        <thead class="table-light"><tr><th style="width:200px">เมนู</th><th>ใช้ทำอะไร</th><th style="width:170px">ใครเข้าใช้งานได้</th></tr></thead>
                        <tbody>
                            <tr><td><strong><i class="fas fa-list-check me-1 text-primary"></i>งานของฉัน</strong></td><td>ดูเฉพาะตัวชี้วัดที่ฉันรับผิดชอบและรอบที่ถึงกำหนดส่ง เพื่อกรอกและยืนยันผล</td><td>เจ้าหน้าที่ทุกคน (อัตโนมัติ)</td></tr>
                            <tr><td><strong><i class="fas fa-compass me-1 text-primary"></i>แผนยุทธศาสตร์ รพ.</strong></td><td>ศึกษา วิสัยทัศน์ พันธกิจ ค่านิยม <code>VALUE</code> สมรรถนะหลัก ยุทธศาสตร์ Roadmap 5 ปี และ <strong>Mind Map</strong> (สลับโหมดศึกษาแผน ↔ แสดงผล KPI สด)</td><td>เจ้าหน้าที่ทุกคน (อัตโนมัติ)</td></tr>
                            <tr><td><strong><i class="fas fa-hospital me-1 text-primary"></i>KPI องค์กร</strong></td><td>หน้าผู้บริหาร: เกจคะแนนแผน <code>SP0.0.01</code>, เข็มมุ่ง ★, การ์ด S1–S4 แบบ Drill-down, กล่อง Early Warning, ตารางรายเดือน และเทียบผลหลายปี</td><td>เจ้าหน้าที่ทุกคน (อัตโนมัติ)</td></tr>
                            <tr><td><strong><i class="fas fa-people-group me-1 text-primary"></i>KPI ทีมนำ</strong></td><td>ดูผลตัวชี้วัดแยกตามทีมนำ (PCT, IC, RM, ENV ฯลฯ) พร้อมป้ายเชื่อมยุทธศาสตร์และจัดกลุ่มตามหมวด/ยุทธศาสตร์</td><td>เจ้าหน้าที่ทุกคน (อัตโนมัติ)</td></tr>
                            <tr><td><strong><i class="fas fa-sitemap me-1 text-primary"></i>KPI หน่วยงาน</strong></td><td>เปิดหน่วยงานของตัวเองก่อนโดยอัตโนมัติ และสลับดูหน่วยงานอื่นได้</td><td>เจ้าหน้าที่ทุกคน (อัตโนมัติ)</td></tr>
                            <tr><td><strong><i class="fas fa-sliders-h me-1 text-primary"></i>ตั้งค่า</strong></td><td>จัดการตัวชี้วัดประจำปี, แผนยุทธศาสตร์ 5 ปี, เข็มมุ่งรายปี, ทีมนำ, หน่วยงาน, หมวด และติดตามการส่ง/แจ้งเตือน</td><td>ผู้ดูแล KPI (สิทธิ์เพิ่ม/แก้/ลบ)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="manual-card">
                <h5><i class="fas fa-scale-balanced me-2"></i>3. กติกากลาง สีสถานะ และดองกี้ AI</h5>
                <ul>
                    <li><strong>ปีงบประมาณและรอบส่ง:</strong> นับ <strong>ต.ค. – ก.ย.</strong> รองรับรอบ รายเดือน (1) / รายไตรมาส (3) / ราย 6 เดือน (6) / รายปี (12) — กรอกผลได้เมื่อ <strong>รอบจบแล้วเท่านั้น</strong> และควรส่งภายใน <strong>วันที่ 10</strong> ของเดือนถัดไป</li>
                    <li><strong>ผลสะสมอัตรา (ร้อยละ / ต่อพัน / ต่อแสน):</strong> คำนวณจาก <strong>ผลรวมตัวตั้ง ÷ ผลรวมตัวหาร (ΣA/ΣB)</strong> ไม่นำค่าร้อยละแต่ละเดือนมาเฉลี่ย ส่วนดัชนีหรือระดับ (เช่น CMI, Risk Score, TPS, Smart Hospital) สรุปด้วย <strong>ค่าล่าสุด</strong></li>
                    <li><strong>ความแตกต่างของค่าว่าง:</strong> <code>ไม่มีเคส</code> (ตัวหารเป็น 0 จริง) ≠ <code>ยังไม่ส่ง</code> (ค้างส่ง) ≠ <code>0</code> (มีเคสแต่ผลเป็น 0)</li>
                    <li><strong>แจ้งเตือนอัตโนมัติ (MOPH Alert):</strong> ระบบส่งแจ้งเตือนรายการค้างส่งแบบรวม 1 ข้อความต่อคน ในวันที่ <strong>1</strong> (เปิดรอบ), <strong>8</strong> (ใกล้ครบกำหนด) และ <strong>11</strong> (เกินกำหนด) เวลา 08:30 น.</li>
                </ul>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="kpi-badge kpi-ok">✓ ผ่าน</span>
                    <span class="kpi-badge kpi-no">✕ ไม่ผ่าน</span>
                    <span class="kpi-badge kpi-wait">… ยังไม่ส่ง (ค้างส่ง)</span>
                    <span class="kpi-badge kpi-na">– ดูแนวโน้ม / ไม่มีเคส</span>
                    <span class="kpi-badge kpi-future">○ ยังไม่ถึงรอบ</span>
                    <span class="kpi-sp-chip" style="background:#23845e;">SP1.2.01</span>
                    <span class="kpi-focus-chip">★ เข็มมุ่ง</span>
                </div>
                <div class="tip mb-0">
                    <i class="fas fa-robot me-1"></i><strong>ดองกี้ AI (มุมขวาบน):</strong> สามารถถามสรุปผลได้ทันที เช่น <em>“สรุปจำนวนตัวชี้วัดยุทธศาสตร์แยกตาม S1–S4”</em>, <em>“ตัวชี้วัดเข็มมุ่งปีนี้ผลล่าสุดเป็นอย่างไร”</em> หรือ <em>“ตัวชี้วัดที่ไม่ผ่านเกณฑ์ในปีงบนี้”</em>
                </div>
            </div>
        </div>

        {{-- ==================== TAB 2: ผู้รับผิดชอบ (บันทึกผล) ==================== --}}
        <div class="tab-pane fade" id="kpi-manual-entry">

            <div class="manual-card">
                <h5><i class="fas fa-pen-to-square me-2"></i>1. วิธีบันทึกผลตัวชี้วัด (ทำได้ 2 แบบ)</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light">
                            <h6 class="mt-0 text-primary"><i class="fas fa-clipboard-check me-1"></i>แบบที่ 1: ส่งทีละรอบที่หน้า “งานของฉัน”</h6>
                            <ol class="mb-0">
                                <li>เข้าเมนู <strong>งานของฉัน</strong> ระบบจะแสดงเฉพาะรอบที่จบแล้วและยังไม่ได้ส่ง</li>
                                <li>สังเกตป้ายด้านบนชื่อตัวชี้วัด (เช่น <span class="kpi-sp-chip" style="background:#23845e;">SP1.2.01</span> <span class="kpi-focus-chip">★ เข็มมุ่ง</span>) เพื่อดูความเชื่อมโยงกับยุทธศาสตร์ รพ.</li>
                                <li>กรอกค่า → ดูผลคำนวณและสถานะ <strong>ผ่าน/ไม่ผ่าน</strong> แบบเรียลไทม์ → กด <span class="ui-chip bg-primary text-white">ยืนยัน</span></li>
                            </ol>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light">
                            <h6 class="mt-0 text-primary"><i class="fas fa-table me-1"></i>แบบที่ 2: กรอกหลายรอบพร้อมกัน (“ตารางทั้งปี”)</h6>
                            <ol class="mb-0">
                                <li>กดปุ่ม <span class="ui-chip border border-primary text-primary">ตารางทั้งปี</span> (ที่หน้างานของฉัน หรือเมนู “ทำรายการ → กรอกผล” ในหน้าใดก็ได้)</li>
                                <li>กรอกข้อมูลได้ทุกรอบที่จบแล้ว กด <code>Enter</code> เพื่อเลื่อนลงรอบถัดไปได้ทันที</li>
                                <li>กด <span class="ui-chip bg-primary text-white">ยืนยันผล</span> ระบบจะบันทึกเฉพาะรอบที่กรอกหรือแก้ไข (หากมีรอบใดกรอกไม่ครบจะแจ้งเตือนก่อนบันทึก)</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <div class="manual-card">
                <h5><i class="fas fa-calculator me-2"></i>2. รูปแบบการกรอกตามชนิดตัวชี้วัด</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-manual mb-0">
                        <thead class="table-light"><tr><th style="width:200px">ชนิดตัวชี้วัด</th><th>วิธีกรอก</th><th>ตัวอย่าง</th></tr></thead>
                        <tbody>
                            <tr><td><strong>ร้อยละ / ต่อพัน / ต่อแสน</strong></td><td>กรอก <strong>ตัวตั้ง (A)</strong> และ <strong>ตัวหาร (B)</strong> (ระบบคำนวณผลให้เอง) · หากในรอบนั้นไม่มีเคสให้ติ๊ก <strong>“รอบนี้ไม่มีเคส”</strong></td><td>เบาหวาน HbA1c &lt; 7%, Stroke Fast Track, HAI ต่อ 1,000 วันนอน</td></tr>
                            <tr><td><strong>นับจำนวน / ค่าตัวเลข / ดัชนี</strong></td><td>กรอกค่าผลลัพธ์ช่องเดียวตามหน่วยที่แสดง · ตัวชี้วัดที่อนุญาตค่าติดลบสามารถใส่เครื่องหมาย <code>-</code> ได้</td><td>ผู้ป่วยเสียชีวิตเฉียบพลัน (ราย), CMI, Risk Score (ระดับ), NWC/ANI (เดือน), <strong>EBITDA (บาท — ติดลบได้)</strong></td></tr>
                            <tr><td><strong>ระดับ / เกรด</strong></td><td>เลือกจาก <strong>ดรอปดาวน์ชื่อระดับ/เกรด</strong> โดยตรง ระบบตัดสินผ่าน/ไม่ผ่านให้อัตโนมัติ</td><td><strong>TPS</strong> (D / C / B / B+ / A), <strong>Smart Hospital</strong> (ระดับเงิน / ทอง / เพชร)</td></tr>
                        </tbody>
                    </table>
                </div>

                <h6>3. การระบุ “สาเหตุและแนวทางพัฒนา” และการล็อกผล</h6>
                <ul>
                    <li>เมื่อผลที่กรอก <strong>ไม่ผ่านเกณฑ์</strong> ช่อง <strong>สาเหตุและแนวทางพัฒนา</strong> จะขึ้นกรอบสีแดง แนะนำให้ระบุสาเหตุและแผนแก้ไขสั้น ๆ เพื่อให้ผู้บริหารเห็นทันทีในกล่อง <strong>Early Warning</strong></li>
                    <li><strong>ผลที่ยืนยันแล้วจะถูกล็อก</strong> ป้องกันการแก้โดยไม่ตั้งใจ หากกรอกตัวเลขผิดหรือกรอกผิดรอบ ให้แจ้ง <strong>ผู้ดูแล KPI</strong> เพื่อทำการแก้ไขหรือกด “ยกเลิกผล” (ระบบบังคับใส่เหตุผลและเก็บประวัติค่าเดิมไว้ตรวจสอบทุกครั้ง)</li>
                </ul>
                <div class="warn mb-0"><i class="fas fa-lock me-1"></i>ผู้ที่กรอกผลได้คือ <strong>ผู้รับผิดชอบที่ถูกมอบหมายในตัวชี้วัดนั้น</strong> หรือ <strong>ผู้ดูแล KPI</strong> เท่านั้น หากไม่เห็นตัวชี้วัดของตนเองในหน้า “งานของฉัน” ให้แจ้งผู้ดูแล KPI เพิ่มชื่อผู้รับผิดชอบในหน้าตั้งค่า</div>
            </div>
        </div>

        {{-- ==================== TAB 3: ผู้บริหาร / ทีมนำ / หน่วยงาน ==================== --}}
        <div class="tab-pane fade" id="kpi-manual-exec">

            <div class="manual-card">
                <h5><i class="fas fa-compass me-2"></i>1. หน้า “แผนยุทธศาสตร์ รพ.” (สำหรับศึกษาและฉายประชุมบริหาร)</h5>
                <ul>
                    <li><strong>แท็บ “ทิศทางองค์กร”:</strong> อ่านภาพรวม วิสัยทัศน์ เข็มมุ่ง 5 ปี เข็มมุ่งประจำปีงบ ค่านิยม <code>VALUE</code> สมรรถนะหลัก <code>Core Competency</code> พันธกิจ M1–M4 → ยุทธศาสตร์ S1–S4 → กลยุทธ์ และ Roadmap 5 ปี เหมาะสำหรับปฐมนิเทศและเตรียมรับรอง HA</li>
                    <li><strong>แท็บ “แผนผัง Mind Map”:</strong> แผนผังโต้ตอบได้ (คลิกกล่องเพื่อย่อ/ขยาย · ลากเพื่อเลื่อน · Scroll เพื่อซูม) สลับได้ 2 โหมด:
                        <ul>
                            <li><span class="ui-chip bg-primary text-white">โหมดศึกษาแผน</span> — แสดงโครงสร้างสะอาดตา ไม่มีตัวเลขรบกวน</li>
                            <li><span class="ui-chip border border-primary text-primary">โหมดแสดงผล KPI สด</span> — ติดไฟจราจร (เขียว/แดง/เหลือง) + คะแนน S1–S4 + คะแนนแผน <code>SP0.0.01</code> <strong>คลิกที่กล่อง KPI ใดก็ได้เพื่อเปิด Modal ดูกราฟและบทวิเคราะห์ทันที</strong> และกดปุ่ม <strong>เต็มจอ</strong> สำหรับเปิดฉายในที่ประชุมบริหารรายเดือน/รายไตรมาส</li>
                        </ul>
                    </li>
                </ul>
            </div>

            <div class="manual-card">
                <h5><i class="fas fa-hospital me-2"></i>2. หน้า “KPI องค์กร” (Executive Strategy Dashboard)</h5>
                <ol>
                    <li><strong>แถบวิสัยทัศน์ & เกจ <code>SP0.0.01</code>:</strong> แสดงคะแนนถ่วงน้ำหนักรวมจาก S1–S4 เทียบเกณฑ์ (เช่น ≥ 80%) พร้อมสัดส่วน KPI ที่ประเมินแล้ว ผ่าน/ไม่ผ่าน/ค้างส่ง</li>
                    <li><strong>แถวเข็มมุ่งประจำปี (★):</strong> แสดง KPI เข็มมุ่งปีนั้นเด่นด้านบนสุด พร้อมค่าจริงเทียบเป้า</li>
                    <li><strong>4 การ์ดยุทธศาสตร์ (S1–S4):</strong> แสดงน้ำหนัก คะแนน % และ Progress bar — <strong>คลิกที่การ์ดยุทธศาสตร์ใดก็ได้เพื่อ Drill-down</strong> ดูเฉพาะเป้าประสงค์ กลยุทธ์ และรายการ KPI ของยุทธศาสตร์นั้น</li>
                    <li><strong>กล่อง Early Warning (“ต้องเร่งติดตาม”):</strong> รวมเฉพาะ KPI เข็มมุ่งและยุทธศาสตร์ที่ไม่ผ่านเกณฑ์ ไม่ผ่านติดกัน ≥ 3 รอบ หรือค้างส่ง พร้อมข้อความ <strong>สาเหตุ/แนวทางแก้ไข</strong> จากผู้รับผิดชอบ</li>
                    <li><strong>สลับมุมมองได้ 3 แบบ:</strong> <code>ภาพรวมยุทธศาสตร์</code> · <code>ตารางรายเดือน</code> (ส่งออก <span class="ui-chip bg-success text-white">Excel</span> มีสีเขียว/แดงอัตโนมัติ) · <code>เทียบหลายปี (2570–2574)</code> เพื่อดูแนวโน้มคะแนนและผลรายตัวตลอดแผน 5 ปี</li>
                </ol>
                <div class="tip mb-0">
                    <i class="fas fa-calculator me-1"></i><strong>สูตรคะแนน <code>SP0.0.01</code>:</strong> คะแนนยุทธศาสตร์แต่ละด้านคูณน้ำหนัก (เช่น S1 25% · S2 25% · S3 20% · S4 30%) รวมกัน — รองรับ 2 โหมดที่ตั้งค่าได้ในแผนคือ <strong>ผ่าน=100% / ไม่ผ่าน=0%</strong> (ค่าเริ่มต้น) หรือ <strong>คิดตามสัดส่วนเทียบเป้า</strong> · ตัวชี้วัดที่ยังไม่ถึงรอบส่งจะไม่ถูกหักเป็น 0
                </div>
            </div>

            <div class="manual-card">
                <h5><i class="fas fa-users me-2"></i>3. หน้า “KPI ทีมนำ” และ “KPI หน่วยงาน”</h5>
                <ul>
                    <li><strong>หน้า KPI ทีมนำ:</strong> การ์ดแต่ละทีมแสดงจำนวน ผ่าน/ไม่ผ่าน/ค้างส่ง พร้อมป้ายยุทธศาสตร์ที่ทีมรับผิดชอบอยู่ (เช่น <code>S1</code>, <code>S3</code>) และจำนวนตัวชี้วัดเข็มมุ่ง ★</li>
                    <li><strong>ข้างในหน้าทีมนำ / หน่วยงาน:</strong>
                        <ul>
                            <li>กดกล่องสรุปสถานะ (ผ่าน / ไม่ผ่าน / ค้าง) เพื่อกรองรายการได้ทันที</li>
                            <li>ใช้ปุ่มกรอง <span class="ui-chip bg-primary text-white">ทั้งหมด</span> / <span class="ui-chip border text-dark">เชื่อมยุทธศาสตร์</span> / <span class="ui-chip border text-dark">★ เข็มมุ่ง</span> เพื่อดูเฉพาะตัวที่กระทบคะแนนองค์กร</li>
                            <li>สลับการจัดกลุ่ม <strong>ตามหมวด ↔ ตามยุทธศาสตร์</strong> เพื่อไล่ตรวจผลแยกตามเสายุทธศาสตร์ได้สะดวก</li>
                        </ul>
                    </li>
                    <li><strong>ดูรายละเอียดรายตัว (Modal):</strong> คลิกที่ชื่อหรือแถวของตัวชี้วัดใดก็ได้ ระบบจะเปิด Modal แสดงสายเชื่อมยุทธศาสตร์, ค่า Baseline, กราฟรายรอบ, แนวโน้มเทียบหลายปีงบ, นิยาม และประวัติการแก้ไข โดยไม่ต้องเปลี่ยนหน้า</li>
                </ul>
            </div>
        </div>

        {{-- ==================== TAB 4: ผู้ดูแล KPI (ตั้งค่า & ข้ามปีงบ) ==================== --}}
        <div class="tab-pane fade" id="kpi-manual-admin">

            <div class="manual-card">
                <h5><i class="fas fa-sliders-h me-2"></i>1. แท็บทั้งหมดในหน้า “ตั้งค่า Smart KPI”</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-manual mb-0">
                        <thead class="table-light"><tr><th style="width:170px">แท็บ</th><th>หน้าที่หลัก</th></tr></thead>
                        <tbody>
                            <tr><td><strong>ตัวชี้วัดประจำปี</strong></td><td>เพิ่ม/แก้ไข/คัดลอกเป็นตัวใหม่/ย้ายเจ้าของ/ยกเลิกใช้ KPI, นำเข้าชุดใหญ่จาก Excel, กำหนดผู้รับผิดชอบ, ตั้ง Baseline และคัดลอกตัวชี้วัดข้ามปีงบ</td></tr>
                            <tr><td><strong>แผนยุทธศาสตร์</strong></td><td>สร้าง/แก้ไขแผน 5 ปี (วิสัยทัศน์, ค่านิยม VALUE, Core Competency, Roadmap, สูตรคะแนน), ตั้งเข็มมุ่งรายปี, จัดการโครงสร้าง 4 ชั้น (พันธกิจ → ยุทธศาสตร์+น้ำหนัก/สี → เป้าประสงค์ → กลยุทธ์), ผูก KPI เข้ากลยุทธ์ และปุ่มนำเข้าโครงแผนตั้งต้น</td></tr>
                            <tr><td><strong>รายชื่อทีมนำ</strong></td><td>เพิ่ม/แก้ไขทีมนำของโรงพยาบาล (เช่น PCT, IC, RM, ENV, IM, HRD, การเงิน)</td></tr>
                            <tr><td><strong>รายชื่อหน่วยงาน</strong></td><td>ดึงหน่วยงานจาก Backoffice (<code>hrd_department_sub_sub</code>) หรือเพิ่มหน่วยงานเอง</td></tr>
                            <tr><td><strong>หมวด</strong></td><td>จัดหมวดหมู่ตัวชี้วัดสำหรับจัดกลุ่มในหน้าทีมนำ/หน่วยงาน</td></tr>
                            <tr><td><strong>ติดตามการส่ง</strong></td><td>ดูรายการค้างส่งทั้งหมดในปีงบนั้น พร้อมปุ่มกดส่งแจ้งเตือน <strong>MOPH Alert</strong> ทั้งแบบรวมทุกคนและรายตัวชี้วัด</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="manual-card">
                <h5><i class="fas fa-link me-2"></i>2. แนวทางปฏิบัติที่ดีในการผูก KPI และการขึ้นปีงบใหม่</h5>
                <ol>
                    <li><strong>ผูกตัวชี้วัดที่มีอยู่แล้ว ไม่สร้างซ้ำ:</strong> หากตัวชี้วัดยุทธศาสตร์เป็นตัวเดียวกับของทีมนำ/หน่วยงาน (เช่น 11 ตัวของ PCT) ให้กด <span class="ui-chip border border-success text-success"><i class="fas fa-link"></i> ผูก KPI</span> ใต้กลยุทธ์แล้วเลือกตัวชี้วัดเดิม หรือเลือกกลยุทธ์ในหน้าต่างแก้ไขตัวชี้วัดได้เลย ระบบจะรันรหัส <code>SPx.x.xx</code> และเปิด “แสดงในหน้า KPI องค์กร” ให้อัตโนมัติ</li>
                    <li><strong>ตั้งค่าตัวชี้วัดพิเศษ (EBITDA, CMI, Risk Score, เกรด TPS, Smart Hospital):</strong> ในหน้าต่างเพิ่ม/แก้ไขตัวชี้วัด เลือกวิธีคิดเป็น <strong>ค่าตัวเลข / ดัชนี / ระดับ</strong> แล้วกดเปิดส่วน <em>“ตั้งค่าหน่วย การสรุปสะสม และเกรด/ระดับเพิ่มเติม”</em> เพื่อกำหนดหน่วย, เลือกสรุปสะสมแบบ <strong>ค่าล่าสุด</strong>, เปิดค่าติดลบ หรือกำหนดป้ายระดับ (เช่น <code>1=ระดับเงิน</code>, <code>2=ระดับทอง</code>, <code>3=ระดับเพชร</code>)</li>
                    <li><strong>การขึ้นปีงบประมาณใหม่ (เช่น 2570 → 2571):</strong>
                        <ul>
                            <li>เปลี่ยนปีงบด้านขวาบนเป็นปีใหม่ (เช่น <code>2571</code>) → กดปุ่ม <span class="ui-chip border text-dark">คัดลอกจากปีก่อน</span></li>
                            <li>ระบบจะคัดลอกตัวชี้วัดที่ยังใช้งานอยู่ + ผู้รับผิดชอบ + <strong>สายเชื่อมกลยุทธ์และรหัส SP</strong> มาให้ครบโดยไม่คัดลอกผลรายเดือน</li>
                            <li>จากนั้นเข้ามาปรับเฉพาะ <strong>เข็มมุ่งปีใหม่</strong> (แท็บแผนยุทธศาสตร์) และขยับ <strong>ค่าเป้าหมาย</strong> บางตัวที่เปลี่ยน — โดยข้อมูลและคะแนนปีเก่า (2570) จะไม่ถูกเปลี่ยนแปลง</li>
                        </ul>
                    </li>
                    <li><strong>เมื่อครบแผน 5 ปี (เช่น ขึ้นแผน 2575–2579):</strong> กด <span class="ui-chip bg-primary text-white"><i class="fas fa-plus"></i> สร้างแผน 5 ปีใหม่</span> ในแท็บแผนยุทธศาสตร์ แผนเดิม 2570–2574 จะยังเก็บไว้ให้ย้อนดูและเปรียบเทียบได้ตลอดเวลา</li>
                </ol>
                <div class="tip mb-0"><i class="fas fa-shield-halved me-1"></i><strong>การกำหนดสิทธิ์ผู้ดูแล KPI:</strong> ไปที่เมนูผู้ดูแลระบบ → จัดการผู้ใช้งานและสิทธิ์ → ติ๊กสิทธิ์ เพิ่ม/แก้ไข/ลบ ที่เมนูย่อย <strong>ตั้งค่า (kpi.settings)</strong> ให้ทีมแผน/ทีมคุณภาพ (เมนูอื่นของ Smart KPI เปิดให้เจ้าหน้าที่ทุกคนอัตโนมัติอยู่แล้ว)</div>
            </div>
        </div>

    </div>
</div>
@endsection
