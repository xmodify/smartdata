@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@section('topbar_actions')
    <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm fw-bold shadow-sm"
        style="border-radius: 10px; padding: 5px 15px; color: #f97316; transition: all 0.3s;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@push('styles')
    <style>
        .page-header-container {
            background: #fff;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            margin-bottom: 1.5rem;
            border: 1px solid #f0f0f0;
        }

        .report-title-box h5 {
            font-size: 1.1rem;
            letter-spacing: -0.01em;
        }

        .bg-pastel-orange { background-color: #fff7ed; }
        .bg-pastel-blue { background-color: #eff6ff; }
        .text-orange { color: #ea580c; }
        .text-blue { color: #2563eb; }

        .list-group-item-action:hover {
            background-color: #f8fafc;
            transform: translateX(4px);
            transition: all 0.2s ease;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-3">
        <div class="page-header-container d-flex justify-content-between align-items-center mt-3">
            <div class="d-flex align-items-center report-title-box">
                <div class="ps-2 py-1">
                    <h5 class="text-dark mb-0 fw-bold">
                        <i class="fas fa-walking text-orange me-2"></i>{{ $title }}
                    </h5>
                    <div class="text-muted small mt-1">เลือกรายงานที่ต้องการดูข้อมูล (รองรับการแยกเวรเช้า วันทำการ วันหยุด และเวร BD 16.00–20.00 น.)</div>
                </div>
            </div>
        </div>

        <!-- Report Menu Grid -->
        <div class="row g-4 mb-4">
            <!-- รายงานสถิติทั่วไป -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-pastel-orange py-3 border-0" style="border-radius: 15px 15px 0 0;">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-folder-open me-2"></i>รายงานสถิติทั่วไป</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="{{ route('hosxp.physic.service_stats') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">สถิติผู้รับบริการกายภาพบำบัด (OPD / IPD)</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">แยกตามสิทธิการรักษาและกรองเวรเช้า / วันหยุด / เวร BD ได้</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                            <a href="{{ route('hosxp.physic.top20_diag') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">20 อันดับโรคกายภาพบำบัด</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">จัดอันดับ ICD-10 แยกเพศ พร้อมตัวกรองช่วงเวรบริการ</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                            <a href="{{ route('hosxp.physic.service_value') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">มูลค่าการให้บริการกายภาพบำบัด</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">หัตถการกายภาพ, ค่า Instrument และรายการอื่น ๆ แยกสิทธิและช่วงเวร</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- รายงานสำหรับแผนธุรกิจแผนก -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-pastel-blue py-3 border-0" style="border-radius: 15px 15px 0 0;">
                        <h6 class="fw-bold mb-0 text-blue"><i class="fas fa-briefcase me-2"></i>รายงานสำหรับแผนธุรกิจแผนก (Business Plan)</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="{{ route('hosxp.physic.shift_compare') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">เปรียบเทียบเวรเช้า วันหยุด และเวร BD (16.00–20.00)</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">เทียบปริมาณ มูลค่า รายได้เฉลี่ย/Visit สัดส่วนสิทธิ รายวัน และ Peak Hour</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                            <a href="{{ route('hosxp.physic.service_roi') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">วิเคราะห์บริการทำเงินและเครื่องมือ (Service Mix &amp; ROI)</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">กลุ่มบริการทำเงินหลัก (PMS, อุปกรณ์หล่อเท้า, SWD, Traction) + คำนวณจุดคุ้มทุน</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                            <a href="{{ route('hosxp.physic.therapist_workload') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">ภาระงานและผลิตภาพรายนักกายภาพบำบัด</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">Visit, วันทำงาน, เฉลี่ย/วัน และมูลค่าบริการรายบุคคล แยกเวรเช้า/วันหยุด/BD</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                            <a href="{{ route('hosxp.physic.patient_retention') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">ฐานผู้ป่วย แหล่งส่งต่อ และการมาตามนัด</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">ผู้ป่วยใหม่/เก่า, ช่วงอายุ, แผนกที่ส่งต่อ (Internal Referral) และอัตราขาดนัด</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                            <a href="{{ route('hosxp.physic.ipd_imc') }}" class="list-group-item list-group-item-action py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">บริการผู้ป่วยใน (IPD Rehab) และกลุ่ม IMC</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">ฟื้นฟูผู้ป่วยในแยกหอผู้ป่วย/กลุ่มโรค และบริการ IMC ใน รพ. + เยี่ยมบ้าน</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
