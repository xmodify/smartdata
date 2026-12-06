<?php

/*
 * ตั้งค่าคำสั่ง `php artisan schema:docs` — สร้างเอกสารโครงสร้างตาราง HOSxP / Backoffice ใน database/docs/
 *
 * ตารางที่ถอดออกมา = ตารางที่โค้ดใน app/ ใช้จริง (สแกนอัตโนมัติ)
 *                  + ตารางที่ดองกี้อนุญาต (allowedTables() ของ Agent ที่ targetDb ตรงกัน)
 *                  + ตารางที่อธิบายไว้ใน Context Service ของดองกี้
 *                  + extra_tables ด้านล่าง (ตารางที่วางแผนจะใช้ทำรายงาน)
 */
return [
    'connections' => [
        'hosxp' => [
            'title' => 'HOSxP',
            'file' => 'hosxp_schemas.md',
            'context_service' => 'app/Services/Ai/Context/HosxpContextService.php',
        ],
        'backoffice' => [
            'title' => 'Backoffice',
            'file' => 'backoffice_schemas.md',
            'context_service' => 'app/Services/Ai/Context/BackofficeContextService.php',
        ],
    ],

    // ตารางที่จะใช้ในอนาคต (ยังไม่มีในโค้ด) — ใส่ชื่อตารางตาม connection
    'extra_tables' => [
        'hosxp' => [],
        'backoffice' => [],
    ],

    // คอลัมน์ข้อมูลส่วนบุคคลที่ห้าม SELECT (ทำเครื่องหมาย 🔒 ในเอกสาร) — regex ไม่สนตัวพิมพ์
    'sensitive_columns' => '/^(cid|.*_cid|cid_.*|person_id_card|passport.*|.*tel|.*phone.*|mobile.*|addrpart|moopart|road|soi|.*addr|.*address.*|informaddr|email|.*email.*|.*(password|passwd|token|fingle|finger).*|.*bank.*|account_no|.*img.*|images?|qrcode|.*usereffect_fullname|.*docfile.*|.*postcode.*|hr_username|hr_salary|salary|money_position|marry_name|hr_(farther|mather)_name|salaryall_person_(id|name)|hr_(image|pic).*|.*home_number.*|.*road_name.*|.*soi_name.*|.*zipcode.*)$/i',

    // หมายเหตุ: ชุดนี้ใช้ร่วมกับ Go ai-service (ส่งไปกับทุกคำขอ) และตัดคอลัมน์ออกจาก schema ที่ดองกี้เห็น
    // เงินเดือนรายบุคคล (hr_salary, salaryall_person_*) ถูกบล็อก — ดองกี้ตอบเงินเดือนได้เฉพาะยอดรวม/ภาพรวมเท่านั้น

    // คอลัมน์วันที่ที่ใช้หา "ข้อมูลล่าสุด" (เลือกตัวแรกที่เป็นคอลัมน์แรกของ index)
    'preferred_date_columns' => [
        'vstdate', 'regdate', 'dchdate', 'order_date', 'operation_date', 'refer_date', 'rxdate',
        'receive_date', 'report_date', 'service_date', 'date_serv', 'last_visit', 'last_update', 'created_at', 'updated_at',
    ],

    // คอลัมน์วันที่ที่ไม่ใช้เป็น "ข้อมูลล่าสุด" (ไม่ใช่วันที่บันทึก)
    'ignored_date_columns' => [
        'birthday', 'birthdate', 'deathday', 'death_date', 'expire_date', 'expiredate', 'begin_date', 'end_date',
    ],
];
