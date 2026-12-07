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
                    'badge' => 'SP3.1.03',
                    'badge_color' => '#3478b5',
                ],
            ],
        ],
        [
            'title' => 'ตัวชี้วัดคุณภาพและยุทธศาสตร์ IPD',
            'icon' => 'fas fa-bullseye',
            'color' => '#23845e',
            'items' => [
                [
                    'route' => 'hosxp.ipd.kpi_cmi',
                    'label' => 'รายงานค่า CMI ผู้ป่วยใน (Case Mix Index)',
                    'desc' => 'ค่าเฉลี่ย AdjRW รายเดือน แยกหอผู้ป่วย และตรวจชาร์ตที่ยังไม่คำนวณ RW',
                    'icon' => 'fas fa-chart-line',
                    'color' => '#d9801f',
                    'badge' => 'SP2.1.02',
                ],
                [
                    'route' => 'hosxp.ipd.kpi_acsc',
                    'label' => 'รายงานการนอน รพ. ด้วยภาวะที่ป้องกันได้ (ACSC 5 โรค)',
                    'desc' => 'กลุ่ม DM, HT, COPD, Asthma, Epilepsy พร้อมแนวโน้มรายเดือนและรายชื่อผู้ป่วย',
                    'icon' => 'fas fa-lungs',
                    'color' => '#3478b5',
                    'badge' => 'SP3.3.03',
                ],
                [
                    'route' => 'hosxp.ipd.kpi_sepsis',
                    'label' => 'รายงานคัดกรองผู้ป่วย Sepsis / Septic Shock ขณะ Admit',
                    'desc' => 'คัดกรองเคส Sepsis (A41/R651) ที่พบรหัส R572 เพื่อให้ทีม PCT ทบทวน',
                    'icon' => 'fas fa-bacteria',
                    'color' => '#dc2626',
                    'badge' => 'SP1.1.01',
                ],
            ],
        ],
    ],
])
