{{--
    ฟังก์ชันแสดงวันที่ไทยฝั่ง JavaScript (โหลดอัตโนมัติจาก layouts.module / layouts.hub)
    ให้ผลเหมือน DateThai() ใน app/Helpers/helpers.php — ห้ามเขียนฟังก์ชันแปลงวันที่ไทยซ้ำในหน้า
    มาตรฐาน: docs/standards/datatables_standard.md ข้อ 5

    sdDateThai('2026-11-26')            → "26 พ.ย. 2569"
    sdDateThai('2026-11-26 14:05:00')   → "26 พ.ย. 2569 14:05"
    sdDateThai(null / '' / '0000-00-00') → "-"
    DataTables: { data: 'dchdate', render: sdDtDateThai }  // แสดงวันที่ไทย แต่เรียง/ค้นหาด้วยวันที่จริง
--}}
<script>
(function () {
    const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

    window.sdDateThai = function (value) {
        if (!value || String(value).startsWith('0000-00-00')) return '-';
        const m = String(value).match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);
        if (!m) return String(value);
        const text = `${parseInt(m[3], 10)} ${months[parseInt(m[2], 10) - 1]} ${parseInt(m[1], 10) + 543}`;
        return m[4] && !(m[4] === '00' && m[5] === '00') ? `${text} ${m[4]}:${m[5]}` : text;
    };

    // render ของ DataTables: แสดงผล/ส่งออก Excel เป็นวันที่ไทย, เรียงลำดับด้วยค่าเดิม (Y-m-d)
    window.sdDtDateThai = function (data, type) {
        return type === 'display' || type === 'filter' || type === 'export' ? window.sdDateThai(data) : (data || '');
    };
})();
</script>
