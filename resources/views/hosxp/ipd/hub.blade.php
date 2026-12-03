@include('hosxp.partials._dept_hub', [
    'title' => 'งานบริการผู้ป่วยใน (IPD)',
    'subtitle' => 'ศูนย์รวมรายงานและตัวชี้วัดคุณภาพงานผู้ป่วยใน',
    'icon' => 'fas fa-bed-pulse',
    'accent' => '#10b981',
    'groups' => [
        [
            'title' => 'รายงานงานผู้ป่วยใน (IPD)',
            'icon' => 'fas fa-bed',
            'color' => '#10b981',
            'items' => [
                [
                    'route' => 'hosxp.ipd.service',
                    'label' => 'รายงานข้อมูลบริการผู้ป่วยใน',
                    'desc' => 'ยอด Admit, วันนอนเฉลี่ย (LOS), อัตราครองเตียง, AdjRW, CMI แยกตึกสามัญ/VIP',
                    'icon' => 'fas fa-chart-line',
                    'color' => '#10b981',
                ],
                [
                    'route' => 'hosxp.ipd.severity',
                    'label' => 'รายงานจำนวนผู้ป่วยในแยกระดับความรุนแรง',
                    'desc' => 'สรุปจำนวนผู้ป่วยในแยกตามระดับความรุนแรงและกลุ่มโรค',
                    'icon' => 'fas fa-signal',
                    'color' => '#f59e0b',
                ],
                [
                    'route' => 'hosxp.ipd.readmit',
                    'label' => 'รายงาน Re-Admit ภายใน 28 วันด้วยโรคเดิม',
                    'desc' => 'ติดตามอัตราการกลับมารักษาซ้ำภายใน 28 วันพร้อมรายชื่อผู้ป่วย',
                    'icon' => 'fas fa-rotate-left',
                    'color' => '#dc2626',
                ],
            ],
        ],
    ],
])
