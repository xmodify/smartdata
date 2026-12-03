@include('hosxp.partials._dept_hub', [
    'title' => 'งานอุบัติเหตุ-ฉุกเฉิน (ER)',
    'subtitle' => 'ศูนย์รวมรายงานบริการและตัวชี้วัดคุณภาพห้องฉุกเฉิน',
    'icon' => 'fas fa-truck-medical',
    'accent' => '#dc2626',
    'groups' => [
        [
            'title' => 'รายงานบริการและหัตถการ ER',
            'icon' => 'fas fa-kit-medical',
            'color' => '#dc2626',
            'items' => [
                [
                    'route' => 'hosxp.er.service',
                    'label' => 'รายงานข้อมูลบริการผู้ป่วยอุบัติเหตุ-ฉุกเฉิน',
                    'desc' => 'จำนวนผู้รับบริการแยกตามระดับความเร่งด่วน (Triage Level 1–5)',
                    'icon' => 'fas fa-chart-bar',
                    'color' => '#dc2626',
                ],
                [
                    'route' => 'hosxp.er.ems',
                    'label' => 'รายงานผู้ป่วยให้บริการ EMS',
                    'desc' => 'สถิติการออกปฏิบัติการและรับส่งผู้ป่วยฉุกเฉิน EMS',
                    'icon' => 'fas fa-ambulance',
                    'color' => '#ea580c',
                ],
                [
                    'route' => 'hosxp.er.procedure',
                    'label' => 'รายงานหัตถการสำคัญ ER',
                    'desc' => 'สรุปรายการหัตถการช่วยชีวิตและหัตถการสำคัญในห้องฉุกเฉิน',
                    'icon' => 'fas fa-syringe',
                    'color' => '#7c3aed',
                ],
                [
                    'route' => 'hosxp.er.top20',
                    'label' => 'รายงาน 20 อันดับโรค งานอุบัติเหตุ-ฉุกเฉิน',
                    'desc' => 'จัดอันดับโรคหลักที่มารับบริการห้องฉุกเฉินสูงสุด 20 อันดับ',
                    'icon' => 'fas fa-list-ol',
                    'color' => '#2563eb',
                ],
            ],
        ],
        [
            'title' => 'ตัวชี้วัดคุณภาพและความปลอดภัย ER',
            'icon' => 'fas fa-shield-heart',
            'color' => '#d97706',
            'items' => [
                [
                    'route' => 'hosxp.er.wait_admit_2h',
                    'label' => 'รายงานผู้ป่วยรอ Admit ที่ ER เกิน 2 ชั่วโมง',
                    'desc' => 'ติดตามระยะเวลารอขึ้นตึกผู้ป่วยในจากห้องฉุกเฉินเกินเกณฑ์ 2 ชม.',
                    'icon' => 'fas fa-hourglass-half',
                    'color' => '#d97706',
                ],
                [
                    'route' => 'hosxp.er.revisit_48h',
                    'label' => 'รายงาน Re-Visit ใน 48 ชม. ด้วยโรคเดิม',
                    'desc' => 'ตรวจสอบการกลับมารับบริการซ้ำภายใน 48 ชั่วโมงด้วยโรคเดิม',
                    'icon' => 'fas fa-clock-rotate-left',
                    'color' => '#e11d48',
                ],
                [
                    'route' => 'hosxp.er.non_doctor',
                    'label' => 'รายงานผู้ป่วย 19.00–08.00 น. (ไม่ใช่แพทย์ตรวจ)',
                    'desc' => 'ตรวจสอบผู้ป่วยนอกเวลาราชการที่ไม่ได้ตรวจโดยแพทย์',
                    'icon' => 'fas fa-moon',
                    'color' => '#475569',
                ],
            ],
        ],
    ],
])
