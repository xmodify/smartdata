<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>เพิ่มผู้ใช้งานใหม่</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST" id="addUserForm">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">ชื่อ-นามสกุล</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">อีเมล (Email)</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">รหัสผ่าน</label>
                            <input type="password" name="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">ระดับผู้ใช้</label>
                            <select name="role" id="add_role" class="form-select">
                                <option value="user">ผู้ใช้งาน (User)</option>
                                <option value="admin">ผู้ดูแลระบบ (Admin)</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <div class="form-check form-switch mt-1">
                                <input type="hidden" name="active" value="0">
                                <input name="active" value="1" class="form-check-input" type="checkbox" role="switch" id="activeAdd" checked>
                                <label class="form-check-label fw-bold small" for="activeAdd">เปิดใช้งานบัญชี</label>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <hr class="my-2">
                            <div id="addAdminNote" class="alert alert-info py-2 px-3 small d-none mb-2">
                                <i class="fas fa-shield-halved me-1"></i>ระดับ <strong>Admin</strong> เข้าถึงได้ทุกโมดูลหลัก โมดูลย่อย และสิทธิ์ เพิ่ม/แก้ไข/ลบ อัตโนมัติ
                            </div>

                            <!-- Tabs: โมดูลหลัก / โมดูลย่อย -->
                            <ul class="nav nav-tabs mb-3" id="addPermTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold small" id="add-tab-main-btn" data-bs-toggle="tab" data-bs-target="#add-tab-main" type="button" role="tab">
                                        <i class="fas fa-th-large me-1 text-success"></i>โมดูลหลัก
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold small" id="add-tab-sub-btn" data-bs-toggle="tab" data-bs-target="#add-tab-sub" type="button" role="tab">
                                        <i class="fas fa-sitemap me-1 text-primary"></i>โมดูลย่อย
                                        <span class="badge bg-primary-subtle text-primary rounded-pill ms-1" id="addSubCountBadge">0</span>
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content" id="addPermTabsContent">
                                <!-- Tab 1: Main Modules -->
                                <div class="tab-pane fade show active" id="add-tab-main" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label fw-bold small text-dark mb-0">สิทธิ์การเข้าถึงโมดูลหลัก</label>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill btn-check-all-modules" data-target="#addModulesWrap" style="font-size: 0.72rem;">
                                            เลือก/ล้างทั้งหมด
                                        </button>
                                    </div>
                                    <div class="row g-2" id="addModulesWrap">
                                        @foreach($assignableModules as $mod)
                                            <div class="col-sm-6 col-md-4">
                                                <label class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light-subtle" style="cursor: pointer;">
                                                    <input class="form-check-input m-0 mod-checkbox" type="checkbox" name="module_ids[]" value="{{ $mod->id }}"
                                                        @if(in_array($mod->code, ['dashboard', 'complain'])) checked @endif>
                                                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0"
                                                          style="width: 24px; height: 24px; background: {{ $mod->color }}18; color: {{ $mod->color }}; font-size: 0.75rem;">
                                                        <i class="{{ $mod->icon }}"></i>
                                                    </span>
                                                    <span class="small fw-semibold text-dark text-truncate">{{ $mod->short_name ?: $mod->name }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Tab 2: Sub Modules -->
                                <div class="tab-pane fade" id="add-tab-sub" role="tabpanel">
                                    <div id="addSubWrap">
                                        <div class="bg-light rounded-3 p-3 border mb-3">
                                            <div class="row g-2 align-items-end">
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-bold mb-1">โมดูลหลัก</label>
                                                    <select class="form-select form-select-sm sub-main-select" id="add_sub_main_select" data-prefix="add">
                                                        <option value="">-- เลือกโมดูลหลัก --</option>
                                                        @foreach($assignableModules as $mod)
                                                            <option value="{{ $mod->id }}">{{ $mod->short_name ?: $mod->name }} ({{ $mod->activeSubModules->filter(fn($s) => \App\Services\PermissionService::isAssignableSubModule($s))->count() }})</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label small fw-bold mb-1">โมดูลย่อย</label>
                                                    <select class="form-select form-select-sm sub-child-select" id="add_sub_child_select" data-prefix="add" disabled>
                                                        <option value="">-- เลือกโมดูลหลักก่อน --</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-3 d-flex gap-1">
                                                    <button type="button" class="btn btn-success btn-sm flex-grow-1 fw-semibold btn-add-sub" id="add_btn_save_sub" data-prefix="add">
                                                        <i class="fas fa-plus me-1"></i>เพิ่ม
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm d-none btn-cancel-sub" id="add_btn_cancel_sub" data-prefix="add" title="ยกเลิกการแก้ไข">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- CRUD Action Checkboxes (shown only for CRUD sub-modules) -->
                                            <div id="add_crud_bar" class="d-none mt-2 pt-2 border-top d-flex align-items-center flex-wrap gap-3">
                                                <span class="small fw-bold text-dark"><i class="fas fa-sliders me-1 text-primary"></i>สิทธิ์จัดการข้อมูล:</span>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="checkbox" id="add_crud_create">
                                                    <label class="form-check-label small fw-semibold text-success" for="add_crud_create">เพิ่ม</label>
                                                </div>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="checkbox" id="add_crud_edit">
                                                    <label class="form-check-label small fw-semibold text-warning-emphasis" for="add_crud_edit">แก้ไข</label>
                                                </div>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="checkbox" id="add_crud_delete">
                                                    <label class="form-check-label small fw-semibold text-danger" for="add_crud_delete">ลบ</label>
                                                </div>
                                                <span class="text-muted" style="font-size: 0.7rem;">(ไม่ติ๊ก = ดูอย่างเดียว)</span>
                                            </div>

                                            <div class="text-muted mt-2" style="font-size: 0.72rem;">
                                                <i class="fas fa-info-circle me-1"></i>ถ้าไม่เพิ่มโมดูลย่อย = เข้าดูได้ทุกเมนูในโมดูลหลักนั้น (เฉพาะสิทธิ์ดู) / ปุ่ม <strong>เพิ่ม-แก้ไข-ลบ</strong> ต้องติ๊กกำหนดในแท็บนี้
                                            </div>
                                        </div>

                                        <div class="table-responsive border rounded-3" style="max-height: 220px; overflow-y: auto;">
                                            <table class="table table-sm table-hover align-middle mb-0">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th class="text-center" style="width: 38px;">#</th>
                                                        <th style="width: 26%;">โมดูลหลัก</th>
                                                        <th>โมดูลย่อย</th>
                                                        <th style="width: 24%;">สิทธิ์</th>
                                                        <th class="text-center" style="width: 88px;">จัดการ</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="add_sub_tbody"></tbody>
                                            </table>
                                        </div>
                                        <div id="add_sub_hidden_inputs"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 border-top">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="allow_copilot" value="Y" id="add_allow_copilot">
                                    <label class="form-check-label small fw-semibold text-primary" for="add_allow_copilot">
                                        <img src="{{ asset('images/logo.png') }}" class="rounded-circle me-1" style="width: 16px; height: 16px; object-fit: contain; vertical-align: -2px;" alt="SmartData">
                                        เปิดใช้งาน SmartData Copilot (AI)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>แก้ไขข้อมูลและสิทธิ์ผู้ใช้งาน</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editUserForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">ชื่อ-นามสกุล</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">อีเมล (Email)</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Username</label>
                            <input type="text" name="username" id="edit_username" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">ระดับผู้ใช้</label>
                            <select name="role" id="edit_role" class="form-select">
                                <option value="user">ผู้ใช้งาน (User)</option>
                                <option value="admin">ผู้ดูแลระบบ (Admin)</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <div class="form-check form-switch mt-1">
                                <input type="hidden" name="active" value="0">
                                <input name="active" value="1" class="form-check-input" type="checkbox" role="switch" id="edit_active">
                                <label class="form-check-label fw-bold small" for="edit_active">เปิดใช้งานบัญชี</label>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="bg-light rounded-3 border p-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div>
                                        <span class="fw-bold small"><i class="fas fa-id-badge me-1 text-primary"></i>ข้อมูลบุคลากร (Backoffice)</span>
                                        <span class="text-muted ms-2" style="font-size: 0.72rem;" id="edit_hr_synced"></span>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnHrSyncOne">
                                        <i class="fas fa-rotate me-1"></i>ดึงข้อมูลใหม่
                                    </button>
                                </div>
                                <div class="row g-2 small">
                                    <div class="col-sm-6"><span class="text-muted">ตำแหน่ง:</span> <span class="fw-semibold" id="edit_hr_position"></span></div>
                                    <div class="col-sm-6"><span class="text-muted">หน่วยงาน:</span> <span class="fw-semibold" id="edit_hr_department"></span></div>
                                    <div class="col-sm-6"><span class="text-muted">ประเภท:</span> <span class="fw-semibold" id="edit_hr_type"></span></div>
                                    <div class="col-sm-6"><span class="text-muted">สถานะ:</span> <span class="fw-semibold" id="edit_hr_status"></span></div>
                                    <div class="col-sm-6">
                                        <label class="text-muted mb-1" for="edit_profession_code">วิชาชีพ:</label>
                                        <select name="profession_code" id="edit_profession_code" class="form-select form-select-sm">
                                            <option value="">ตามตำแหน่ง</option>
                                            @foreach(config('professions') as $code => $profession)
                                                <option value="{{ $code }}">{{ $profession['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <hr class="my-2">
                            <div id="editAdminNote" class="alert alert-info py-2 px-3 small d-none mb-2">
                                <i class="fas fa-shield-halved me-1"></i>ระดับ <strong>Admin</strong> เข้าถึงได้ทุกโมดูลหลัก โมดูลย่อย และสิทธิ์ เพิ่ม/แก้ไข/ลบ อัตโนมัติ
                            </div>

                            <!-- Tabs: โมดูลหลัก / โมดูลย่อย -->
                            <ul class="nav nav-tabs mb-3" id="editPermTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold small" id="edit-tab-main-btn" data-bs-toggle="tab" data-bs-target="#edit-tab-main" type="button" role="tab">
                                        <i class="fas fa-th-large me-1 text-primary"></i>โมดูลหลัก
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold small" id="edit-tab-sub-btn" data-bs-toggle="tab" data-bs-target="#edit-tab-sub" type="button" role="tab">
                                        <i class="fas fa-sitemap me-1 text-primary"></i>โมดูลย่อย
                                        <span class="badge bg-primary-subtle text-primary rounded-pill ms-1" id="editSubCountBadge">0</span>
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content" id="editPermTabsContent">
                                <!-- Tab 1: Main Modules -->
                                <div class="tab-pane fade show active" id="edit-tab-main" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label fw-bold small text-dark mb-0">สิทธิ์การเข้าถึงโมดูลหลัก</label>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill btn-check-all-modules" data-target="#editModulesWrap" style="font-size: 0.72rem;">
                                            เลือก/ล้างทั้งหมด
                                        </button>
                                    </div>
                                    <div class="row g-2" id="editModulesWrap">
                                        @foreach($assignableModules as $mod)
                                            <div class="col-sm-6 col-md-4">
                                                <label class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light-subtle" style="cursor: pointer;">
                                                    <input class="form-check-input m-0 mod-checkbox" type="checkbox" name="module_ids[]" value="{{ $mod->id }}">
                                                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0"
                                                          style="width: 24px; height: 24px; background: {{ $mod->color }}18; color: {{ $mod->color }}; font-size: 0.75rem;">
                                                        <i class="{{ $mod->icon }}"></i>
                                                    </span>
                                                    <span class="small fw-semibold text-dark text-truncate">{{ $mod->short_name ?: $mod->name }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Tab 2: Sub Modules -->
                                <div class="tab-pane fade" id="edit-tab-sub" role="tabpanel">
                                    <div id="editSubWrap">
                                        <div class="bg-light rounded-3 p-3 border mb-3">
                                            <div class="row g-2 align-items-end">
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-bold mb-1">โมดูลหลัก</label>
                                                    <select class="form-select form-select-sm sub-main-select" id="edit_sub_main_select" data-prefix="edit">
                                                        <option value="">-- เลือกโมดูลหลัก --</option>
                                                        @foreach($assignableModules as $mod)
                                                            <option value="{{ $mod->id }}">{{ $mod->short_name ?: $mod->name }} ({{ $mod->activeSubModules->filter(fn($s) => \App\Services\PermissionService::isAssignableSubModule($s))->count() }})</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label small fw-bold mb-1">โมดูลย่อย</label>
                                                    <select class="form-select form-select-sm sub-child-select" id="edit_sub_child_select" data-prefix="edit" disabled>
                                                        <option value="">-- เลือกโมดูลหลักก่อน --</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-3 d-flex gap-1">
                                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1 fw-semibold btn-add-sub" id="edit_btn_save_sub" data-prefix="edit">
                                                        <i class="fas fa-plus me-1"></i>เพิ่ม
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm d-none btn-cancel-sub" id="edit_btn_cancel_sub" data-prefix="edit" title="ยกเลิกการแก้ไข">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- CRUD Action Checkboxes (shown only for CRUD sub-modules) -->
                                            <div id="edit_crud_bar" class="d-none mt-2 pt-2 border-top d-flex align-items-center flex-wrap gap-3">
                                                <span class="small fw-bold text-dark"><i class="fas fa-sliders me-1 text-primary"></i>สิทธิ์จัดการข้อมูล:</span>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="checkbox" id="edit_crud_create">
                                                    <label class="form-check-label small fw-semibold text-success" for="edit_crud_create">เพิ่ม</label>
                                                </div>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="checkbox" id="edit_crud_edit">
                                                    <label class="form-check-label small fw-semibold text-warning-emphasis" for="edit_crud_edit">แก้ไข</label>
                                                </div>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="checkbox" id="edit_crud_delete">
                                                    <label class="form-check-label small fw-semibold text-danger" for="edit_crud_delete">ลบ</label>
                                                </div>
                                                <span class="text-muted" style="font-size: 0.7rem;">(ไม่ติ๊ก = ดูอย่างเดียว)</span>
                                            </div>

                                            <div class="text-muted mt-2" style="font-size: 0.72rem;">
                                                <i class="fas fa-info-circle me-1"></i>ถ้าไม่เพิ่มโมดูลย่อย = เข้าดูได้ทุกเมนูในโมดูลหลักนั้น (เฉพาะสิทธิ์ดู) / ปุ่ม <strong>เพิ่ม-แก้ไข-ลบ</strong> ต้องติ๊กกำหนดในแท็บนี้
                                            </div>
                                        </div>

                                        <div class="table-responsive border rounded-3" style="max-height: 220px; overflow-y: auto;">
                                            <table class="table table-sm table-hover align-middle mb-0">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th class="text-center" style="width: 38px;">#</th>
                                                        <th style="width: 26%;">โมดูลหลัก</th>
                                                        <th>โมดูลย่อย</th>
                                                        <th style="width: 24%;">สิทธิ์</th>
                                                        <th class="text-center" style="width: 88px;">จัดการ</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="edit_sub_tbody"></tbody>
                                            </table>
                                        </div>
                                        <div id="edit_sub_hidden_inputs"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 border-top">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="allow_copilot" value="Y" id="edit_allow_copilot">
                                    <label class="form-check-label small fw-semibold text-primary" for="edit_allow_copilot">
                                        <img src="{{ asset('images/logo.png') }}" class="rounded-circle me-1" style="width: 16px; height: 16px; object-fit: contain; vertical-align: -2px;" alt="SmartData">
                                        เปิดใช้งาน SmartData Copilot (AI)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">อัปเดตข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</div>
