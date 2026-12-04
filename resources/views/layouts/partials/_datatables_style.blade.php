{{--
    SmartData DataTables Standard Style (docs/standards/datatables_standard.md)
    โหลดอัตโนมัติจาก layouts.module และ layouts.hub — ห้ามคัดลอก CSS ชุดนี้ไปใส่ในหน้าอีก
    ถ้าหน้าไหนต้องการต่างจากมาตรฐาน ให้เขียน override เฉพาะจุดใน @push('styles') ของหน้านั้น
--}}
<style>
    /* ช่องเลือกจำนวนแถว และช่องค้นหา */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
        padding: 0.2rem 0.6rem !important;
        outline: none !important;
        font-size: 0.8rem !important;
    }

    /* ปุ่ม Excel (สีเขียว) */
    .dt-buttons .btn-success {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: #ffffff !important;
        border-radius: 0.4rem !important;
        font-weight: 500 !important;
        padding: 0.25rem 0.6rem !important;
        font-size: 0.75rem !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.4rem !important;
        box-shadow: 0 2px 4px rgba(25, 135, 84, 0.2) !important;
    }

    /* Pagination */
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #4e73df !important;
        color: white !important;
        border: 1px solid #4e73df !important;
        border-radius: 0.5rem !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background: #f8f9fc !important;
        color: #4e73df !important;
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
    }

    /* หัวตาราง */
    table.dataTable thead th {
        background-color: #f8f9fc !important;
        color: #4e73df !important;
        font-weight: 700 !important;
        border-bottom: 2px solid #e3e6f0 !important;
        font-size: 0.85rem !important;
    }

    .dataTables_wrapper .dataTables_filter {
        margin-bottom: 0rem;
    }

    .dataTables_wrapper .dataTables_filter label {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 0;
        font-size: 0.85rem;
    }

    .dt-buttons {
        margin-bottom: 0 !important;
        display: flex !important;
        align-items: center !important;
    }
</style>
