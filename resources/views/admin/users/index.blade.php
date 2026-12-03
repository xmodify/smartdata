@extends('layouts.admin')

@section('title', 'จัดการผู้ใช้งานและสิทธิ์ - SmartData')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
<style>
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
        padding: 0.2rem 0.6rem !important;
        outline: none !important;
        font-size: 0.8rem !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: linear-gradient(135deg, #13855c 0%, #17a6a7 100%) !important;
        color: white !important;
        border: none !important;
        border-radius: 0.5rem !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background: #f8f9fc !important;
        color: #13855c !important;
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
    }
    table.dataTable thead th {
        background-color: #f8fafc !important;
        color: #13855c !important;
        font-weight: 700 !important;
        border-bottom: 2px solid #dee2e6 !important;
        font-size: 0.85rem !important;
    }
    .nav-pills .nav-link {
        color: #6c757d;
        font-weight: 600;
        border-radius: 50px;
        padding: 0.5rem 1.25rem;
        transition: all 0.2s ease-in-out;
    }
    .nav-pills .nav-link.active {
        background: linear-gradient(135deg, #13855c 0%, #17a6a7 100%) !important;
        color: #fff;
        box-shadow: 0 4px 10px rgba(19, 133, 92, 0.2);
    }
    .mod-pill {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }
    .perm-chip {
        font-size: 0.66rem;
        font-weight: 700;
        padding: 2px 6px;
        border-radius: 6px;
        display: inline-block;
    }
</style>
@endpush

@section('content')
@php
    $modulesMeta = $assignableModules->map(function ($m) {
        return [
            'id' => $m->id,
            'code' => $m->code,
            'name' => $m->short_name ?: $m->name,
            'icon' => $m->icon,
            'color' => $m->color,
            'subs' => $m->activeSubModules
                ->reject(fn ($s) => $s->code === 'welfare.my_claims')
                ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'code' => $s->code,
                    'name' => $s->name,
                    'group' => $s->group_label,
                    'icon' => $s->icon,
                    'has_crud' => (bool) $s->has_crud,
                ];
            })->values()->all(),
        ];
    })->values()->all();
@endphp

