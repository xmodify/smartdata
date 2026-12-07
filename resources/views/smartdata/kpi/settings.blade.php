@extends('layouts.app')

@section('title', 'ตั้งค่า - Smart KPI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
    @include('smartdata.kpi.partials._styles')
@endpush

@section('content')
@php
    use App\Services\Kpi\KpiService as K;
    $user = auth()->user();
    $canManage = $user->canModule('kpi.settings', 'manage');
    $canCreate = $user->canModule('kpi.settings', 'create');
    $canEdit = $user->canModule('kpi.settings', 'edit');
    $canDelete = $user->canModule('kpi.settings', 'delete');
    $teamNames = $teams->pluck('name', 'code');
    $categoryNames = $categories->pluck('name', 'code');
    $ownerName = fn ($i) => $i->owner_type === 'team' ? ($teamNames[$i->owner_code] ?? $i->owner_code) : $i->owner_name;
@endphp
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', ['title' => 'ตั้งค่า Smart KPI', 'icon' => 'fa-sliders-h', 'subtitle' => 'กำหนดตัวชี้วัดประจำปี ผู้รับผิดชอบ และติดตามการส่งผล'])

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-3 mb-3">
        @foreach($summary as $label => [$count, $color])
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px;">
                    <small class="text-muted">{{ $label }}</small>
                    <div class="fs-3 fw-bold {{ $color }}">{{ number_format($count) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <ul class="nav nav-tabs kpi-tab">
        @foreach(['items' => ['ตัวชี้วัดประจำปี', 'fa-list-check'], 'strategy' => ['แผนยุทธศาสตร์', 'fa-compass'], 'teams' => ['รายชื่อทีมนำ', 'fa-users'], 'units' => ['รายชื่อหน่วยงาน', 'fa-sitemap'], 'categories' => ['หมวด', 'fa-tags'], 'tracking' => ['ติดตามการส่ง', 'fa-clock']] as $key => [$label, $icon])
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('kpi.settings', ['tab' => $key, 'year' => $year]) }}"><i class="fas {{ $icon }} me-1"></i>{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="tab-content bg-white border border-top-0 rounded-bottom-4 p-3 shadow-sm mb-3">
    @if($tab === 'items')
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach(['' => 'ทั้งหมด', 'org' => 'องค์กร', 'team' => 'ทีมนำ', 'unit' => 'หน่วยงาน'] as $key => $label)
                <a href="{{ route('kpi.settings', array_filter(['year' => $year, 'level' => $key])) }}"
                   class="btn btn-sm rounded-pill px-3 {{ $level === $key ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
                    {{ $label }} <span class="badge text-bg-light ms-1">{{ $levelCounts[$key] }}</span>
                </a>
            @endforeach
            @if($ownerOptions)
                <form method="GET" class="m-0">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <input type="hidden" name="level" value="{{ $level }}">
                    <select name="owner" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="เลือกเจ้าของ">
                        <option value="">{{ $level === 'team' ? 'ทุกทีม' : 'ทุกหน่วยงาน' }}</option>
                        @foreach($ownerOptions as $code => $name)
                            <option value="{{ $code }}" @selected($owner === (string) $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
                @if($canCreate)
                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('kpi.settings.copy') }}" data-confirm="คัดลอกตัวชี้วัดจากปีงบ {{ $year - 1 }} มาปีงบ {{ $year }} ใช่ไหม">
                            @csrf
                            <input type="hidden" name="budget_year" value="{{ $year }}">
                            <button class="btn btn-sm btn-outline-secondary">คัดลอกจากปีก่อน</button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#kpiExcelModal"><i class="fas fa-file-excel me-1"></i>นำเข้าจาก Excel</button>
                        <button type="button" class="btn btn-sm btn-primary kpi-open-item" id="kpiAddItem" data-url="{{ route('kpi.settings.items.create', array_filter(['year' => $year, 'owner' => $level === 'org' ? 'org:ORG' : ($owner !== '' ? $level . ':' . $owner : null)])) }}"><i class="fas fa-plus me-1"></i>เพิ่มตัวชี้วัด</button>
                    </div>
                @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 kpi-datatable" style="width: 100%" data-export-title="ตัวชี้วัด ปีงบประมาณ {{ $year }}">
                <thead><tr><th>ตัวชี้วัด</th><th>เจ้าของ</th><th>รอบ</th><th>เป้า</th><th>ผู้รับผิดชอบ</th><th class="no-export text-center">ทำรายการ</th></tr></thead>
                <tbody>
                    @foreach($levelItems as $item)
                        @php
                            $t = $item->template;
                            $target = K::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels);
                            $category = $categoryNames[$item->category_code] ?? null;
                        @endphp
                        <tr class="{{ $item->active === 'Y' ? '' : 'opacity-50' }}">
                            <td>
                                @foreach($item->kpi_strategy_badges ?? [] as $sb)
                                    <span class="badge text-white me-1" style="background:{{ $sb['strategy_color'] }}">{{ $sb['sp_code'] ?: $sb['strategy_code'] }}</span>
                                    @if($sb['is_focus'])<span class="badge text-bg-warning me-1">★ เข็มมุ่ง</span>@endif
                                @endforeach
                                <a href="{{ route('kpi.show', $item) }}" class="text-decoration-none fw-semibold kpi-open-result">{{ $t->name }}</a>
                                @if($item->active !== 'Y')<span class="badge bg-secondary">ยกเลิกใช้</span>@endif
                                @if($category)<div class="small text-muted">{{ $category }}</div>@endif
                            </td>
                            <td><span class="badge rounded-pill kpi-owner-badge">{{ $ownerName($item) }}</span></td>
                            <td class="text-nowrap">{{ K::FREQUENCIES[$t->frequency] ?? '' }}</td>
                            <td class="text-nowrap">
                                @if($item->target_op)<span class="fw-semibold">{{ $target }}</span>@else<span class="text-muted">ไม่กำหนด</span>@endif
                            </td>
                            <td>
                                @forelse($item->users as $person)
                                    <span class="badge rounded-pill text-bg-light border fw-normal">{{ $person->name }}</span>
                                @empty
                                    <span class="badge rounded-pill text-bg-warning fw-normal">ยังไม่กำหนด</span>
                                @endforelse
                            </td>
                            <td class="text-center">@include('smartdata.kpi.partials._item_actions', ['item' => $item, 'full' => true])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($tab === 'strategy')
        @include('smartdata.kpi.partials._settings_strategy')
    @elseif(in_array($tab, ['teams', 'units', 'categories']))
        @php
            $isTeam = $tab === 'teams';
            [$rows, $noun, $listTitle, $nameLabel] = match ($tab) {
                'teams' => [$teams, 'ทีมนำ', 'รายชื่อทีมนำ', 'ชื่อย่อทีม'],
                'units' => [$unitRows, 'หน่วยงาน', 'รายชื่อหน่วยงาน', 'ชื่อหน่วยงาน'],
                default => [$categories, 'หมวด', 'หมวดตัวชี้วัด', 'ชื่อหมวด'],
            };
            $base = 'kpi.settings.' . $tab;
        @endphp
        <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                @if($canCreate)
                    @if($tab === 'units')
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#kpiImportModal">
                            <i class="fas fa-download me-1"></i>ดึงจาก Backoffice
                        </button>
                    @endif
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#kpiMasterModal"
                            data-url="{{ route($base . '.store') }}" data-method="POST" data-title="เพิ่ม{{ $noun }}">
                        <i class="fas fa-plus me-1"></i>เพิ่ม{{ $noun }}
                    </button>
                @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 kpi-datatable" style="width: 100%" data-export-title="{{ $listTitle }}">
                <thead>
                    <tr>
                        <th style="width: 8%">ลำดับ</th>
                        <th>{{ $isTeam ? 'ชื่อย่อ' : $nameLabel }}</th>
                        @if($isTeam)<th>ชื่อเต็ม</th>@endif
                        @if($tab === 'units')<th>ที่มา</th>@endif
                        <th class="no-export text-center">ทำรายการ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->sort_order }}</td>
                            <td>{{ $row->name }}</td>
                            @if($isTeam)<td>{{ $row->full_name ?: '-' }}</td>@endif
                            @if($tab === 'units')
                                <td><span class="badge rounded-pill {{ ctype_digit($row->code) ? 'kpi-owner-badge' : 'text-bg-light border' }}">{{ ctype_digit($row->code) ? 'Backoffice' : 'เพิ่มเอง' }}</span></td>
                            @endif
                            <td class="text-center">
                                @if($canEdit || $canDelete)
                                    @include('smartdata.kpi.partials._actions_open')
                                        @if($canEdit)
                                            <li>
                                                <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#kpiMasterModal"
                                                        data-url="{{ route($base . '.update', $row) }}" data-method="PUT" data-title="แก้ไข{{ $noun }}"
                                                        data-name="{{ $row->name }}" data-full-name="{{ $row->full_name }}" data-sort="{{ $row->sort_order }}">
                                                    <i class="fas fa-pen-to-square fa-fw me-2 text-primary"></i>แก้ไข
                                                </button>
                                            </li>
                                        @endif
                                        @if($canDelete)
                                            <li>
                                                <form method="POST" action="{{ route($base . '.destroy', $row) }}" data-confirm="ลบ {{ $row->name }} ใช่ไหม">
                                                    @csrf @method('DELETE')
                                                    <button class="dropdown-item py-2 text-danger"><i class="fas fa-trash-alt fa-fw me-2"></i>ลบ</button>
                                                </form>
                                            </li>
                                        @endif
                                    @include('smartdata.kpi.partials._actions_close')
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="modal fade" id="kpiMasterModal" tabindex="-1" aria-labelledby="kpiMasterTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    @csrf
                    <input type="hidden" name="_method" value="POST">
                    <div class="modal-header kpi-modal-header border-0">
                        <h5 class="modal-title fw-bold" id="kpiMasterTitle"></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">{{ $nameLabel }}</label>
                            <input name="name" class="form-control" required maxlength="{{ $isTeam ? 50 : 255 }}">
                        </div>
                        @if($isTeam)
                            <div class="mb-3">
                                <label class="form-label">ชื่อเต็ม</label>
                                <input name="full_name" class="form-control" maxlength="255">
                            </div>
                        @endif
                        <div>
                            <label class="form-label">ลำดับแสดง</label>
                            <input name="sort_order" type="number" min="0" max="999" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-1"></i> บันทึก</button>
                    </div>
                </form>
            </div>
        </div>

        @if($tab === 'units' && $canCreate)
            <div class="modal fade" id="kpiImportModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <form method="POST" action="{{ route('kpi.settings.units.import') }}" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                        @csrf
                        <div class="modal-header kpi-modal-header border-0">
                            <h5 class="modal-title fw-bold"><i class="fas fa-download me-2"></i>ดึงหน่วยงานจาก Backoffice</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
                        </div>
                        <div class="modal-body">
                            @if($importable)
                                <input type="search" class="form-control mb-2 kpi-import-search" placeholder="ค้นหาหน่วยงาน">
                                <label class="d-block fw-bold border-bottom pb-2 mb-1">
                                    <input type="checkbox" class="form-check-input me-2 kpi-import-all">เลือกทั้งหมดที่แสดง
                                </label>
                                @foreach($importable as $code => $name)
                                    <label class="d-block py-1 kpi-import-row">
                                        <input type="checkbox" class="form-check-input me-2" name="codes[]" value="{{ $code }}">{{ $name }}
                                    </label>
                                @endforeach
                            @else
                                <div class="text-muted">ไม่มีหน่วยงานใหม่ให้นำเข้า (นำเข้าครบแล้ว หรือต่อ Backoffice ไม่ได้)</div>
                            @endif
                        </div>
                        <div class="modal-footer border-0 bg-light">
                            <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                            @if($importable)<button class="btn btn-primary rounded-pill px-4"><i class="fas fa-download me-1"></i> นำเข้า</button>@endif
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @else
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="small text-muted">
                <i class="fas fa-bell me-1 text-warning"></i>แจ้งเตือนอัตโนมัติผ่าน MOPH Alert วันที่ 1, 8 และ 11 ของเดือน เวลา 08:30 น. (รวม 1 ข้อความต่อคน)
            </div>
            @if($canEdit)
                <form method="POST" action="{{ route('kpi.settings.notify') }}" class="m-0"
                      data-confirm="ส่งแจ้งเตือน MOPH Alert ถึงผู้รับผิดชอบ {{ $notifySummary['recipients'] }} คน (รวม {{ $notifySummary['items_with_users'] }} ตัวชี้วัดที่ค้างส่ง) ใช่ไหม">
                    @csrf
                    <input type="hidden" name="budget_year" value="{{ $year }}">
                    <button class="btn btn-sm btn-warning text-dark fw-semibold" @disabled($notifySummary['recipients'] === 0)
                            title="{{ $notifySummary['recipients'] === 0 ? 'ยังไม่มีรายการค้างส่งที่กำหนดผู้รับผิดชอบ' : 'ส่งแจ้งเตือนผ่านแอปหมอพร้อมและ LINE หมอพร้อม' }}">
                        <i class="fas fa-bell me-1"></i>แจ้งเตือนค้างส่งทั้งหมด
                        @if($notifySummary['recipients'] > 0)
                            <span class="badge text-bg-light ms-1">{{ $notifySummary['recipients'] }} คน</span>
                        @endif
                    </button>
                </form>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 kpi-datatable" style="width: 100%" data-export-title="ติดตามการส่ง KPI ปีงบประมาณ {{ $year }}">
                <thead><tr><th>ตัวชี้วัด</th><th>เจ้าของ</th><th>ผู้รับผิดชอบ</th><th>รอบที่ค้าง</th><th class="no-export text-center">ทำรายการ</th></tr></thead>
                <tbody>
                    @foreach($tracking as $row)
                        <tr>
                            <td><a href="{{ route('kpi.show', $row['item']) }}" class="text-decoration-none fw-semibold kpi-open-result">{{ $row['item']->template->name }}</a></td>
                            <td><span class="badge rounded-pill kpi-owner-badge">{{ $ownerName($row['item']) }}</span></td>
                            <td>{!! $row['item']->users->isEmpty() ? '<span class="badge rounded-pill text-bg-warning fw-normal">ยังไม่กำหนด</span>' : e($row['item']->users->pluck('name')->implode(', ')) !!}</td>
                            <td data-order="{{ collect($row['missing'])->first()?->format('Y-m-d') }}">{{ collect($row['missing'])->map(fn ($p) => K::periodLabel($p, $row['item']->template->frequency))->implode(', ') }}</td>
                            <td class="text-center">@include('smartdata.kpi.partials._item_actions', ['item' => $row['item'], 'full' => false, 'notify' => true])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    </div>

    @include('smartdata.kpi.partials._modal_host')
    @if($tab === 'items' && $canCreate)
        @include('smartdata.kpi.partials._import_modal')
    @endif

    @unless($canManage)
        <div class="small text-muted">คุณดูได้อย่างเดียว การเพิ่ม/แก้ไข/ลบ ต้องได้รับสิทธิ์ที่เมนู "ตั้งค่า" ของ Smart KPI</div>
    @endunless
