@include('hosxp.partials._dept_hub', [
    'title' => 'รับ-ส่ง Refer',
    'subtitle' => 'ศูนย์รวมรายงานผู้ป่วยส่งต่อ Refer Out และรับส่งต่อ Refer In',
    'icon' => 'fas fa-ambulance',
    'accent' => '#059669',
    'groups' => [
        [
            'title' => 'รายงานผู้ป่วยส่งต่อ (Refer Out)',
            'icon' => 'fas fa-truck-medical',
            'color' => '#dc2626',
            'items' => [
                [
                    'route' => 'hosxp.refer.refer_out',
                    'label' => 'รายงานผู้ป่วยส่งต่อ Refer Out',
                    'desc' => 'สรุปข้อมูลและรายชื่อผู้ป่วยส่งต่อทั้งหมด แยก OPD / IPD',
                    'icon' => 'fas fa-paper-plane',
                    'color' => '#dc2626',
                ],
                [
                    'route' => 'hosxp.refer.refer_out_4h',
                    'label' => 'รายงานผู้ป่วยส่งต่อ Refer Out ภายใน 4 ชม. หลัง Admit',
                    'desc' => 'ติดตามตัวชี้วัดผู้ป่วยในที่ส่งต่อภายใน 4 ชั่วโมงหลังรับไว้รักษา',
                    'icon' => 'fas fa-stopwatch',
                    'color' => '#ea580c',
                ],
                [
                    'route' => 'hosxp.refer.refer_out_24h',
                    'label' => 'รายงานผู้ป่วยส่งต่อ Refer Out ภายใน 24 ชม. หลัง Admit',
                    'desc' => 'ติดตามตัวชี้วัดผู้ป่วยในที่ส่งต่อภายใน 24 ชั่วโมงหลังรับไว้รักษา',
                    'icon' => 'fas fa-clock',
                    'color' => '#d97706',
                ],
                [
                    'route' => 'hosxp.refer.refer_out_top20',
                    'label' => 'รายงานผู้ป่วยส่งต่อ Refer Out 20 อันดับโรค (Primary Diagnosis)',
                    'desc' => 'จัดอันดับโรคหลักที่มีการส่งต่อผู้ป่วยออกสูงสุด 20 อันดับ',
                    'icon' => 'fas fa-list-ol',
                    'color' => '#7c3aed',
                ],
            ],
        ],
        [
            'title' => 'รายงานผู้ป่วยรับส่งต่อ (Refer In)',
            'icon' => 'fas fa-hospital-user',
            'color' => '#059669',
            'items' => [
                [
                    'route' => 'hosxp.refer.refer_in',
                    'label' => 'รายงานผู้ป่วยรับเข้า Refer In',
                    'desc' => 'สรุปข้อมูลและรายชื่อผู้ป่วยที่รับส่งต่อจากหน่วยบริการเครือข่าย',
                    'icon' => 'fas fa-right-to-bracket',
                    'color' => '#059669',
                ],
                [
                    'route' => 'hosxp.refer.kpi_refer_back',
                    'label' => 'รายงานการรับ Refer กลับมานอนรักษาต่อ (Refer Back)',
                    'desc' => 'เกณฑ์ ≥ 50% · สัดส่วนเคส Refer In ที่รับเข้า Admit พร้อมรายชื่อและ รพ.ต้นทาง',
                    'icon' => 'fas fa-rotate-left',
                    'color' => '#3478b5',
                    'badge' => 'SP3.2.01',
                ],
            ],
        ],
    ],
])