<div class="container-fluid">
    <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-users-cog me-2 text-success"></i>จัดการผู้ใช้งานและสิทธิ์โมดูล
            </h4>
            <small class="text-muted">กำหนดสิทธิ์การเข้าถึงโมดูลหลัก โมดูลย่อย และสิทธิ์ เพิ่ม/แก้ไข/ลบ ให้ผู้ใช้แต่ละราย</small>
        </div>
        <button class="btn btn-success shadow-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addUserModal" id="btnOpenAddUser">
            <i class="fas fa-user-plus me-2"></i>เพิ่มผู้ใช้งาน
        </button>
    </div>

    {{-- Tabs --}}
    <div class="mb-3">
        <ul class="nav nav-pills gap-2" id="userTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="active-tab" data-bs-toggle="tab" data-bs-target="#active-users" type="button" role="tab" aria-controls="active-users" aria-selected="true">
                    <i class="fas fa-check-circle me-1"></i>เปิดใช้งาน ({{ $users->where('active', 'Y')->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending-users" type="button" role="tab" aria-controls="pending-users" aria-selected="false">
                    <i class="fas fa-clock me-1"></i>รอเปิดใช้งาน ({{ $users->where('active', 'N')->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden p-4">
        <div class="tab-content" id="userTabsContent">
            @foreach([
                ['id' => 'active-users', 'tableId' => 'tableActiveUsers', 'active' => true, 'list' => $users->where('active', 'Y'), 'statusHtml' => '<span class="badge bg-success-subtle text-success rounded-pill px-3"><i class="fas fa-check-circle me-1"></i>ใช้งานอยู่</span>'],
                ['id' => 'pending-users', 'tableId' => 'tablePendingUsers', 'active' => false, 'list' => $users->where('active', 'N'), 'statusHtml' => '<span class="badge bg-secondary-subtle text-secondary rounded-pill px-3"><i class="fas fa-times-circle me-1"></i>ปิดใช้งาน</span>'],
            ] as $tab)
            <div class="tab-pane fade {{ $tab['active'] ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 w-100" id="{{ $tab['tableId'] }}">
                        <thead class="bg-light">
                            <tr>
                                <th class="px-3 py-3">#</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th>Username</th>
                                <th>โมดูลที่เข้าถึงได้</th>
                                <th>ระดับผู้ใช้</th>
                                <th>สถานะ</th>
                                <th class="text-center px-3">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $i = 1; @endphp
                            @foreach($tab['list'] as $user)
                            @php
                                $subByMod = $user->sysSubModules->groupBy('module_id');
                                $subPermsPayload = $user->sysSubModules->map(function ($s) {
                                    return [
                                        'sub_module_id' => $s->id,
                                        'can_create'    => (bool) ($s->pivot->can_create ?? false),
                                        'can_edit'      => (bool) ($s->pivot->can_edit ?? false),
                                        'can_delete'    => (bool) ($s->pivot->can_delete ?? false),
                                    ];
                                })->values()->all();

                                $userPayload = [
                                    'id'            => $user->id,
                                    'name'          => $user->name,
                                    'email'         => $user->email,
                                    'username'      => $user->username,
                                    'role'          => $user->role,
                                    'active'        => $user->active,
                                    'allow_copilot' => $user->allow_copilot ?? 'N',
                                    'module_ids'    => $user->sysModules->pluck('id')->values()->all(),
                                    'sub_perms'     => $subPermsPayload,
                                ];
                            @endphp
                            <tr>
                                <td class="px-3">{{ $i++ }}</td>
                                <td>
                                    <div class="fw-bold">{{ $user->name }}</div>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </td>
                                <td><code>{{ $user->username }}</code></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @if($user->role === 'admin')
                                            <span class="mod-pill" style="background: #33415518; color: #334155; border: 1px solid #33415533;">
                                                <i class="fas fa-shield-halved"></i> ทุกโมดูล (Admin)
                                            </span>
                                        @else
                                            @forelse($user->sysModules as $mod)
                                                @php
                                                    $modSubs = $subByMod->get($mod->id);
                                                    $subNames = $modSubs ? $modSubs->map(function ($s) {
                                                        $acts = [];
                                                        if ($s->pivot->can_create ?? false) $acts[] = 'เพิ่ม';
                                                        if ($s->pivot->can_edit ?? false) $acts[] = 'แก้';
                                                        if ($s->pivot->can_delete ?? false) $acts[] = 'ลบ';
                                                        return $s->name . ($acts ? ' [' . implode('/', $acts) . ']' : '');
                                                    })->implode(', ') : '';
                                                @endphp
                                                <span class="mod-pill"
                                                      style="background: {{ $mod->color }}18; color: {{ $mod->color }}; border: 1px solid {{ $mod->color }}33;"
                                                      @if($modSubs) title="สิทธิ์โมดูลย่อย: {{ $subNames }}" @endif>
                                                    <i class="{{ $mod->icon }}"></i>
                                                    {{ $mod->short_name ?: $mod->name }}
                                                    @if($modSubs)
                                                        <span class="badge rounded-pill ms-1" style="background: {{ $mod->color }}; color: #fff; font-size: 0.62rem;">{{ $modSubs->count() }} ย่อย</span>
                                                    @endif
                                                </span>
                                            @empty
                                                <span class="text-muted small">ยังไม่ได้กำหนดโมดูล</span>
                                            @endforelse
                                        @endif

                                        @if($user->hasAccessCopilot())
                                            <span class="mod-pill bg-info-subtle text-primary border border-info-subtle">
                                                <img src="{{ asset('images/logo.png') }}" class="rounded-circle" style="width: 13px; height: 13px; object-fit: contain;"> Copilot
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($user->role === 'admin')
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3">Administrator</span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">User</span>
                                    @endif
                                </td>
                                <td>{!! $tab['statusHtml'] !!}</td>
                                <td class="px-3 text-center">
                                    <div class="btn-group shadow-sm">
                                        <button class="btn btn-white btn-sm edit-user"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal"
                                            data-user='@json($userPayload)'
                                            title="แก้ไขข้อมูลและสิทธิ์โมดูล">
                                            <i class="fas fa-edit text-primary"></i>
                                        </button>
                                        <form action="{{ route('admin.users.reset_password', $user) }}" method="POST" class="d-inline reset-password-form">
                                            @csrf
                                            @method('PUT')
                                            <button type="button" class="btn btn-white btn-sm btn-reset-password" title="รีเซ็ตรหัสผ่านเป็น 12345678">
                                                <i class="fas fa-key text-warning"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline delete-user-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-white btn-sm btn-delete-user" title="ลบผู้ใช้งาน">
                                                <i class="fas fa-trash-alt text-danger"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Modals (Add/Edit) -->
@include('admin.users.modals')

@endsection

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script>
    $(document).ready(function() {
        const MODULES_META = @json($modulesMeta);
        const MODULE_BY_ID = {};
        const SUB_BY_ID = {};
        MODULES_META.forEach(m => {
            MODULE_BY_ID[m.id] = m;
            (m.subs || []).forEach(s => {
                SUB_BY_ID[s.id] = Object.assign({}, s, { module_id: m.id });
            });
        });

        // Each item: { sub_module_id: number, can_create: bool, can_edit: bool, can_delete: bool }
        const subState = {
            add:  { items: [], editingIndex: -1 },
            edit: { items: [], editingIndex: -1 },
        };

        function updateCrudBarVisibility(prefix, subId, presetFlags = null) {
            const bar = document.getElementById(`${prefix}_crud_bar`);
            const cbCreate = document.getElementById(`${prefix}_crud_create`);
            const cbEdit   = document.getElementById(`${prefix}_crud_edit`);
            const cbDelete = document.getElementById(`${prefix}_crud_delete`);
            const sub = SUB_BY_ID[Number(subId)];

            if (sub && sub.has_crud) {
                bar.classList.remove('d-none');
                if (presetFlags) {
                    cbCreate.checked = !!presetFlags.can_create;
                    cbEdit.checked   = !!presetFlags.can_edit;
                    cbDelete.checked = !!presetFlags.can_delete;
                } else {
                    cbCreate.checked = false;
                    cbEdit.checked   = false;
                    cbDelete.checked = false;
                }
            } else {
                bar.classList.add('d-none');
                cbCreate.checked = false;
                cbEdit.checked   = false;
                cbDelete.checked = false;
            }
        }

        function populateChildDropdown(prefix, moduleId, selectedSubId = '', presetFlags = null) {
            const childSel = document.getElementById(`${prefix}_sub_child_select`);
            childSel.innerHTML = '';

            if (!moduleId || !MODULE_BY_ID[moduleId]) {
                childSel.disabled = true;
                childSel.innerHTML = '<option value="">-- เลือกโมดูลหลักก่อน --</option>';
                updateCrudBarVisibility(prefix, '');
                return;
            }

            const subs = MODULE_BY_ID[moduleId].subs || [];
            childSel.disabled = false;
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = '-- เลือกโมดูลย่อย --';
            childSel.appendChild(defaultOpt);

            const groups = {};
            subs.forEach(s => {
                const g = s.group || 'ทั่วไป';
                if (!groups[g]) groups[g] = [];
                groups[g].push(s);
            });

            const groupNames = Object.keys(groups);
            const buildOption = (s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.name + (s.has_crud ? ' ★' : '');
                if (String(s.id) === String(selectedSubId)) opt.selected = true;
                return opt;
            };

            if (groupNames.length <= 1) {
                subs.forEach(s => childSel.appendChild(buildOption(s)));
            } else {
                groupNames.forEach(gName => {
                    const og = document.createElement('optgroup');
                    og.label = gName;
                    groups[gName].forEach(s => og.appendChild(buildOption(s)));
                    childSel.appendChild(og);
                });
            }

            // If only 1 sub-module exists and none selected yet, auto-select it for convenience
            if (!selectedSubId && subs.length === 1) {
                childSel.value = subs[0].id;
                updateCrudBarVisibility(prefix, subs[0].id, presetFlags);
            } else {
                updateCrudBarVisibility(prefix, selectedSubId, presetFlags);
            }
        }

        function resetSubEditor(prefix) {
            subState[prefix].editingIndex = -1;
            const mainSel = document.getElementById(`${prefix}_sub_main_select`);
            const saveBtn = document.getElementById(`${prefix}_btn_save_sub`);
            const cancelBtn = document.getElementById(`${prefix}_btn_cancel_sub`);
            mainSel.value = '';
            populateChildDropdown(prefix, '');
            saveBtn.innerHTML = '<i class="fas fa-plus me-1"></i>เพิ่ม';
            saveBtn.classList.remove('btn-warning', 'text-dark');
            saveBtn.classList.add(prefix === 'add' ? 'btn-success' : 'btn-primary');
            cancelBtn.classList.add('d-none');
        }

        function renderPermBadges(item, sub) {
            let html = '<span class="perm-chip bg-secondary-subtle text-secondary me-1">ดู</span>';
            if (sub.has_crud) {
                if (item.can_create) html += '<span class="perm-chip bg-success-subtle text-success me-1">เพิ่ม</span>';
                if (item.can_edit)   html += '<span class="perm-chip bg-warning-subtle text-warning-emphasis me-1">แก้ไข</span>';
                if (item.can_delete) html += '<span class="perm-chip bg-danger-subtle text-danger">ลบ</span>';
            }
            return html;
        }

        function renderSubTable(prefix) {
            const state = subState[prefix];
            const tbody = document.getElementById(`${prefix}_sub_tbody`);
            const hiddenWrap = document.getElementById(`${prefix}_sub_hidden_inputs`);
            const badge = document.getElementById(`${prefix}SubCountBadge`);

            badge.textContent = state.items.length;
            tbody.innerHTML = '';
            hiddenWrap.innerHTML = '';

            if (state.items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3 small">
                            ยังไม่ได้กำหนดโมดูลย่อย (ดูข้อมูลได้ทุกเมนูของโมดูลหลักที่เลือกไว้)
                        </td>
                    </tr>`;
                return;
            }

            state.items.forEach((item, idx) => {
                const sub = SUB_BY_ID[item.sub_module_id];
                if (!sub) return;
                const mod = MODULE_BY_ID[sub.module_id];
                const isEditing = state.editingIndex === idx;

                const tr = document.createElement('tr');
                if (isEditing) tr.className = 'table-warning';
                tr.innerHTML = `
                    <td class="text-center small text-muted">${idx + 1}</td>
                    <td>
                        <span class="mod-pill" style="background: ${mod.color}18; color: ${mod.color}; border: 1px solid ${mod.color}33;">
                            <i class="${mod.icon}"></i> ${mod.name}
                        </span>
                    </td>
                    <td>
                        <div class="small fw-semibold text-dark">${sub.name}</div>
                        ${sub.group ? `<div class="text-muted" style="font-size: 0.7rem;">${sub.group}</div>` : ''}
                    </td>
                    <td>${renderPermBadges(item, sub)}</td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-primary btn-edit-sub-row" data-prefix="${prefix}" data-index="${idx}" title="แก้ไข">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-del-sub-row" data-prefix="${prefix}" data-index="${idx}" title="ลบ">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>`;
                tbody.appendChild(tr);

                // Emit structured hidden inputs for UserController
                const fields = {
                    sub_module_id: item.sub_module_id,
                    can_create: item.can_create ? 1 : 0,
                    can_edit:   item.can_edit ? 1 : 0,
                    can_delete: item.can_delete ? 1 : 0,
                };
                Object.entries(fields).forEach(([k, v]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `sub_perms[${idx}][${k}]`;
                    input.value = v;
                    hiddenWrap.appendChild(input);
                });
            });
        }

        // Cascading dropdown: Main Module -> Sub Module
        $(document).on('change', '.sub-main-select', function () {
            const prefix = $(this).data('prefix');
            populateChildDropdown(prefix, this.value);
        });

        // Sub-module change -> toggle CRUD checkboxes
        $(document).on('change', '.sub-child-select', function () {
            const prefix = $(this).data('prefix');
            updateCrudBarVisibility(prefix, this.value);
        });

        // Add or Save Edited Sub-module Row
        $(document).on('click', '.btn-add-sub', function () {
            const prefix = $(this).data('prefix');
            const mainSel = document.getElementById(`${prefix}_sub_main_select`);
            const childSel = document.getElementById(`${prefix}_sub_child_select`);
            const subId = Number(childSel.value);

            if (!mainSel.value || !subId) {
                Swal.fire({ icon: 'warning', title: 'กรุณาเลือกโมดูลหลักและโมดูลย่อย', timer: 1600, showConfirmButton: false });
                return;
            }

            const state = subState[prefix];
            const duplicateIdx = state.items.findIndex(it => it.sub_module_id === subId);
            if (duplicateIdx !== -1 && duplicateIdx !== state.editingIndex) {
                Swal.fire({ icon: 'info', title: 'มีโมดูลย่อยนี้อยู่ในตารางแล้ว (กดปุ่มแก้ไขที่แถวได้เลย)', timer: 1800, showConfirmButton: false });
                return;
            }

            const subObj = SUB_BY_ID[subId];
            const newItem = {
                sub_module_id: subId,
                can_create: subObj && subObj.has_crud ? document.getElementById(`${prefix}_crud_create`).checked : false,
                can_edit:   subObj && subObj.has_crud ? document.getElementById(`${prefix}_crud_edit`).checked : false,
                can_delete: subObj && subObj.has_crud ? document.getElementById(`${prefix}_crud_delete`).checked : false,
            };

            if (state.editingIndex >= 0) {
                state.items[state.editingIndex] = newItem;
            } else {
                state.items.push(newItem);
            }

            // Auto-check the parent main module checkbox in Tab 1
            if (subObj) {
                const parentCb = document.querySelector(`#${prefix}ModulesWrap input.mod-checkbox[value="${subObj.module_id}"]`);
                if (parentCb && !parentCb.disabled) {
                    parentCb.checked = true;
                }
            }

            resetSubEditor(prefix);
            renderSubTable(prefix);
        });

        // Cancel Edit Row
        $(document).on('click', '.btn-cancel-sub', function () {
            const prefix = $(this).data('prefix');
            resetSubEditor(prefix);
            renderSubTable(prefix);
        });

        // Edit Sub-module Row
        $(document).on('click', '.btn-edit-sub-row', function () {
            const prefix = $(this).data('prefix');
            const idx = Number($(this).data('index'));
            const state = subState[prefix];
            const item = state.items[idx];
            const sub = item ? SUB_BY_ID[item.sub_module_id] : null;
            if (!sub) return;

            state.editingIndex = idx;
            const mainSel = document.getElementById(`${prefix}_sub_main_select`);
            const saveBtn = document.getElementById(`${prefix}_btn_save_sub`);
            const cancelBtn = document.getElementById(`${prefix}_btn_cancel_sub`);

            mainSel.value = sub.module_id;
            populateChildDropdown(prefix, sub.module_id, sub.id, item);

            saveBtn.innerHTML = '<i class="fas fa-check me-1"></i>บันทึก';
            saveBtn.classList.remove('btn-success', 'btn-primary');
            saveBtn.classList.add('btn-warning', 'text-dark');
            cancelBtn.classList.remove('d-none');

            renderSubTable(prefix);
        });

        // Delete Sub-module Row
        $(document).on('click', '.btn-del-sub-row', function () {
            const prefix = $(this).data('prefix');
            const idx = Number($(this).data('index'));
            const state = subState[prefix];

            state.items.splice(idx, 1);
            if (state.editingIndex === idx) {
                resetSubEditor(prefix);
            } else if (state.editingIndex > idx) {
                state.editingIndex--;
            }
            renderSubTable(prefix);
        });

        const tableConfig = {
            language: {
                search: "ค้นหา:",
                lengthMenu: "แสดง _MENU_ รายการ",
                info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                zeroRecords: "ไม่พบข้อมูลที่ต้องการ",
                paginate: {
                    previous: "ก่อนหน้า",
                    next: "ถัดไป"
                }
            },
            pageLength: 10,
            responsive: true
        };

        $('#tableActiveUsers').DataTable(tableConfig);
        $('#tablePendingUsers').DataTable(tableConfig);

        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });

        function toggleRolePermissions(prefix, roleValue) {
            const isAdmin = roleValue === 'admin';
            const mainWrap = document.getElementById(`${prefix}ModulesWrap`);
            const subWrap = document.getElementById(`${prefix}SubWrap`);
            const note = document.getElementById(`${prefix}AdminNote`);

            if (mainWrap) {
                mainWrap.style.opacity = isAdmin ? '0.45' : '1';
                mainWrap.querySelectorAll('input.mod-checkbox').forEach(cb => cb.disabled = isAdmin);
            }
            if (subWrap) {
                subWrap.style.opacity = isAdmin ? '0.45' : '1';
                subWrap.style.pointerEvents = isAdmin ? 'none' : '';
            }
            if (note) {
                note.classList.toggle('d-none', !isAdmin);
            }
        }

        $('#add_role').on('change', function () {
            toggleRolePermissions('add', this.value);
        });
        $('#edit_role').on('change', function () {
            toggleRolePermissions('edit', this.value);
        });

        // Reset Add User Modal when opened
        $('#btnOpenAddUser').on('click', function () {
            subState.add.items = [];
            resetSubEditor('add');
            renderSubTable('add');
            toggleRolePermissions('add', document.getElementById('add_role').value);
            bootstrap.Tab.getOrCreateInstance(document.getElementById('add-tab-main-btn')).show();
        });

        // Select All / Clear All helpers
        $(document).on('click', '.btn-check-all-modules', function () {
            const target = $(this).data('target');
            const checkboxes = $(target).find('input.mod-checkbox:not(:disabled)');
            const allChecked = checkboxes.length > 0 && checkboxes.filter(':checked').length === checkboxes.length;
            checkboxes.prop('checked', !allChecked);
        });

        // Edit User Modal Population
        $(document).on('click', '.edit-user', function() {
            const user = JSON.parse(this.dataset.user);
            const form = document.getElementById('editUserForm');
            form.action = "{{ route('admin.users.update', ':id') }}".replace(':id', user.id);

            document.getElementById('edit_name').value = user.name;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_active').checked = user.active === 'Y';
            document.getElementById('edit_allow_copilot').checked = user.allow_copilot === 'Y';

            const assignedIds = (user.module_ids || []).map(Number);
            document.querySelectorAll('#editModulesWrap input.mod-checkbox').forEach(cb => {
                cb.checked = assignedIds.includes(Number(cb.value));
            });

            subState.edit.items = (user.sub_perms || [])
                .map(p => ({
                    sub_module_id: Number(p.sub_module_id),
                    can_create: !!p.can_create,
                    can_edit:   !!p.can_edit,
                    can_delete: !!p.can_delete,
                }))
                .filter(p => !!SUB_BY_ID[p.sub_module_id]);

            resetSubEditor('edit');
            renderSubTable('edit');

            toggleRolePermissions('edit', user.role);
            bootstrap.Tab.getOrCreateInstance(document.getElementById('edit-tab-main-btn')).show();
        });

        renderSubTable('add');

        // Reset Password Confirmation
        $(document).on('click', '.btn-reset-password', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            Swal.fire({
                title: 'ยืนยันการรีเซ็ตรหัสผ่าน?',
                text: "รหัสผ่านของผู้ใช้งานรายนี้จะถูกรีเซ็ตเป็น 12345678 ทันที",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, รีเซ็ตเลย!',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e0a800'
            }).then((result) => { if (result.isConfirmed) form.submit(); });
        });

        // Delete User Confirmation
        $(document).on('click', '.btn-delete-user', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            Swal.fire({
                title: 'ยืนยันการลบผู้ใช้งาน?',
                text: "ข้อมูลผู้ใช้งานจะถูกลบออกจากระบบอย่างถาวร",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => { if (result.isConfirmed) form.submit(); });
        });
    });
</script>
@endpush
