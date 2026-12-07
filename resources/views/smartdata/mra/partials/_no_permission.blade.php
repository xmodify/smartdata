{{-- ปุ่มที่ผู้ใช้ไม่มีสิทธิ์: ใส่ data-mra-deny="สิ่งที่ทำ" แล้วกดจะแจ้งเตือนแทนการทำงาน --}}
<script>
document.addEventListener('click', e => {
    const el = e.target.closest('[data-mra-deny]');
    if (!el) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    Swal.fire({
        icon: 'info',
        title: 'ไม่ได้รับสิทธิ์',
        text: `คุณไม่ได้รับสิทธิ์${el.dataset.mraDeny}{{ $label }} กรุณาติดต่อผู้ดูแลระบบ`,
        confirmButtonText: 'ตกลง',
    });
}, true);
</script>
