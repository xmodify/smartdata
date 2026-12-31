@extends('layouts.module')

@section('title', 'SmartData | คู่มือการใช้งานระบบ Audit เวชระเบียน')

@push('styles')
<style>
    .mra-header { background:#fff; border-radius:16px; padding:.95rem 1.25rem; box-shadow:0 4px 16px rgba(15,23,42,.04); border:1px solid #edf2f7; margin-bottom:1rem; }
    .mra-icon { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.3rem; background:var(--module-gradient, #e11d48); }
    .manual-card { background:#fff; border:none; border-radius:16px; box-shadow:0 4px 16px rgba(15,23,42,.05); padding:1.25rem 1.4rem; margin-bottom:1rem; }
    .manual-card h5 { font-weight:700; color:#be123c; margin-bottom:.85rem; }
    .manual-card h6 { font-weight:700; margin-top:1rem; }
    .manual-card p, .manual-card li { font-size:.92rem; line-height:1.7; }
    .manual-tabs .nav-link { border-radius:12px; font-weight:600; color:#475569; padding:.55rem 1rem; border:1px solid #e2e8f0; background:#fff; }
    .manual-tabs .nav-link.active { background:var(--module-gradient, #e11d48); color:#fff; border-color:transparent; box-shadow:0 4px 12px rgba(225,29,72,.22); }
    .step-flow { display:flex; flex-wrap:wrap; gap:.6rem; align-items:stretch; }
    .step-flow .step { flex:1 1 170px; background:#fff1f2; border-radius:12px; padding:.75rem .9rem; font-size:.88rem; }
    .step-flow .step .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:#e11d48; color:#fff; font-weight:700; align-items:center; justify-content:center; margin-right:.35rem; font-size:.8rem; }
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
    <div class="mra-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="mra-icon"><i class="fa-solid fa-book-open"></i></div>
            <div>
                <h5 class="mb-0 fw-bold">คู่มือการใช้งานระบบ Audit เวชระเบียน</h5>
                <small class="text-muted">แยกคู่มือชัดเจนระหว่างภาพรวมระบบ · ผู้ป่วยนอก (OPD/ER) · ผู้ป่วยใน (IPD) ตามคู่มือ MRA สปสช. 2563</small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Route::has('mra.opd'))
                <a href="{{ route('mra.opd') }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-hospital-user me-1"></i>ไปหน้า Audit ผู้ป่วยนอก</a>
            @endif
            @if (Route::has('mra.ipd'))
                <a href="{{ route('mra.ipd') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-bed-pulse me-1"></i>ไปหน้า Audit ผู้ป่วยใน</a>
            @endif
        </div>
    </div>

    {{-- 3 แท็บแยกชัดเจน: ภาพรวม / OPD / IPD --}}
    <ul class="nav nav-pills manual-tabs gap-2 mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#manual-common" type="button">
                <i class="fa-solid fa-route me-1"></i>ภาพรวมระบบ (ใช้ร่วมกัน)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#manual-opd" type="button">
                <i class="fa-solid fa-hospital-user me-1"></i>ผู้ป่วยนอก / ฉุกเฉิน (OPD / ER)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#manual-ipd" type="button">
                <i class="fa-solid fa-bed-pulse me-1"></i>ผู้ป่วยใน (IPD)
            </button>
        </li>
    </ul>

    <div class="tab-content">

        {{-- ==================== TAB 1: ภาพรวมระบบ (ใช้ร่วมกัน) ==================== --}}
        <div class="tab-pane fade show active" id="manual-common">

            <div class="manual-card">
                <h5><i class="fa-solid fa-route me-2"></i>1. ภาพรวมขั้นตอนการทำงาน (Closed-Loop Pre → Post Audit)</h5>
                <p>ระบบดึงข้อมูลเคสจาก HOSxP แบบ <strong>อ่านอย่างเดียว (Read-Only)</strong> เพื่อใช้ประกอบการตรวจและแจ้งเตือนการแก้ไข <strong>ระบบไม่เขียนหรือแก้ไขข้อมูลใน HOSxP</strong> ผลการตรวจทั้งหมดเก็บที่ SmartData</p>
                <div class="step-flow">
                    <div class="step"><span class="num">1</span><strong>สุ่ม &amp; เก็บเข้าคิว</strong><br>สุ่มหรือค้นหาเคสในแท็บ "สุ่ม / ค้นหาเคส" ติ๊กเลือกเก็บเข้าแท็บ "รอตรวจ" ไว้ทยอยตรวจหรือส่งออก Excel เบิกชาร์ตได้</div>
                    <div class="step"><span class="num">2</span><strong>Pre-Audit</strong><br>กด "ประเมิน" เปิด Modal ตรวจส่วน A (MRA), ส่วน B (Coding) และ Overall finding · <strong>วันที่ตรวจ</strong> ลงย้อนหลังได้ (ไม่ก่อนวันรับบริการ/วันจำหน่าย)</div>
                    <div class="step"><span class="num">3</span><strong>ส่งคืน (ถ้ามีข้อบกพร่อง)</strong><br>เปิดสวิตช์ "มีข้อบกพร่อง ให้หน้างานแก้ใน HOSxP" เคสไปรอที่แท็บ "รอแก้ไข" (ระบบไม่ส่งข้อความให้อัตโนมัติ)</div>
                    <div class="step"><span class="num">4</span><strong>แจ้งเตือน HOSxP</strong><br>เมื่อหน้างานไปแก้ใน HOSxP ระบบขึ้นป้าย <span class="badge bg-warning text-dark">HOSxP อัปเดตแล้ว</span> อัตโนมัติ</div>
                    <div class="step"><span class="num">5</span><strong>Post-Audit</strong><br>กด "ตรวจซ้ำ (Post)" ดึงคำตอบ Pre มาแก้เฉพาะข้อที่ปรับปรุง เพื่อเทียบคะแนน Pre → Post</div>
                </div>
            </div>

            <div class="manual-card">
                <h5><i class="fa-solid fa-table-list me-2"></i>2. โครงสร้างหน้ารายการและการ์ดสรุป</h5>
                <ul>
                    <li><strong>ตัวกรองเดือนที่ตรวจ</strong> (มุมขวาบน) — เลือกปีงบประมาณ แล้วเลือกเดือนหรือ "ทั้งปีงบ" (ค่าเริ่มต้นคือเดือนปัจจุบัน) การ์ดสรุป Top 5 และแท็บ "เคสที่ตรวจแล้ว" จะแสดงตามช่วงนี้</li>
                    <li><strong>การ์ดสรุป 4 ใบ</strong> — แสดงค่าเฉลี่ย <strong>Pre-Audit</strong> เป็นตัวชี้วัดหลัก (คุณภาพการบันทึกจริงของหน้างานก่อนแก้ไข) และแสดงค่าเฉลี่ย <strong>หลังแก้ (Post)</strong> คู่กันเมื่อมีการตรวจซ้ำ (IPD แสดงผลต่าง <strong>ΔAdjRW รวม</strong> ด้วย)</li>
                    <li><strong>เรื่องที่ไม่ผ่านบ่อย (Top 5)</strong> — คำนวณจากผล Pre-Audit เพื่อชี้จุดที่ควรพัฒนาหน้างานจริง</li>
                    <li><strong>แท็บ 4 แท็บ</strong>
                        <div class="table-responsive mt-2"><table class="table table-sm table-bordered table-manual mb-0">
                            <tbody>
                                <tr><th style="width:190px"><i class="fa-solid fa-clipboard-check me-1"></i>เคสที่ตรวจแล้ว</th><td>แสดงทั้งใบ <span class="badge bg-primary-subtle text-primary-emphasis border">Pre</span> และ <span class="badge bg-success-subtle text-success-emphasis border">Post</span> พร้อมคะแนนเทียบ Pre → Post, คอลัมน์ <strong>สถานะ HOSxP</strong>, ปุ่มแก้ไข/ลบ และส่งออก <span class="ui-chip bg-success text-white">Excel</span></td></tr>
                                <tr><th><i class="fa-solid fa-list-check me-1"></i>รอตรวจ</th><td>คิวเคสที่สุ่ม/เลือกเก็บไว้ถาวรในฐานข้อมูล (จัดกลุ่มตามชื่อชุด/รอบได้) ไม่หายเมื่อปิดเว็บ ส่งออก <span class="ui-chip bg-success text-white">Excel</span> เพื่อเบิกชาร์ตได้ และเมื่อบันทึกผลตรวจเสร็จเคสจะเปลี่ยนสถานะเป็น <strong>ตรวจแล้ว</strong> อัตโนมัติ</td></tr>
                                <tr><th><i class="fa-solid fa-shuffle me-1"></i>สุ่ม / ค้นหาเคส</th><td>ค้นหาหรือสุ่มเคสที่ยังไม่เคยตรวจและไม่อยู่ในคิวรอตรวจ แล้วติ๊กเลือกเก็บเข้าคิว <span class="ui-chip border border-primary text-primary">รอตรวจ</span> ก่อนไปกด <span class="ui-chip bg-primary text-white">ประเมิน</span> ในแท็บรอตรวจ (ลดการตรวจซ้ำและทำให้ยอดคิวตรง 100%)</td></tr>
                                <tr><th><i class="fa-solid fa-rotate-left me-1"></i>รอแก้ไข</th><td>รายการที่ส่งคืนหน้างานแล้ว (นับทุกช่วงเวลา) มีคอลัมน์ <strong>แจ้งเตือน HOSxP</strong> ปุ่ม <span class="ui-chip bg-primary text-white"><i class="fa-solid fa-arrows-rotate"></i> ตรวจซ้ำ (Post)</span>, คัดลอกข้อความ, ส่งออก Excel และปุ่ม <span class="ui-chip border border-success text-success">แก้ไขแล้ว</span> (กรณีปิดงานโดยไม่ทำ Post)</td></tr>
                            </tbody>
                        </table></div>
                    </li>
                </ul>
            </div>

            <div class="manual-card">
                <h5><i class="fa-solid fa-barcode me-2"></i>3. ส่วน B — Coding Audit, ส่งคืนแก้ไข และ AI ช่วยประเมิน</h5>
                <h6 class="mt-0">3.1 ส่วน B — Coding Audit (ความถูกต้องการให้รหัสโรค/หัตถการ)</h6>
                <p>ระบบดึงรหัสเดิม (PDX / SDX / ICD-9) พร้อมชื่อโรค/หัตถการมาให้ในตาราง สามารถกดปุ่ม <span class="ui-chip border border-success text-success"><i class="fa-solid fa-check-double"></i> ถูกต้องทั้งหมด</span> แล้วค่อยแก้เฉพาะแถวที่ผิดได้</p>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:140px">ผล</th><th>ความหมาย</th></tr></thead>
                    <tbody>
                        <tr><td>ถูกต้อง</td><td>รหัสเดิมถูกต้องตรงตามเวชระเบียน</td></tr>
                        <tr><td>ผิดรหัส</td><td>ลงรหัสผิด ให้กรอกรหัสที่ถูกต้องในช่อง "รหัสที่ควรเป็น"</td></tr>
                        <tr><td>ขาด (Under)</td><td>มีหลักฐานในเวชระเบียนแต่ไม่ได้ลงรหัส กด <span class="ui-chip border border-info text-info"><i class="fa-solid fa-plus"></i> เพิ่มรหัส</span> แล้วกรอกรหัสที่ควรเป็น</td></tr>
                        <tr><td>เกิน (Over)</td><td>ลงรหัสเกินโดยไม่มีหลักฐานในเวชระเบียน</td></tr>
                    </tbody>
                </table></div>
                <p class="small text-muted"><strong>Coding %</strong> = จำนวนรหัสที่ "ถูกต้อง" ÷ จำนวนแถวทั้งหมด × 100 (นับรวมแถวที่เพิ่มเป็น "ขาด" ด้วย)</p>

                <h6>3.2 การส่งคืนแก้ไข และตรวจซ้ำ Post-Audit</h6>
                <ol>
                    <li>ในแบบประเมิน เปิดสวิตช์ <strong class="text-danger">มีข้อบกพร่อง ให้หน้างานแก้ใน HOSxP</strong> → ค้นหาชื่อเจ้าหน้าที่ รพ. หรือพิมพ์ชื่อวอร์ด/ทีมในช่อง "ผู้ที่ต้องแก้ไข" → กด <span class="ui-chip text-primary"><i class="fa-solid fa-wand-magic-sparkles"></i> สร้างข้อความจากข้อที่ไม่ผ่าน</span> แล้วแจ้งหน้างานเอง (ระบบไม่ส่งให้อัตโนมัติ)</li>
                    <li>เมื่อหน้างานแก้ใน HOSxP แล้ว ในแท็บ <strong>รอแก้ไข</strong> จะขึ้นป้าย <span class="ui-chip bg-warning text-dark"><i class="fa-solid fa-bell"></i> HOSxP อัปเดตแล้ว</span></li>
                    <li>กด <span class="ui-chip bg-primary text-white"><i class="fa-solid fa-arrows-rotate"></i> ตรวจซ้ำ (Post)</span> ระบบจะคัดลอกคำตอบจาก Pre มาเติมให้ พร้อมไฮไลต์สีเหลืองเฉพาะข้อที่เคยไม่ผ่าน/Missing/No ให้แก้เฉพาะข้อที่ปรับปรุงแล้ว เมื่อบันทึกจะสร้างใบ <strong>Post</strong> แยกไม่ทับคะแนน Pre เดิม และปิดสถานะรอแก้ไขของใบ Pre อัตโนมัติ</li>
                </ol>

                <h6>3.3 ปุ่ม AI ช่วยประเมินเบื้องต้น (GB10 หลัก · สำรอง BMS AI · แยกจากดองกี้)</h6>
                <p>ที่หัวการ์ดส่วน A มีปุ่ม <span class="ui-chip border border-primary text-primary"><i class="fa-solid fa-wand-magic-sparkles"></i> AI ช่วยประเมินความสมบูรณ์</span> และที่หัวการ์ดส่วน B มีปุ่ม <span class="ui-chip border border-primary text-primary"><i class="fa-solid fa-wand-magic-sparkles"></i> AI ช่วยตรวจรหัส</span> ระบบจะตัดข้อมูลส่วนบุคคล (ชื่อ-สกุล, HN, AN, VN, CID) ออกทั้งหมดก่อนส่งให้ AI โดยฟิกเส้นทางแยกจากการตั้งค่าของดองกี้: <strong>ใช้ On-Premise AI (GB10) เป็นหลัก</strong> และหากเชื่อม GB10 ไม่ได้หรือไม่ทำงานจะ<strong>สลับไปใช้ BMS AI สำรองอัตโนมัติ</strong> (เมื่อมี BMS Session ที่ยังไม่หมดอายุ) แล้วแสดงคำแนะนำพร้อมเหตุผลใต้แต่ละข้อ สามารถกด <strong>เติมคำแนะนำ AI (ข้อที่ยังว่าง)</strong> จากแถบสรุปหรือกล่องด้านขวาโดยไม่ทับข้อที่ผู้ตรวจติ๊กเองแล้ว</p>
                <div class="warn"><i class="fa-solid fa-shield-halved me-1"></i>หากเชื่อม On-Premise AI (GB10) ไม่ได้และไม่มี BMS Session สำรอง ปุ่มจะถูกปิดอัตโนมัติ (ตามนโยบาย PDPA ระบบไม่อนุญาตส่งข้อมูลไปยัง Cloud ทั่วไป)</div>
            </div>

            <div class="manual-card">
                <h5><i class="fa-solid fa-circle-question me-2"></i>4. สิทธิ์การใช้งาน สีป้ายคะแนน และคำถามที่พบบ่อย</h5>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:140px">สิทธิ์</th><th>ทำได้</th></tr></thead>
                    <tbody>
                        <tr><td>ดู (View)</td><td>ดูหน้ารายการ, สุ่ม/ค้นหาเคส, เปิดแบบประเมิน, เรียก AI ช่วยประเมิน</td></tr>
                        <tr><td>เพิ่ม (Create)</td><td>บันทึกผล Pre-Audit และ Post-Audit</td></tr>
                        <tr><td>แก้ไข (Edit)</td><td>แก้ไขใบตรวจเดิม และกด "แก้ไขแล้ว"</td></tr>
                        <tr><td>ลบ (Delete)</td><td>ลบใบตรวจ</td></tr>
                    </tbody>
                </table></div>
                <p class="mb-2 mt-2">สีของป้ายร้อยละในหน้ารายการ:
                    <span class="badge bg-success me-1">≥ 80%</span>
                    <span class="badge bg-warning text-dark me-1">60 – 79.99%</span>
                    <span class="badge bg-danger">&lt; 60%</span>
                </p>
                <h6>คำถามที่พบบ่อย</h6>
                <dl class="mb-0">
                    <dt>กดปิด Modal แล้วรายการที่สุ่ม/ค้นหาไว้จะหายไหม?</dt>
                    <dd>ไม่หายครับ Modal เปิดซ้อนบนหน้ารายการ ทำให้ไล่ตรวจทีละเคสต่อได้ทันที (ถ้าต้องการเปิดเต็มหน้าในแท็บใหม่ กดไอคอน <i class="fa-solid fa-up-right-from-square"></i> มุมขวาบนของ Modal)</dd>
                    <dt>แก้ข้อมูลใน HOSxP แล้ว ทำไมใบ Pre เดิมยังโชว์ PDX/AdjRW เดิม?</dt>
                    <dd>ใบตรวจเก็บค่า snapshot ณ วันที่ตรวจ แต่ระบบจะแจ้งเตือนและเทียบค่าล่าสุดจาก HOSxP ให้ในคอลัมน์ "สถานะ HOSxP" และแถบแจ้งเตือนบนแบบประเมิน เมื่อทำ Post-Audit ระบบจะเก็บค่าล่าสุดไว้เทียบ ΔAdjRW ให้อัตโนมัติ</dd>
                </dl>
            </div>
        </div>

        {{-- ==================== TAB 2: คู่มือผู้ป่วยนอก (OPD / ER) ==================== --}}
        <div class="tab-pane fade" id="manual-opd">

            <div class="manual-card">
                <h5><i class="fa-solid fa-hospital-user me-2"></i>1. การสุ่ม / ค้นหาเคสผู้ป่วยนอก (OPD / ER)</h5>
                <ol>
                    <li>เปิดเมนู <strong>Audit ผู้ป่วยนอก (OPD)</strong> → แท็บ <strong>สุ่ม / ค้นหาเคส</strong></li>
                    <li>เลือก <strong>ปีงบประมาณ</strong> แล้วเลือก <strong>เดือนที่รับบริการ</strong> (ค่าเริ่มต้นคือเดือนปัจจุบัน) และเลือก <strong>แผนก/ห้องตรวจ</strong></li>
                    <li>เลือก <strong>กลุ่มผู้ป่วย</strong> (ถ้าต้องการ): ทั้งหมด / เฉพาะฉุกเฉิน (ER) / เฉพาะสมาชิกคลินิกเรื้อรัง / เฉพาะลง HOSxP Audit แล้ว (`opdscreen_audit`)</li>
                    <li>กด <span class="ui-chip bg-primary text-white">ค้นหา</span> (หรือพิมพ์ <strong>VN / HN</strong> เจาะจง) หรือกด <span class="ui-chip bg-warning text-dark">สุ่มเคส (ยังไม่ตรวจ)</span></li>
                    <li>ขนาดตัวอย่างการสุ่มเลือกได้เป็น <strong>%</strong> ของเคสทั้งหมดในเดือนนั้นตามเงื่อนไขที่เลือก (ปัดขึ้น ค่าเริ่มต้น 10%) หรือระบุเป็น <strong>จำนวนเคส</strong> · สุ่มได้ครั้งละไม่เกิน 2,000 เคส</li>
                    <li><strong>พิมพ์ OPD Card</strong> (ไอคอน <i class="fa-solid fa-print"></i> ในตาราง หรือปุ่มในแบบประเมิน) — ใช้ได้เฉพาะผู้มีสิทธิ์ "เพิ่ม" ของ Audit ผู้ป่วยนอก · ใบมีลายน้ำชื่อผู้พิมพ์ และระบบบันทึกประวัติการเปิดใบทุกครั้ง · กรอบสีแดงในพรีวิวบอกข้อที่ไม่พบข้อมูล (ไม่พิมพ์)</li>
                </ol>
                <div class="tip"><i class="fa-solid fa-lightbulb me-1"></i>ระบบดึงข้อมูล <code>opdscreen</code> (CC, BP, Pulse, RR, Temp, BW, Height), คลินิกเรื้อรัง, นัดตรวจ (<code>oapp</code>) และสถานะ <code>opdscreen_audit</code> มาแสดงใน Pre-check อัตโนมัติ</div>
            </div>

            <div class="manual-card">
                <h5><i class="fa-solid fa-list-check me-2"></i>2. เกณฑ์ประเมิน OPD/ER ตามคู่มือ สปสช. 2563 (หน้า 15–30)</h5>
                <h6 class="mt-0">2.1 เลือกประเภทเวชระเบียนผู้ป่วยนอกก่อนประเมิน</h6>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:220px">ประเภท</th><th>เงื่อนไขการตรวจ</th><th style="width:140px">คะแนนเต็มขั้นต่ำ</th></tr></thead>
                    <tbody>
                        <tr><td><strong>General case</strong><br><small class="text-muted">ผู้ป่วยนอกทั่วไป / ฉุกเฉิน</small></td><td>บังคับประเมิน Content 1–4 · Follow up เป็น NA ได้ถ้าไม่มีนัดติดตาม</td><td class="text-center fw-bold text-primary">≥ 14 คะแนน</td></tr>
                        <tr><td><strong>Chronic case</strong><br><small class="text-muted">ผู้ป่วยนอกโรคเรื้อรัง</small></td><td>บังคับประเมิน Content 1–4 และ <strong>ต้องประเมิน Follow up อย่างน้อย 1 ครั้ง</strong> (follow up &lt; 5 ครั้งใช้ครั้งที่ 1,2,3 · ≥ 5 ครั้งใช้ครั้งที่ 1,3,5)</td><td class="text-center fw-bold text-primary">≥ 18 คะแนน</td></tr>
                    </tbody>
                </table></div>

                <h6>2.2 สถานะเอกสารรายเรื่อง (OPD มี 3 สถานะ — ไม่มีสถานะ No)</h6>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:140px">สถานะ</th><th>ใช้เมื่อ</th><th style="width:210px">การคิดคะแนน</th></tr></thead>
                    <tbody>
                        <tr><td><span class="ui-chip border border-primary text-primary">ประเมินรายข้อ</span></td><td>มีเอกสารและมีการบันทึก ให้ประเมินทีละข้อ (7 ข้อต่อเรื่อง)</td><td>ผ่าน = 1, ไม่ผ่าน = 0, NA = ไม่คิด</td></tr>
                        <tr><td><span class="ui-chip border border-secondary text-secondary">NA</span></td><td>ไม่มีบริการนั้น (ใช้ได้เฉพาะ Follow up, Operative note, Informed consent)</td><td>ไม่นำเรื่องนี้มาคิดคะแนน</td></tr>
                        <tr><td><span class="ui-chip border border-warning text-warning">Missing</span></td><td>ควรมีเอกสาร แต่ไม่มีเอกสารให้ตรวจ/ไม่ครบ/หาย</td><td>ได้ 0 ทั้งเรื่อง แต่<strong>นับคะแนนเต็ม</strong></td></tr>
                    </tbody>
                </table></div>

                <h6>2.3 รายชื่อ 7 Content หลัก (Follow up สูงสุด 3 ครั้ง = 9 ส่วน, ส่วนละ 7 ข้อ)</h6>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:45px">#</th><th>Content</th><th style="width:110px">ประเภท</th><th>ข้อที่ NA ได้ตามคู่มือ</th><th style="width:170px">เพิ่มคะแนน (+1)</th></tr></thead>
                    <tbody>
                        <tr><td class="text-center">1</td><td>Patient's Profile (ข้อมูลผู้ป่วย)</td><td><span class="badge bg-danger">บังคับ</span></td><td>ไม่มี</td><td>-</td></tr>
                        <tr><td class="text-center">2</td><td>History (1st visit)</td><td><span class="badge bg-danger">บังคับ</span></td><td>ข้อ 3–7 (ไม่รู้สึกตัว/ซักประวัติไม่ได้)</td><td class="text-success">+1 บันทึก PI ครบ 5W, 2H</td></tr>
                        <tr><td class="text-center">3</td><td>Physical examination/Diagnosis</td><td><span class="badge bg-danger">บังคับ</span></td><td>ข้อ 2–6 (ไม่จำเป็นตรวจ/เด็ก &lt;5 ปี/ญาติรับยาแทน)</td><td>-</td></tr>
                        <tr><td class="text-center">4</td><td>Treatment/Investigation</td><td><span class="badge bg-danger">บังคับ</span></td><td>ข้อ 1, 3, 5, 6 (ไม่ส่งตรวจ/ไม่สั่งยา/ไม่ปรึกษา/admit)</td><td class="text-success">+1 ยานอกบัญชี (ภาคผนวก ค.)</td></tr>
                        <tr><td class="text-center">5–7</td><td>Follow up ครั้งที่ 1 / 2 / 3</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>ข้อ 3, 5, 6 (ญาติรับยาแทน/ไม่ส่งตรวจ/admit)</td><td class="text-success">+1 ยานอกบัญชี (ภาคผนวก ค.)</td></tr>
                        <tr><td class="text-center">8</td><td>Operative note</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>ไม่มี (Major OR หรือ Non-OR ในห้องผ่าตัด)</td><td>-</td></tr>
                        <tr><td class="text-center">9</td><td>Informed consent</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>ไม่มี (หัตถการ OR ที่มีผลต่อ DRGs)</td><td>-</td></tr>
                    </tbody>
                </table></div>

                <h6>2.4 สูตรคำนวณคะแนน OPD</h6>
                <ul class="mb-0">
                    <li><strong>Full score</strong> = ผลรวมข้อที่ประเมิน + เรื่อง Missing (ไม่รวมเรื่องและข้อที่เป็น NA) — General ≥ 14, Chronic ≥ 18</li>
                    <li><strong>Sum score</strong> = ผลรวมข้อที่ผ่าน + คะแนนเพิ่ม (+1 ใน History / Treatment / Follow up)</li>
                    <li><strong>MRA %</strong> = Sum score ÷ Full score × 100 · เลือก <strong>Overall finding</strong> 1 ข้อก่อนบันทึกเสมอ</li>
                    <li><strong>AI ช่วยประเมิน OPD (GB10 / BMS สำรอง):</strong> ช่วยวิเคราะห์ Content 1–4 และส่วน B Coding Audit จาก <code>opdscreen</code>, <code>ovstdiag</code>, ยา, แล็บ และนัดตรวจ</li>
                </ul>
            </div>
        </div>

        {{-- ==================== TAB 3: คู่มือผู้ป่วยใน (IPD) ==================== --}}
        <div class="tab-pane fade" id="manual-ipd">

            <div class="manual-card">
                <h5><i class="fa-solid fa-bed-pulse me-2"></i>1. การสุ่ม / ค้นหาเคสผู้ป่วยใน (IPD)</h5>
                <ol>
                    <li>เปิดเมนู <strong>Audit ผู้ป่วยใน (IPD)</strong> → แท็บ <strong>สุ่ม / ค้นหาเคส</strong></li>
                    <li>เลือก <strong>ปีงบประมาณ</strong> แล้วเลือก <strong>เดือนที่จำหน่าย</strong> (ค่าเริ่มต้นคือเดือนปัจจุบัน), เลือก <strong>วอร์ด</strong> และ <strong>สถานะชาร์ต (HOSxP)</strong> ซึ่งแบ่ง 4 ขั้นตอนเรียงลำดับไม่ซ้อนทับกัน:
                        <ul>
                            <li><strong>ลงรหัสโรค (PDX) แล้ว — พร้อมตรวจครบ</strong> *(ค่าเริ่มต้น)*: แพทย์สรุป + HOSxP Audit + ลงรหัส PDX ครบ พร้อมประเมินทั้ง MRA, Coding Audit และ AdjRW</li>
                            <li><strong>ผ่าน HOSxP Audit แล้ว — รอลงรหัสโรค</strong>: มีผล Audit ใน <code>ipt_doctor_diag</code> แต่ยังไม่มี PDX</li>
                            <li><strong>แพทย์สรุปแล้ว — รอ HOSxP Audit</strong>: แพทย์ลง <code>diag_text</code> แล้ว แต่ยังไม่ผ่าน HOSxP Audit</li>
                            <li><strong>รอแพทย์สรุปชาร์ต</strong>: จำหน่ายแล้วแต่ยังไม่มีทั้งสรุปและรหัสโรค</li>
                        </ul>
                    </li>
                    <li>กด <span class="ui-chip bg-primary text-white">ค้นหา</span> (หรือพิมพ์ <strong>AN / HN</strong> เจาะจง — ค้นเจอทุกสถานะชาร์ต) หรือกด <span class="ui-chip bg-warning text-dark">สุ่มเคส (ยังไม่ตรวจ)</span></li>
                    <li>ขนาดตัวอย่างการสุ่มเลือกได้เป็น <strong>%</strong> ของเคสทั้งหมดในเดือนนั้นตามเงื่อนไขที่เลือก (ปัดขึ้น ค่าเริ่มต้น 10%) หรือระบุเป็น <strong>จำนวนเคส</strong> · สุ่มได้ครั้งละไม่เกิน 2,000 เคส</li>
                </ol>
                <div class="tip"><i class="fa-solid fa-lightbulb me-1"></i>ในหน้าแบบประเมิน IPD มีตาราง <strong>เทียบคำวินิจฉัยแพทย์ (diag_text) ⇄ ผลแพทย์ Audit ใน HOSxP (audit_diag_text)</strong> พร้อมไฮไลต์แถวที่แพทย์ Audit ปรับข้อความ เพื่อใช้ตรวจ Coding Audit ได้ทันทีโดยไม่ต้องสลับเปิด HOSxP</div>
            </div>

            <div class="manual-card">
                <h5><i class="fa-solid fa-list-check me-2"></i>2. เกณฑ์ประเมิน IPD ตามคู่มือ สปสช. 2563 (หน้า 33–58)</h5>
                <h6 class="mt-0">2.1 สถานะเอกสารรายเรื่อง (IPD มี 4 สถานะ)</h6>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:140px">สถานะ</th><th>ใช้เมื่อ</th><th style="width:210px">การคิดคะแนน</th></tr></thead>
                    <tbody>
                        <tr><td><span class="ui-chip border border-primary text-primary">ประเมินรายข้อ</span></td><td>มีเอกสารและมีการบันทึก ให้ประเมินทีละข้อ</td><td>ผ่าน = 1, ไม่ผ่าน = 0, NA = ไม่คิด</td></tr>
                        <tr><td><span class="ui-chip border border-secondary text-secondary">NA</span></td><td>ไม่มีบริการนั้น ใช้ได้เฉพาะเรื่องที่ 7–11</td><td>ไม่นำเรื่องนี้มาคิดคะแนน</td></tr>
                        <tr><td><span class="ui-chip border border-warning text-warning">Missing</span></td><td>ควรมีเอกสาร แต่ไม่มีเอกสารให้ตรวจ/ไม่ครบ/หาย</td><td>ได้ 0 ทั้งเรื่อง แต่<strong>นับคะแนนเต็ม</strong></td></tr>
                        <tr><td><span class="ui-chip border border-danger text-danger">No</span></td><td>มีเอกสารแต่ไม่มีการบันทึก หรือเอกสารใช้ประเมินไม่ได้ตามคู่มือ (เช่น ผู้ไม่มีใบอนุญาตฯ สรุปโดยไม่มีแพทย์ลงนามรับรอง)</td><td>ได้ 0 ทั้งเรื่อง แต่<strong>นับคะแนนเต็ม</strong></td></tr>
                    </tbody>
                </table></div>
                <p class="small text-muted">เปิด <span class="ui-chip text-primary"><i class="fa-solid fa-file-circle-question"></i> เอกสารที่ใช้ประเมิน / กรณีระบุ No</span> ในแต่ละเรื่องเพื่อดูรายละเอียดตามคู่มือ</p>

                <h6>2.2 รายชื่อ 12 Content (7 เรื่องบังคับ + 5 เรื่องเมื่อมีบริการ, รวม 106 ข้อ)</h6>
                <div class="table-responsive"><table class="table table-sm table-bordered table-manual">
                    <thead class="table-light"><tr><th style="width:45px">#</th><th>Content</th><th style="width:55px" class="text-center">ข้อ</th><th style="width:110px">ประเภท</th><th>ข้อที่ NA ได้ / หมายเหตุสำคัญ</th></tr></thead>
                    <tbody>
                        <tr><td class="text-center">1</td><td>Discharge summary: Diagnosis, Operation</td><td class="text-center">9</td><td><span class="badge bg-danger">บังคับ</span></td><td>NA ได้: ข้อ 2 (ไม่มีโรคร่วม/แทรก/บาดเจ็บ), ข้อ 3–4 (ไม่มีหัตถการ), ข้อ 7 (ไม่เสียชีวิต)</td></tr>
                        <tr><td class="text-center">2</td><td>Discharge summary: Others</td><td class="text-center"><strong>7</strong></td><td><span class="badge bg-danger">บังคับ</span></td><td>ไม่มีข้อที่ NA ได้</td></tr>
                        <tr><td class="text-center">3</td><td>Informed consent</td><td class="text-center">9</td><td><span class="badge bg-danger">บังคับ</span></td><td>เลือกประเมินใบที่เกี่ยวกับหัตถการสำคัญที่สุด</td></tr>
                        <tr><td class="text-center">4</td><td>History</td><td class="text-center">9</td><td><span class="badge bg-danger">บังคับ</span></td><td>บันทึกแรกรับโดยแพทย์</td></tr>
                        <tr><td class="text-center">5</td><td>Physical exam</td><td class="text-center">9</td><td><span class="badge bg-danger">บังคับ</span></td><td>NA ได้: ข้อ 4 (ไม่พบความผิดปกติที่ต้องวาดรูป) — <strong>ต้องผ่านข้อ 3 ก่อน</strong></td></tr>
                        <tr><td class="text-center">6</td><td>Progress note (รวม Doctor's order)</td><td class="text-center">9</td><td><span class="badge bg-danger">บังคับ</span></td><td>ข้อ 1–8 Progress note · ข้อ 9 Doctor's order</td></tr>
                        <tr><td class="text-center">7</td><td>Consultation record</td><td class="text-center">9</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>NA ทั้งเรื่องได้หากไม่มีการปรึกษา</td></tr>
                        <tr><td class="text-center">8</td><td>Anesthetic record</td><td class="text-center">9</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>NA ได้: ข้อ 7 (on ET tube ส่งต่อตึกผู้ป่วย)</td></tr>
                        <tr><td class="text-center">9</td><td>Operative note</td><td class="text-center">9</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>ประเมินเมื่อมีหัตถการ/ผ่าตัด</td></tr>
                        <tr><td class="text-center">10</td><td>Labour record</td><td class="text-center">9</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>NA ได้: ข้อ 3 (elective C/S)</td></tr>
                        <tr><td class="text-center">11</td><td>Rehabilitation record</td><td class="text-center">9</td><td><span class="badge bg-light text-dark border">เมื่อมีบริการ</span></td><td>NA ทั้งเรื่องได้หากไม่มีบริการฟื้นฟู</td></tr>
                        <tr><td class="text-center">12</td><td>Nurses' note</td><td class="text-center">9</td><td><span class="badge bg-danger">บังคับ</span></td><td class="text-danger"><strong>หัก 1 คะแนน</strong> เมื่อบันทึกไม่ต่อเนื่องทุกวันและทุกเวร</td></tr>
                    </tbody>
                </table></div>

                <h6>2.3 สูตรคำนวณคะแนน IPD และ AdjRW</h6>
                <ul class="mb-0">
                    <li><strong>Full score</strong> = ผลรวมข้อที่ประเมิน + เรื่อง Missing/No (ไม่รวมเรื่องและข้อที่เป็น NA) — ตามคู่มือต้อง <strong>ไม่น้อยกว่า 56 คะแนน</strong> (สูงสุด 106 คะแนน)</li>
                    <li><strong>Sum score</strong> = ผลรวมข้อที่ผ่าน ลบคะแนนที่หัก (Nurses' note หัก 1 คะแนน) · <strong>MRA %</strong> = Sum score ÷ Full score × 100</li>
                    <li><strong>Overall finding:</strong> ติ๊กพบปัญหาการจัดเรียง/เอกสารไม่มีชื่อ-HN-AN (ถ้ามี) และเลือกผลการทบทวน 1 ข้อเสมอ</li>
                    <li><strong>AdjRW:</strong> แสดงทศนิยม 4 ตำแหน่ง ใส่ <em>AdjRW หลังแก้</em> ในส่วน B หรือเทียบค่าอัตโนมัติหลังทำ Post-Audit เพื่อดูผลต่าง <strong>ΔAdjRW</strong></li>
                    <li><strong>AI ช่วยประเมิน IPD (GB10 / BMS สำรอง):</strong> ส่วน A ช่วยวิเคราะห์ 6 เรื่องหลักที่มีข้อมูลใน HOSxP (Discharge summary Dx/Op &amp; Others, History, Physical exam, Progress note/Doctor's order และ Nurses' note พร้อม Nursing diagnosis) และส่วน B ช่วยตรวจ Coding Audit พร้อมป้าย <code>AI</code> บนหัวข้อที่มีคำแนะนำ</li>
                </ul>
                <div class="warn mb-0"><i class="fa-solid fa-triangle-exclamation me-1"></i>เอกสารที่ไม่มีชื่อ-สกุล อายุ HN AN ของผู้ป่วยครบถ้วน ถือว่าไม่ใช่ข้อมูลของผู้ป่วยรายนั้น และไม่นำมาใช้ประเมิน</div>
            </div>
        </div>

    </div>
</div>
@endsection
