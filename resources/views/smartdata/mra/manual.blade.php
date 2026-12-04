@extends('layouts.module')

@section('title', 'SmartData | คู่มือการใช้งานระบบ Audit เวชระเบียน')

@push('styles')
<style>
    .mra-header { background:#fff; border-radius:16px; padding:.95rem 1.25rem; box-shadow:0 4px 16px rgba(15,23,42,.04); border:1px solid #edf2f7; margin-bottom:1rem; }
    .mra-icon { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.3rem; background:var(--module-gradient, #e11d48); }
    .manual-card { background:#fff; border:none; border-radius:16px; box-shadow:0 4px 16px rgba(15,23,42,.05); padding:1.25rem 1.4rem; margin-bottom:1rem; scroll-margin-top:80px; }
    .manual-card h5 { font-weight:700; color:#be123c; margin-bottom:.9rem; }
    .manual-card h6 { font-weight:700; margin-top:1rem; }
    .manual-card p, .manual-card li { font-size:.92rem; line-height:1.7; }
    .manual-toc { position:sticky; top:80px; }
    .manual-toc .list-group-item { border:none; border-radius:10px !important; font-size:.88rem; padding:.45rem .75rem; color:#475569; }
    .manual-toc .list-group-item:hover { background:#fff1f2; color:#be123c; }
    .step-flow { display:flex; flex-wrap:wrap; gap:.6rem; align-items:stretch; }
    .step-flow .step { flex:1 1 170px; background:#fff1f2; border-radius:12px; padding:.75rem .9rem; font-size:.88rem; position:relative; }
    .step-flow .step .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:#e11d48; color:#fff; font-weight:700; align-items:center; justify-content:center; margin-right:.35rem; font-size:.8rem; }
    .ui-chip { display:inline-block; padding:.1rem .5rem; border-radius:6px; font-size:.8rem; font-weight:600; white-space:nowrap; }
    .table-manual td, .table-manual th { font-size:.88rem; vertical-align:middle; }
    .tip { background:#f0f9ff; border-left:4px solid #0ea5e9; border-radius:8px; padding:.6rem .9rem; font-size:.88rem; margin:.75rem 0; }
    .warn { background:#fff7ed; border-left:4px solid #f97316; border-radius:8px; padding:.6rem .9rem; font-size:.88rem; margin:.75rem 0; }
    @media (max-width: 991.98px) { .manual-toc { position:static; } }
</style>
@endpush

@section('content')
<div class="container-fluid py-3">

    <div class="mra-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="mra-icon"><i class="fa-solid fa-book-open"></i></div>
            <div>
                <h5 class="mb-0 fw-bold">คู่มือการใช้งานระบบ Audit เวชระเบียน</h5>
                <small class="text-muted">ขั้นตอนการตรวจประเมินเวชระเบียนผู้ป่วยใน (IPD) ตั้งแต่เลือกเคสจนถึงติดตามการแก้ไข</small>
            </div>
        </div>
        @if (Route::has('mra.ipd'))
            <a href="{{ route('mra.ipd') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-bed-pulse me-1"></i>ไปหน้า Audit ผู้ป่วยใน</a>
        @endif
    </div>

    <div class="row g-3">
        {{-- สารบัญ --}}
        <div class="col-lg-3">
            <div class="manual-card manual-toc p-2">
                <div class="small fw-bold text-muted px-2 pt-1 pb-2">สารบัญ</div>
                <div class="list-group list-group-flush">
                    <a href="#m-overview" class="list-group-item list-group-item-action">1. ภาพรวมขั้นตอน</a>
                    <a href="#m-list" class="list-group-item list-group-item-action">2. หน้ารายการ Audit</a>
                    <a href="#m-select" class="list-group-item list-group-item-action">3. สุ่ม / ค้นหาเคส</a>
                    <a href="#m-form" class="list-group-item list-group-item-action">4. แบบประเมิน</a>
                    <a href="#m-partA" class="list-group-item list-group-item-action">5. ส่วน A — ความสมบูรณ์ (MRA)</a>
                    <a href="#m-partB" class="list-group-item list-group-item-action">6. ส่วน B — Coding Audit</a>
                    <a href="#m-return" class="list-group-item list-group-item-action">7. ส่งคืนแก้ไขและติดตามผล</a>
                    <a href="#m-score" class="list-group-item list-group-item-action">8. การคิดคะแนน</a>
                    <a href="#m-faq" class="list-group-item list-group-item-action">9. สิทธิ์การใช้งานและคำถามที่พบบ่อย</a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">

            {{-- 1 --}}
            <div class="manual-card" id="m-overview">
                <h5><i class="fa-solid fa-route me-2"></i>1. ภาพรวมขั้นตอน</h5>
                <p>ระบบดึงข้อมูลเคสจาก HOSxP มาแสดงเพื่อใช้ประกอบการตรวจเท่านั้น <strong>ระบบไม่แก้ไขข้อมูลใน HOSxP</strong> ผลการตรวจทั้งหมดบันทึกไว้ใน SmartData หากพบข้อบกพร่อง หน้างานต้องเข้าไปแก้ไขใน HOSxP เอง</p>
                <div class="step-flow">
                    <div class="step"><span class="num">1</span><strong>เลือกเคส</strong><br>สุ่มหรือค้นหาเคสที่จำหน่ายแล้วจาก HOSxP</div>
                    <div class="step"><span class="num">2</span><strong>ประเมิน</strong><br>ส่วน A (12 เรื่องตามคู่มือ สปสช. 2563), ส่วน B (รหัสโรค/หัตถการ) และ Overall finding</div>
                    <div class="step"><span class="num">3</span><strong>บันทึก</strong><br>ระบบคำนวณร้อยละให้อัตโนมัติ</div>
                    <div class="step"><span class="num">4</span><strong>ส่งคืน</strong><br>ถ้ามีข้อบกพร่อง ส่งคืนหน้างานพร้อมข้อความแจ้งแก้ไข</div>
                    <div class="step"><span class="num">5</span><strong>ติดตาม</strong><br>เมื่อหน้างานแก้ไขใน HOSxP แล้ว กด "แก้ไขแล้ว"</div>
                </div>
            </div>

            {{-- 2 --}}
            <div class="manual-card" id="m-list">
                <h5><i class="fa-solid fa-table-list me-2"></i>2. หน้ารายการ Audit ผู้ป่วยใน</h5>
                <p>เมนู <strong>Audit ผู้ป่วยใน (IPD)</strong> ทางซ้ายมือ ประกอบด้วย</p>
                <ul>
                    <li><strong>ตัวกรองวันที่ตรวจ</strong> (มุมขวาบน) — เลือกปีงบประมาณ หรือกำหนดช่วงวันที่เอง แล้วกด <span class="ui-chip bg-primary text-white"><i class="fas fa-search"></i> ค้นหา</span> การ์ดสรุปและแท็บ "เคสที่ตรวจแล้ว" จะแสดงตามช่วงนี้</li>
                    <li><strong>การ์ดสรุป 4 ใบ</strong>
                        <ul>
                            <li><em>จำนวนเคสที่ตรวจ</em> — จำนวนเคสที่ตรวจในช่วงวันที่ที่เลือก</li>
                            <li><em>ความสมบูรณ์เฉลี่ย (MRA)</em> — ค่าเฉลี่ยร้อยละของส่วน A</li>
                            <li><em>รหัสโรค/หัตถการถูกต้องเฉลี่ย</em> — ค่าเฉลี่ยร้อยละของส่วน B</li>
                            <li><em>รอแก้ไข (ส่งคืนหน้างาน)</em> — จำนวนเคสที่ส่งคืนแล้วแต่ยังไม่ได้กด "แก้ไขแล้ว" (นับทุกช่วงเวลา)</li>
                        </ul>
                    </li>
                    <li><strong>เรื่องที่ไม่ผ่านบ่อย (Top 5)</strong> — แสดงเมื่อมีผลการตรวจแล้ว เรียงตามสัดส่วนข้อที่ "ไม่ผ่าน" หรือ "ไม่มี" ใช้ดูว่าควรพัฒนาเรื่องใดก่อน</li>
                    <li><strong>แท็บ 3 แท็บ</strong>
                        <table class="table table-sm table-bordered table-manual mt-2">
                            <tbody>
                                <tr><th style="width:180px"><i class="fa-solid fa-clipboard-check me-1"></i>เคสที่ตรวจแล้ว</th><td>รายการผลการตรวจในช่วงวันที่ที่เลือก กด <i class="fa-solid fa-pen text-primary"></i> เพื่อเปิดแก้ไข กด <i class="fa-solid fa-trash text-danger"></i> เพื่อลบ และกดปุ่ม <span class="ui-chip bg-success text-white">Excel</span> เพื่อส่งออกข้อมูล</td></tr>
                                <tr><th><i class="fa-solid fa-shuffle me-1"></i>สุ่ม / ค้นหาเคส</th><td>ใช้เลือกเคสใหม่จาก HOSxP เพื่อตรวจ (ดูหัวข้อที่ 3)</td></tr>
                                <tr><th><i class="fa-solid fa-rotate-left me-1"></i>รอแก้ไข</th><td>เคสที่ส่งคืนหน้างานแล้วและยังรอการแก้ไข (ดูหัวข้อที่ 7)</td></tr>
                            </tbody>
                        </table>
                    </li>
                </ul>
            </div>

            {{-- 3 --}}
            <div class="manual-card" id="m-select">
                <h5><i class="fa-solid fa-shuffle me-2"></i>3. สุ่ม / ค้นหาเคส</h5>
                <ol>
                    <li>เปิดแท็บ <strong>สุ่ม / ค้นหาเคส</strong></li>
                    <li>กำหนด <strong>วันที่จำหน่าย (ตั้งแต่ – ถึง)</strong> และเลือก <strong>วอร์ด</strong> ถ้าต้องการ</li>
                    <li>เลือกวิธีหาเคสอย่างใดอย่างหนึ่ง
                        <ul>
                            <li><span class="ui-chip bg-primary text-white"><i class="fa-solid fa-magnifying-glass"></i> ค้นหา</span> — แสดงเคสทั้งหมดตามเงื่อนไข ถ้าต้องการเคสเจาะจง ให้พิมพ์ <strong>AN หรือ HN</strong> ในช่องค้นหา</li>
                            <li><span class="ui-chip bg-warning text-dark"><i class="fa-solid fa-shuffle"></i> สุ่มเคส (ยังไม่ตรวจ)</span> — ระบุจำนวนเคสที่ต้องการในช่องตัวเลข (1–200 เคส ค่าเริ่มต้น 10) ระบบจะสุ่มเฉพาะเคสที่ยังไม่เคยตรวจ</li>
                        </ul>
                    </li>
                    <li>ในผลลัพธ์ กด <span class="ui-chip bg-primary text-white"><i class="fa-solid fa-clipboard-list"></i> ประเมิน</span> เพื่อเริ่มตรวจเคสนั้น ถ้าเคสเคยตรวจแล้วจะแสดงปุ่ม <span class="ui-chip border border-success text-success"><i class="fa-solid fa-check"></i> ตรวจแล้ว</span> แทน และเมื่อกดจะเปิดผลเดิมขึ้นมาแก้ไข</li>
                </ol>
                <div class="tip"><i class="fa-solid fa-lightbulb me-1"></i>สุ่มเคสแยกทีละวอร์ดได้ เพื่อให้จำนวนเคสที่ตรวจกระจายครบทุกวอร์ด</div>
            </div>

            {{-- 4 --}}
            <div class="manual-card" id="m-form">
                <h5><i class="fa-solid fa-file-medical me-2"></i>4. แบบประเมิน</h5>
                <p>แบบประเมินแบ่งเป็น 4 ส่วน และมี<strong>กล่องคะแนนสด</strong>ทางขวามือ (บนมือถือจะอยู่ด้านล่าง) ซึ่งคำนวณคะแนนให้ทันทีที่เลือกผล</p>
                <h6>4.1 ข้อมูลเคสจาก HOSxP (อ่านอย่างเดียว)</h6>
                <p>แสดงชื่อผู้ป่วย/HN, วอร์ด, วันที่ Admit–D/C, LOS, แพทย์ผู้จำหน่าย, สิทธิ, DRG/AdjRW และรหัสโรค (<span class="badge bg-primary">PDX</span> <span class="badge bg-secondary">SDX</span> <span class="badge bg-dark">ICD-9</span>) วางเมาส์บนรหัสเพื่อดูชื่อโรคหรือหัตถการ</p>
                <h6>4.2 Pre-check อัตโนมัติ</h6>
                <p>ระบบตรวจข้อมูลเบื้องต้นจาก HOSxP ให้ก่อนเริ่มประเมิน</p>
                <ul>
                    <li><i class="fa-solid fa-circle-check text-success"></i> ผ่าน / <i class="fa-solid fa-circle-xmark text-danger"></i> ไม่ผ่าน : แพทย์สรุปชาร์ตแล้ว, มีรหัส Principal diagnosis, มีบันทึกทางการพยาบาล, HOSxP Audit ผ่านแล้ว</li>
                    <li><i class="fa-solid fa-circle-info text-info"></i> ข้อมูลประกอบ : จำนวนรหัสหัตถการ ICD-9 ถ้ามีหัตถการ ควรประเมินเรื่อง Operative note และ Anesthetic record ด้วย</li>
                </ul>
                <div class="warn"><i class="fa-solid fa-triangle-exclamation me-1"></i>Pre-check ใช้ช่วยคัดกรองเท่านั้น ผู้ตรวจยังต้องอ่านเวชระเบียนจริงและให้ผลเองทุกข้อ</div>
                <h6>4.3 ส่วน A, ส่วน B และ Overall finding</h6>
                <p>ดูรายละเอียดในหัวข้อที่ 5 และ 6</p>
                <h6>4.4 สรุปผลและบันทึก</h6>
                <ul>
                    <li>พิมพ์ <strong>หมายเหตุผู้ตรวจ</strong> ได้ถ้าต้องการ</li>
                    <li>ถ้าต้องส่งคืนหน้างาน ให้เปิดสวิตช์ <strong class="text-danger">ส่งคืนหน้างานเพื่อแก้ไขใน HOSxP</strong> (ดูหัวข้อที่ 7)</li>
                    <li>กด <span class="ui-chip bg-primary text-white"><i class="fa-solid fa-floppy-disk"></i> บันทึกผล Audit</span> ระบบจะไม่ยอมบันทึกในกรณีต่อไปนี้
                        <ul>
                            <li>ยังไม่เลือกสถานะเอกสารของบางเรื่อง หรือยังให้ผลไม่ครบทุกข้อ (ระบบจะแสดงรายการที่ขาด)</li>
                            <li>ระบุ NA ในข้อที่คู่มือไม่อนุญาต หรือ Physical exam ข้อ 4 เป็น NA แต่ข้อ 3 ไม่ผ่าน</li>
                            <li>คะแนนเต็มรวมต่ำกว่า 56 คะแนน</li>
                            <li>ยังไม่ได้เลือก Overall finding (หรือเลือก "มีปัญหา" แต่ไม่ได้ระบุปัญหา)</li>
                            <li>ในส่วน B ยังไม่ได้เลือกผลบางแถว</li>
                            <li>เปิดสวิตช์ส่งคืนแล้ว แต่ไม่ได้ระบุผู้รับหรือข้อความแจ้งแก้ไข</li>
                        </ul>
                    </li>
                </ul>
            </div>

            {{-- 5 --}}
            <div class="manual-card" id="m-partA">
                <h5><i class="fa-solid fa-list-check me-2"></i>5. ส่วน A — ความสมบูรณ์การบันทึกเวชระเบียน (MRA)</h5>
                <p>เกณฑ์ทั้งหมดเป็นไปตาม <strong>คู่มือการตรวจประเมินคุณภาพการบันทึกเวชระเบียน (Medical Record Audit Guideline) สปสช. ปี 2563</strong> แบบตรวจ Medical Record Audit Form (IPD) มี 12 เรื่อง (Content) กดที่ชื่อเรื่องเพื่อเปิดประเมิน</p>

                <h6>5.1 เลือกสถานะเอกสารของแต่ละเรื่องก่อน</h6>
                <table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:130px">สถานะ</th><th>ใช้เมื่อ</th><th style="width:200px">คะแนน</th></tr></thead>
                    <tbody>
                        <tr><td><span class="ui-chip border border-primary text-primary">ประเมินรายข้อ</span></td><td>มีเอกสารและมีการบันทึก ให้ประเมินทีละข้อ</td><td>ตามผลรายข้อ</td></tr>
                        <tr><td><span class="ui-chip border border-secondary text-secondary">NA</span></td><td>ไม่มีการให้บริการนั้น จึงไม่จำเป็นต้องมีเอกสาร ใช้ได้เฉพาะเรื่องที่ 7–11</td><td>ไม่นำมาคิดคะแนน</td></tr>
                        <tr><td><span class="ui-chip border border-warning text-warning">Missing</span></td><td>ควรมีเอกสาร แต่ไม่มีเอกสารให้ตรวจ (เวชระเบียนไม่ครบหรือหายไป)</td><td>0 ทั้งเรื่อง แต่<strong>นับคะแนนเต็ม</strong></td></tr>
                        <tr><td><span class="ui-chip border border-danger text-danger">No</span></td><td>มีเอกสาร แต่ไม่มีการบันทึก หรือเอกสารนั้นใช้ประเมินไม่ได้ตามคู่มือ (เช่น สรุปโดยผู้ไม่มีใบอนุญาตฯ และไม่มีแพทย์ลงนามรับรอง)</td><td>0 ทั้งเรื่อง แต่<strong>นับคะแนนเต็ม</strong></td></tr>
                    </tbody>
                </table>
                <p>เปิด <span class="ui-chip text-primary"><i class="fa-solid fa-file-circle-question"></i> เอกสารที่ใช้ประเมิน / กรณีระบุ No</span> ในแต่ละเรื่อง เพื่อดูว่าต้องใช้เอกสารใด และกรณีใดต้องระบุ No ตามคู่มือ</p>

                <h6>5.2 ประเมินรายข้อ</h6>
                <ul>
                    <li><span class="ui-chip border border-success text-success">✓ ผ่าน</span> = 1 คะแนน · <span class="ui-chip border border-danger text-danger">✗ ไม่ผ่าน</span> = 0 คะแนน</li>
                    <li><span class="ui-chip border border-secondary text-secondary">NA</span> แสดงเฉพาะข้อที่คู่มือระบุให้ NA ได้ ได้แก่
                        <ul>
                            <li>Discharge summary: Diagnosis, Operation ข้อ 2 (ไม่มีโรคร่วม โรคแทรก สาเหตุการบาดเจ็บ), ข้อ 3–4 (ไม่มีหัตถการ/ผ่าตัด), ข้อ 7 (ผู้ป่วยไม่เสียชีวิต)</li>
                            <li>Physical exam ข้อ 4 (ไม่พบความผิดปกติที่ต้องวาดรูป) — <strong>ต้องผ่านเกณฑ์ข้อ 3 ก่อน</strong></li>
                            <li>Anesthetic record ข้อ 7 (on endotracheal tube แล้วส่งต่อตึกผู้ป่วย)</li>
                            <li>Labour record ข้อ 3 (elective caesarean section)</li>
                        </ul>
                    </li>
                    <li>ใต้ข้อความเกณฑ์มีคำอธิบายและข้อยกเว้นจากคู่มือ (<i class="fa-solid fa-circle-info"></i>) ให้อ่านประกอบทุกครั้ง</li>
                    <li>ปุ่ม <span class="ui-chip border border-success text-success">ผ่านทุกข้อ</span> ให้ผล "ผ่าน" ทุกข้อในเรื่องนั้น แล้วค่อยแก้เฉพาะข้อที่ไม่ผ่าน</li>
                </ul>

                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="mt-0"><span class="badge bg-danger me-1">บังคับ</span>ประเมินทุกราย (7 เรื่อง)</h6>
                        <ul class="mb-0">
                            <li>1. Discharge summary: Diagnosis, Operation (9 ข้อ)</li>
                            <li>2. Discharge summary: Others (<strong>7 ข้อ</strong>)</li>
                            <li>3. Informed consent</li>
                            <li>4. History</li>
                            <li>5. Physical exam</li>
                            <li>6. Progress note (รวม Doctor's order)</li>
                            <li>12. Nurses' note</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mt-0">ประเมินเมื่อมีการให้บริการ (5 เรื่อง)</h6>
                        <ul class="mb-0">
                            <li>7. Consultation record</li>
                            <li>8. Anesthetic record</li>
                            <li>9. Operative note</li>
                            <li>10. Labour record</li>
                            <li>11. Rehabilitation record</li>
                        </ul>
                    </div>
                </div>

                <h6>5.3 การหักคะแนน Nurses' note</h6>
                <p>ถ้าบันทึกการพยาบาล<strong>ไม่ต่อเนื่องทุกวันและทุกเวร</strong> ให้ติ๊ก <span class="ui-chip text-danger">บันทึกไม่ต่อเนื่องทุกวันและทุกเวร (หัก 1 คะแนน)</span> ระบบจะหัก 1 คะแนนจากคะแนนที่ได้ของเรื่องนี้</p>

                <h6>5.4 ประเมินในภาพรวม (Overall finding)</h6>
                <ul>
                    <li>ติ๊กได้ถ้าพบ: การจัดเรียงเวชระเบียนไม่เป็นไปตามมาตรฐาน / เอกสารบางแผ่นไม่มีชื่อผู้รับบริการ HN AN</li>
                    <li>ต้องเลือกผลการทบทวน 1 ข้อ: Documentation inadequate for meaningful review (ข้อมูลไม่เพียงพอสำหรับการทบทวน) / No significant medical record issue identified (ไม่มีปัญหาสำคัญ) / Certain issues in question specify (มีปัญหาที่ต้องค้นต่อ — ต้องระบุปัญหา)</li>
                </ul>
                <div class="warn"><i class="fa-solid fa-triangle-exclamation me-1"></i>เอกสารที่ไม่มีชื่อ-สกุล อายุ HN AN ของผู้ป่วยครบถ้วน ถือว่าไม่ใช่ข้อมูลของผู้ป่วยรายนั้น และไม่นำมาใช้ประเมิน</div>
            </div>

            {{-- 6 --}}
            <div class="manual-card" id="m-partB">
                <h5><i class="fa-solid fa-barcode me-2"></i>6. ส่วน B — Coding Audit (ความถูกต้องการให้รหัส)</h5>
                <p>ระบบดึงรหัสเดิมจาก HOSxP มาใส่ตารางให้ (PDX / SDX / ICD-9) ให้ตรวจทีละรหัสแล้วเลือกผล</p>
                <table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:140px">ผล</th><th>ความหมาย</th></tr></thead>
                    <tbody>
                        <tr><td>ถูกต้อง</td><td>รหัสเดิมถูกต้อง</td></tr>
                        <tr><td>ผิดรหัส</td><td>ลงรหัสผิด ให้ใส่รหัสที่ถูกต้องในช่อง "รหัสที่ควรเป็น"</td></tr>
                        <tr><td>ขาด (Under)</td><td>มีรหัสที่ควรลงแต่ไม่ได้ลง ให้กด <span class="ui-chip border border-info text-info"><i class="fa-solid fa-plus"></i> เพิ่มรหัส</span> เพื่อเพิ่มแถวใหม่ (ระบบตั้งผลเป็น "ขาด" ให้) แล้วใส่รหัสที่ควรเป็น</td></tr>
                        <tr><td>เกิน (Over)</td><td>ลงรหัสเกินโดยไม่มีหลักฐานในเวชระเบียน</td></tr>
                    </tbody>
                </table>
                <ul>
                    <li>ลบแถวที่ไม่ต้องการได้ด้วยปุ่ม <i class="fa-solid fa-xmark text-danger"></i></li>
                    <li>ถ้าประเมินได้ ให้ใส่ <strong>AdjRW หลังแก้</strong> เพื่อดูผลกระทบต่อการเบิกจ่ายเทียบกับ AdjRW เดิม</li>
                </ul>
            </div>

            {{-- 7 --}}
            <div class="manual-card" id="m-return">
                <h5><i class="fa-solid fa-rotate-left me-2"></i>7. ส่งคืนแก้ไขและติดตามผล</h5>
                <h6 class="mt-0">7.1 ส่งคืนจากแบบประเมิน</h6>
                <ol>
                    <li>เปิดสวิตช์ <strong class="text-danger">ส่งคืนหน้างานเพื่อแก้ไขใน HOSxP</strong></li>
                    <li><strong>ส่งคืนให้</strong> — ระบบใส่ชื่อแพทย์ผู้จำหน่ายไว้ให้ก่อน คลิกในช่องเพื่อค้นหาเจ้าหน้าที่ รพ. หรือพิมพ์ชื่อวอร์ดหรือทีมเองได้</li>
                    <li><strong>ข้อความแจ้งแก้ไข</strong> — กด <span class="ui-chip text-primary"><i class="fa-solid fa-wand-magic-sparkles"></i> สร้างข้อความจากข้อที่ไม่ผ่าน</span> ระบบจะรวบรวมเรื่องที่เป็น Missing / No, ข้อที่ "ไม่ผ่าน", การหักคะแนน และรหัสที่ผิด ขาด หรือเกิน มาให้ แล้วจึงแก้ข้อความเพิ่มได้</li>
                    <li>กดบันทึก เคสจะไปแสดงในแท็บ <strong>รอแก้ไข</strong></li>
                </ol>
                <h6>7.2 ติดตามในแท็บ "รอแก้ไข"</h6>
                <ul>
                    <li><i class="fa-regular fa-copy"></i> <strong>คัดลอกข้อความ</strong> — คัดลอกข้อความแจ้งแก้ไขพร้อม AN/HN/วอร์ด เพื่อนำไปส่งทางไลน์หรือช่องทางอื่น</li>
                    <li><span class="ui-chip bg-success text-white">Excel</span> — ส่งออกรายการรอแก้ไขทั้งหมด แล้วใช้ตัวกรองในตารางเพื่อแยกตามวอร์ดหรือแพทย์</li>
                    <li><span class="ui-chip bg-success text-white"><i class="fa-solid fa-check"></i> แก้ไขแล้ว</span> — กดเมื่อหน้างานแก้ไขใน HOSxP เสร็จแล้ว เคสจะออกจากแท็บนี้ และมีสถานะเป็น "แก้ไขแล้ว"</li>
                </ul>
                <div class="tip"><i class="fa-solid fa-lightbulb me-1"></i>ถ้าส่งคืนผิดเคส ให้เปิดแบบประเมินแล้วปิดสวิตช์ส่งคืนก่อนบันทึก ระบบจะยกเลิกการส่งคืนให้</div>
            </div>

            {{-- 8 --}}
            <div class="manual-card" id="m-score">
                <h5><i class="fa-solid fa-calculator me-2"></i>8. การคิดคะแนน</h5>
                <ul>
                    <li><strong>คะแนนเต็ม (Full score)</strong> = ผลรวมคะแนนสูงสุดของทุกเรื่องที่ควรมีการบันทึก ไม่นับเรื่องที่เป็น NA และข้อที่เป็น NA
                        <ul>
                            <li>เรื่องที่เป็น Missing หรือ No ยังนับคะแนนเต็มของเรื่องนั้น</li>
                            <li>ตามคู่มือ คะแนนเต็มต้อง<strong>ไม่น้อยกว่า 56 คะแนน</strong> (7 เรื่องบังคับ หักข้อที่ NA ได้แล้ว) และสูงสุด 106 คะแนน</li>
                        </ul>
                    </li>
                    <li><strong>คะแนนที่ได้ (Sum score)</strong> = ผลรวมข้อที่ผ่าน ลบคะแนนที่หัก (Nurses' note) — Missing / No ได้ 0</li>
                    <li><strong>ความสมบูรณ์ (MRA %)</strong> = Sum score ÷ Full score × 100</li>
                    <li><strong>รหัสถูกต้อง (Coding %)</strong> = จำนวนรหัสที่ "ถูกต้อง" ÷ จำนวนแถวทั้งหมด × 100 (นับรวมแถวที่เพิ่มเป็น "ขาด" ด้วย)</li>
                    <li>ระบบคำนวณคะแนนที่เซิร์ฟเวอร์ทุกครั้งที่บันทึก คะแนนในกล่องคะแนนสดเป็นเพียงค่าแสดงระหว่างประเมิน</li>
                    <li><strong>เรื่องที่ไม่ผ่านบ่อย (Top 5)</strong> ในหน้ารายการ คิดจากคะแนนที่เสียไป (รวม Missing / No และการหักคะแนน) ÷ คะแนนเต็มของเรื่องนั้น</li>
                </ul>
                <p class="mb-1">สีของป้ายร้อยละในหน้ารายการ</p>
                <span class="badge bg-success me-1">≥ 80%</span>
                <span class="badge bg-warning text-dark me-1">60 – 79.99%</span>
                <span class="badge bg-danger">&lt; 60%</span>
            </div>

            {{-- 9 --}}
            <div class="manual-card" id="m-faq">
                <h5><i class="fa-solid fa-circle-question me-2"></i>9. สิทธิ์การใช้งานและคำถามที่พบบ่อย</h5>
                <table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:140px">สิทธิ์</th><th>ทำได้</th></tr></thead>
                    <tbody>
                        <tr><td>ดู (View)</td><td>ดูหน้ารายการ, สุ่ม/ค้นหาเคส, เปิดแบบประเมิน</td></tr>
                        <tr><td>เพิ่ม (Create)</td><td>บันทึกผลการตรวจเคสใหม่</td></tr>
                        <tr><td>แก้ไข (Edit)</td><td>แก้ไขผลเดิม และกด "แก้ไขแล้ว"</td></tr>
                        <tr><td>ลบ (Delete)</td><td>ลบผลการตรวจ</td></tr>
                    </tbody>
                </table>
                <p class="small text-muted">ถ้ากดแล้วขึ้นข้อความว่าไม่มีสิทธิ์ ให้ติดต่อผู้ดูแลระบบเพื่อขอสิทธิ์</p>

                <h6>คำถามที่พบบ่อย</h6>
                <dl>
                    <dt>เปิดเคสที่เคยตรวจแล้วจะเกิดอะไรขึ้น?</dt>
                    <dd>ระบบเปิดผลเดิมขึ้นมาให้แก้ไข (มีป้าย "แก้ไขผลเดิม" ด้านบน) ไม่สร้างผลการตรวจซ้ำ</dd>
                    <dt>แก้ข้อมูลใน HOSxP แล้ว ทำไมหน้ารายการยังแสดงข้อมูลเดิม?</dt>
                    <dd>หน้ารายการแสดงข้อมูลเคส ณ วันที่บันทึกผล ส่วนแบบประเมินจะดึงข้อมูลล่าสุดจาก HOSxP ทุกครั้งที่เปิด</dd>
                    <dt>ค้นหาหรือสุ่มแล้วขึ้น "ไม่สามารถดึงข้อมูลจาก HOSxP ได้"</dt>
                    <dd>การเชื่อมต่อฐาน HOSxP มีปัญหา ให้ลองใหม่อีกครั้ง ถ้ายังไม่ได้ให้แจ้งผู้ดูแลระบบ</dd>
                    <dt>เคสที่ส่งคืนแล้วแก้ไขแล้ว ต้องตรวจซ้ำไหม?</dt>
                    <dd>เปิดแบบประเมินเพื่อตรวจซ้ำและบันทึกผลใหม่ได้ ส่วนการเก็บผลก่อนและหลังแก้ไข (Pre/Post Audit) แยกกันจะเปิดใช้ในเวอร์ชันถัดไป</dd>
                </dl>
            </div>

        </div>
    </div>
</div>
@endsection
