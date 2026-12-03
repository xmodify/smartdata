@include('hosxp.partials._dept_hub', [
    'title' => 'การเสียชีวิต Death',
    'subtitle' => 'ศูนย์รวมรายงานข้อมูลและสาเหตุการเสียชีวิตในและนอกโรงพยาบาล',
    'icon' => 'fas fa-file-medical-alt',
    'accent' => '#64748b',
    'groups' => [
        [
            'title' => 'รายงานการเสียชีวิต',
            'icon' => 'fas fa-heart-crack',
            'color' => '#dc2626',
            'items' => [
                [
                    'route' => 'hosxp.death.report',
                    'label' => 'รายงานการเสียชีวิต',
                    'desc' => 'สถิติและรายชื่อผู้เสียชีวิตใน/นอกโรงพยาบาล (เชื่อมข้อมูล AOPOD)',
                    'icon' => 'fas fa-file-medical-alt',
                    'color' => '#dc2626',
                ],
                [
                    'route' => 'hosxp.death.death_top20',
                    'label' => 'รายงาน 20 อันดับโรค การเสียชีวิต',
                    'desc' => 'จัดอันดับสาเหตุการเสียชีวิตสูงสุด 20 อันดับแรกตามรหัสโรค ICD-10',
                    'icon' => 'fas fa-list-ol',
                    'color' => '#64748b',
                ],
            ],
        ],
    ],
])
