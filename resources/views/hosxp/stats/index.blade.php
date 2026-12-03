@include('hosxp.partials._dept_hub', [
    'title' => 'สถิติกลุ่มโรค',
    'subtitle' => 'รายงานอันดับโรคสำคัญและกลุ่มโรคที่ต้องเฝ้าระวังทางระบาดวิทยา',
    'icon' => 'fas fa-chart-bar',
    'accent' => '#2563eb',
    'groups' => [
        [
            'title' => 'รายงานสถิติกลุ่มโรค (HOSxP)',
            'icon' => 'fas fa-file-medical',
            'color' => '#2563eb',
            'items' => [
                [
                    'route' => 'hosxp.stats.top20_opd',
                    'label' => 'รายงาน 20 อันดับโรค ผู้ป่วยนอก (OPD)',
                    'desc' => 'จัดอันดับโรคหลักที่ผู้ป่วยนอกมารับบริการสูงสุด 20 อันดับ',
                    'icon' => 'fas fa-list-ol',
                    'color' => '#3b82f6',
                ],
                [
                    'route' => 'hosxp.stats.top20_ipd',
                    'label' => 'รายงาน 20 อันดับโรค ผู้ป่วยใน (IPD)',
                    'desc' => 'จัดอันดับโรคหลักที่ผู้ป่วยในนอนโรงพยาบาลสูงสุด 20 อันดับ',
                    'icon' => 'fas fa-bed-pulse',
                    'color' => '#10b981',
                ],
                [
                    'route' => 'hosxp.stats.group_506',
                    'label' => 'รายงานกลุ่มโรคที่ต้องเฝ้าระวัง (รง.506)',
                    'desc' => 'ติดตามจำนวนผู้ป่วยกลุ่มโรคเฝ้าระวังทางระบาดวิทยา รง.506',
                    'icon' => 'fas fa-shield-virus',
                    'color' => '#7c3aed',
                ],
            ],
        ],
    ],
])
