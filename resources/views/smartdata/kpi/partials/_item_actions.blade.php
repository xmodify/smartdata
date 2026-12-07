{{-- เมนู "ทำรายการ" ของตัวชี้วัด 1 ตัว — $full = มีคัดลอก/ลบ (หน้าตั้งค่า) ต้อง include _modal_host ในหน้าด้วย --}}
@php
    $me = auth()->user();
    $canEdit = $me->canModule('kpi.settings', 'edit');
    $canEntry = $item->active === 'Y' && ($me->canModule('kpi.settings', 'manage') || $item->users->contains('id', $me->id));
@endphp
@include('smartdata.kpi.partials._actions_open')
    <li><a class="dropdown-item py-2 kpi-open-result" href="{{ route('kpi.show', $item) }}"><i class="fas fa-chart-column fa-fw me-2 text-info"></i>ดูผลการดำเนินงาน</a></li>
    @if($canEntry)
        <li><button type="button" class="dropdown-item py-2 kpi-open-entry" data-url="{{ route('kpi.show', [$item, 'modal' => 'entry']) }}"><i class="fas fa-table fa-fw me-2 text-success"></i>กรอกผล</button></li>
    @endif
    @if($canEdit)
        <li><button type="button" class="dropdown-item py-2 kpi-open-item" data-url="{{ route('kpi.settings.items.edit', $item) }}"><i class="fas fa-pen-to-square fa-fw me-2 text-primary"></i>แก้ไข / กำหนดผู้รับผิดชอบ</button></li>
    @endif
    @if(!empty($notify) && $canEdit && $item->users->isNotEmpty())
        <li>
            <form method="POST" action="{{ route('kpi.settings.items.notify', $item) }}" data-confirm="ส่งแจ้งเตือน MOPH Alert ไปยังผู้รับผิดชอบตัวชี้วัดนี้ ({{ $item->users->count() }} คน) ใช่ไหม">
                @csrf
                <button class="dropdown-item py-2 text-warning-emphasis"><i class="fas fa-bell fa-fw me-2 text-warning"></i>แจ้งเตือนผู้รับผิดชอบ (MOPH Alert)</button>
            </form>
        </li>
    @endif
    @if(!empty($full))
        @if($me->canModule('kpi.settings', 'create'))
            <li><button type="button" class="dropdown-item py-2 kpi-open-item" data-url="{{ route('kpi.settings.items.create', ['year' => $item->budget_year, 'copy' => $item->id]) }}"><i class="fas fa-copy fa-fw me-2 text-success"></i>คัดลอกเป็นตัวใหม่</button></li>
        @endif
        @if($me->canModule('kpi.settings', 'delete'))
            @php
                [$label, $color, $icon] = match (true) {
                    $item->results->isEmpty() => ['ลบ', 'danger', 'fa-trash-alt'],
                    $item->active === 'Y' => ['ยกเลิกใช้', 'warning', 'fa-ban'],
                    default => ['ใช้อีกครั้ง', 'success', 'fa-check'],
                };
            @endphp
            <li><hr class="dropdown-divider"></li>
            <li>
                <form method="POST" action="{{ route('kpi.settings.items.destroy', $item) }}" data-confirm="{{ $label }}ตัวชี้วัดนี้ใช่ไหม">
                    @csrf @method('DELETE')
                    <button class="dropdown-item py-2 text-{{ $color }}"><i class="fas {{ $icon }} fa-fw me-2"></i>{{ $label }}</button>
                </form>
            </li>
        @endif
    @endif
@include('smartdata.kpi.partials._actions_close')