</div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            $('.kpi-datatable').each(function() {
                $(this).DataTable({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success',
                        title: $(this).data('export-title'),
                        exportOptions: { columns: ':not(.no-export)' }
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
                    order: [],
                    columnDefs: [{ orderable: false, targets: 'no-export' }],
                    pageLength: 10,
                    responsive: true
                });
            });
        });
    </script>
    <script>
        // หน้าต่างเพิ่ม/แก้ไข ใช้ร่วมกันของแท็บทีมนำและหมวด
        document.getElementById('kpiMasterModal')?.addEventListener('show.bs.modal', e => {
            const data = e.relatedTarget.dataset;
            const form = e.target.querySelector('form');
            form.reset();
            form.action = data.url;
            form.elements._method.value = data.method;
            form.elements.name.value = data.name || '';
            if (form.elements.full_name) form.elements.full_name.value = data.fullName || '';
            form.elements.sort_order.value = data.sort || 0;
            e.target.querySelector('.modal-title').textContent = data.title;
        });

        // ผูกที่ document เพราะ DataTables ถอดแถวหน้าอื่นออกจาก DOM
        document.addEventListener('submit', e => {
            const form = e.target.closest('form[data-confirm]');
            if (!form) return;
            e.preventDefault();
            Swal.fire({ icon: 'question', text: form.dataset.confirm, showCancelButton: true, confirmButtonText: 'ตกลง', cancelButtonText: 'ยกเลิก' })
                .then(result => result.isConfirmed && form.submit());
        });
    </script>
@endpush
