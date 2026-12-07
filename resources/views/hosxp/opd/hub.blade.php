@include('hosxp.partials._dept_hub', [
    'title' => 'งานบริการผู้ป่วยนอก (OPD)',
    'subtitle' => 'ศูนย์รวมรายงานและสถิติงานบริการผู้ป่วยนอก',
    'icon' => 'fas fa-user-nurse',
    'accent' => '#3b82f6',
    'groups' => [
        [
            'title' => 'รายงานงานผู้ป่วยนอก (OPD)',
            'icon' => 'fas fa-stethoscope',
            'color' => '#3b82f6',
            'items' => [
                [
                    'route' => 'hosxp.opd.service',
                    'label' => 'รายงานข้อมูลบริการผู้ป่วยนอก',
                    'desc' => 'จำนวน Visit, HN, รายได้, ค่ายา, ค่า Lab แยกตามสิทธิการรักษา',
                    'icon' => 'fas fa-chart-column',
                    'color' => '#3b82f6',
                ],
                [
                    'route' => 'hosxp.opd.telehealth',
                    'label' => 'รายงานการให้บริการแพทย์ทางไกล Telehealth',
                    'desc' => 'สรุปจำนวนผู้รับบริการและรายชื่อผู้ป่วย Telehealth',
                    'icon' => 'fas fa-video',
                    'color' => '#0891b2',
                ],
                [
                    'route' => 'hosxp.opd.wait_time',
                    'label' => 'รายงานระยะเวลารอคอยผู้ป่วยนอก',
                    'desc' => 'วิเคราะห์เวลารอซักประวัติ รอพบแพทย์ ตรวจรักษา และรับยา',
                    'icon' => 'fas fa-stopwatch',
                    'color' => '#ea580c',
                ],
                [
                    'route' => 'hosxp.opd.kpi_wait_120',
                    'label' => 'รายงานผู้ป่วยนอกมีนัด ใช้เวลา OPD ไม่เกิน 120 นาที',
                    'desc' => 'นโยบาย กสธ. 2570 (≥ 80%) · กราฟรายเดือน แผนกที่รอนาน และรายชื่อเคสเกิน 120 นาที',
                    'icon' => 'fas fa-clock',
                    'color' => '#23845e',
                    'badge' => 'SP1.3.06',
                ],
            ],
        ],
    ],
])
