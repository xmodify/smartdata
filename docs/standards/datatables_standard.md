# มาตรฐานการใช้งาน DataTables (Premium Style Guide)

เอกสารฉบับนี้ใช้สำหรับอ้างอิงรูปแบบและโครงสร้างในการสร้างตารางรายงานด้วย **DataTables** ให้มีหน้าตาและสไตล์ที่ตรงกันทั่งทั้งโครงการ (Premium UI/UX)

**หน้าอ้างอิง (ต้นแบบที่ถูกต้อง):** `resources/views/hosxp/stats/top20_opd.blade.php` — แถวบน: `แสดง [10] รายการ` (ซ้าย) · `ค้นหา: [ช่องขอบมน]` + ปุ่ม **Excel สีเขียว** (ขวา), แถวล่าง: `แสดง 1 ถึง 10 จากทั้งหมด N รายการ` (ซ้าย) · `ก่อนหน้า [1] 2 ถัดไป` ปุ่มหน้าปัจจุบันสีน้ำเงินขอบมน (ขวา)

### กฎบังคับ (ห้ามดัดแปลง)
1. **ห้ามคัดลอก CSS มาตรฐานไปใส่ในหน้า** — CSS โหลดอัตโนมัติจาก layout แล้ว (ดูข้อ 1) ทุกหน้าที่ `@extends('layouts.module' / 'layouts.app' / 'layouts.admin')` ได้สไตล์นี้ทันที
2. ปุ่ม Excel ใช้ `className: 'btn btn-success'` เท่านั้น — **ห้ามเติม `btn-sm` หรือคลาสอื่น** (ขนาดถูกคุมด้วย CSS แล้ว)
3. ใช้ค่า `dom` และ `language` ตามข้อ 3 แบบคัดลอกตรงตัว — ห้ามสลับตำแหน่ง `l` / `f` / `B` / `i` / `p`
4. ข้อความปุ่มต้องเป็น `<i class="fa-solid fa-file-excel me-1"></i> Excel`
5. ตารางที่มีคอลัมน์ปุ่มจัดการ (แก้ไข/ลบ) ให้ตัดออกจากไฟล์ Excel ด้วย `exportOptions` (ดูข้อ 4)

---

## 1. CSS (โหลดอัตโนมัติ — ไม่ต้องใส่ในหน้า)

CSS มาตรฐานอยู่ที่ **`resources/views/layouts/partials/_datatables_style.blade.php`** และถูก `@include` ใน `layouts/module.blade.php` กับ `layouts/hub.blade.php` (ก่อน `@stack('styles')`) — แก้หน้าตา DataTables ทั้งระบบที่ไฟล์นี้ไฟล์เดียว

ครอบคลุม: ช่องเลือกจำนวนแถว/ช่องค้นหา (ขอบมน), ปุ่ม Excel สีเขียว `#198754`, Pagination หน้าปัจจุบันสีน้ำเงิน `#4e73df`, หัวตาราง (`thead`) พื้น `#f8f9fc` ตัวอักษรน้ำเงิน, การจัดวาง label ค้นหาและ `.dt-buttons`

### ธีมสีเฉพาะโมดูล (ถ้าจำเป็นจริง ๆ)
เขียน **เฉพาะ property ที่ต่างจากมาตรฐาน** ใน `@push('styles')` ของหน้านั้น (โหลดหลัง layout จึงชนะเสมอ) — ห้ามคัดลอกทั้งชุดมาใหม่ เช่น
```css
/* ธีมสีแดงของหน้าข้อมูลการเสียชีวิต */
.dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #e74a3b !important; border-color: #e74a3b !important; }
table.dataTable thead th { color: #e74a3b !important; }
```
ตัวอย่างโมดูลที่มีธีมเฉพาะ: `hosxp/death/*` (แดง), `hosxp/dent/*` (ม่วง), `hosxp/lr/index` (ชมพู), `smartdata/welfare` (เขียวอมฟ้า)

---

## 2. โครงสร้าง HTML (ตารางและการ์ดครอบ)

ใช้คลาส `table table-hover align-middle` โดย**ไม่ต้องใส่ `table-bordered`** เพื่อป้องกันไม่ให้มีขอบแนวตั้ง และใส่ `style="width: 100%"` เพื่อรองรับการแสดงผลแบบ Responsive

