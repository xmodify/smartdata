@include('hosxp.partials._dept_hub', [
    'title' => 'งานห้องปฏิบัติการ (Lab)',
    'subtitle' => 'ศูนย์รวมรายงานและสถิติการส่งตรวจทางห้องปฏิบัติการ',
    'icon' => 'fas fa-vial',
    'accent' => '#0891b2',
    'groups' => [
        [
            'title' => 'รายงานงานห้องปฏิบัติการ (Lab)',
            'icon' => 'fas fa-flask-vial',
            'color' => '#0891b2',
            'items' => [
                [
                    'route' => 'hosxp.lab.anywhere',
                    'label' => 'รายงานการให้บริการ Lab Anywhere',
                    'desc' => 'สรุปจำนวนรายการและรายชื่อผู้รับบริการเจาะเลือด/ตรวจ Lab Anywhere',
                    'icon' => 'fas fa-vials',
                    'color' => '#0891b2',
                ],
                [
                    'route' => 'hosxp.lab.thyroid',
                    'label' => 'รายงานการส่งตรวจแล็บไทรอยด์',
                    'desc' => 'สถิติการส่งตรวจและรายชื่อผู้ป่วยส่งตรวจฮอร์โมนไทรอยด์',
                    'icon' => 'fas fa-microscope',
                    'color' => '#2563eb',
                ],
            ],
        ],
    ],
])