```html
<div class="card border-0 shadow-sm" style="border-radius: 15px;">
    <div class="card-header bg-light py-3 border-0" style="border-radius: 16px 16px 0 0;">
        <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-table me-2"></i>หัวข้อตารางรายงาน</h6>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="table-standard-id" style="width: 100%">
                <thead>
                    <tr>
                        <th style="width: 5%">อันดับ</th>
                        <th>รหัสโรค</th>
                        <th>ชื่อรายงาน</th>
                        <th class="text-end">จำนวน</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $index => $row)
                        <tr>
                            <!-- การแสดง Badge มงกุฎสำหรับอันดับ 1, 2, 3 -->
                            <td class="text-center fw-bold text-muted">
                                @if ($index < 3 && $row->sum > 0)
                                    <span class="badge rounded-pill bg-warning text-dark px-2">
                                        <i class="fas fa-crown"></i> {{ $index + 1 }}
                                    </span>
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary px-2">{{ $row->code }}</span></td>
                            <td>{{ $row->name }}</td>
                            <td class="text-end fw-bold text-primary">{{ number_format($row->sum) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
```

---

## 3. JavaScript การตั้งค่า (Initialization)

กำหนดโครงสร้างการจัดวางปุ่ม Excel และเมนูกรองด้วย `dom` รวมถึงใช้ภาษาไทยสำหรับคำอธิบายตาราง

```javascript
$(document).ready(function() {
    $('#table-standard-id').DataTable({
        // จัดการ Layout: แสดงหน้า (ซ้าย), ค้นหา & ปุ่ม Excel (ขวาคู่กัน)
        // flex-wrap + gap: บนเดสก์ท็อปหน้าตาเหมือนเดิม แต่บนมือถือขึ้นบรรทัดใหม่แทนการล้นจอ (ตาม GEMINI.md ข้อ 3)
        dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
            className: 'btn btn-success',
            title: 'ชื่อไฟล์เมื่อดาวน์โหลด',
            messageTop: 'ช่วงวันที่: จากระบบหรือตัวกรอง'
        }],
        language: {
            search: "ค้นหา:",
            lengthMenu: "แสดง _MENU_ รายการ",
            info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
            infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
            zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
            emptyTable: "ไม่มีข้อมูล",
            paginate: {
                previous: "ก่อนหน้า",
                next: "ถัดไป"
            }
        },
        pageLength: 10,
        responsive: true
    });
});
```

---

## 4. กรณีพิเศษ

### 4.1 ตัดคอลัมน์ปุ่มจัดการออกจาก Excel
```javascript
buttons: [{
    extend: 'excelHtml5',
    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
    className: 'btn btn-success',
    title: 'ชื่อไฟล์',
    exportOptions: { columns: ':not(.no-export)' }   // ใส่ class="no-export" ที่ <th> คอลัมน์ปุ่ม
}],
```

### 4.2 ตารางอยู่ในแท็บที่ซ่อนอยู่ (Bootstrap tabs)
DataTables คำนวณความกว้างคอลัมน์ผิดเมื่อสร้างตอนแท็บถูกซ่อน — ให้ปรับใหม่เมื่อเปิดแท็บ:
```javascript
$('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
    $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
});
```

### 4.3 ไฟล์ที่ต้องโหลด
```html
@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
@endpush
```


---

## 5. การแสดงวันที่ไทยในตาราง

รูปแบบมาตรฐาน: **`26 พ.ย. 2569`** (วัน เดือนย่อไทย ปี พ.ศ.) — ถ้ามีเวลาต่อท้าย `26 พ.ย. 2569 14:05`, ไม่มีค่าแสดง `-`
ต้องแสดงวันที่ไทย แต่ **เรียงลำดับด้วยวันที่จริง (Y-m-d)** เสมอ — ห้ามให้ DataTables เรียงจากข้อความไทย

### 5.1 ตารางที่สร้างจาก Blade (ข้อมูลอยู่ใน HTML)
ใช้ helper `DateThai()` (`app/Helpers/helpers.php`) คู่กับ `data-order`:
```blade
<td data-order="{{ $row->dchdate }}">{{ DateThai($row->dchdate) }}</td>
```

### 5.2 ตารางที่โหลดข้อมูลด้วย AJAX / JavaScript
ใช้ฟังก์ชันกลาง `sdDtDateThai` (โหลดอัตโนมัติจาก `layouts/partials/_date_thai_js.blade.php` ผ่าน `layouts.module` / `layouts.hub`) — **ห้ามเขียนฟังก์ชันแปลงวันที่ไทยเองในหน้า**:
```javascript
columns: [
    { data: 'dchdate', render: sdDtDateThai },   // แสดงไทย · เรียง/ค้นหาด้วยค่าเดิม
],
```
ถ้าต้องแปลงนอก DataTables ใช้ `sdDateThai(value)` ซึ่งให้ผลเหมือน `DateThai()` ฝั่ง PHP

ตัวอย่าง: `resources/views/smartdata/mra/ipd/index.blade.php` (แท็บ "เคสที่ตรวจแล้ว" = แบบ 5.1, แท็บ "สุ่ม / ค้นหาเคส" = แบบ 5.2)
