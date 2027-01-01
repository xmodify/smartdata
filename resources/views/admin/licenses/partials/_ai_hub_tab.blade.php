@php
    $selectedAiProgram = $aiPrograms->firstWhere('id', $activeAiProgramId) ?? $aiPrograms->first();
@endphp

<!-- Dynamic Program Sub-Pills (matches Licenses tab chip style) -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="lic-chip-strip">
        @foreach($aiPrograms as $ap)
            <a href="{{ route('license.index', ['ai_program_id' => $ap->id]) }}#ai-hub"
               class="lic-chip {{ $selectedAiProgram && $selectedAiProgram->id === $ap->id ? 'active' : '' }}">
                <span>{{ $ap->name }}</span>
                <span class="chip-count">{{ $ap->licenses->count() }}</span>
            </a>
        @endforeach
    </div>
    <small class="text-muted"><i class="fas fa-shield-alt text-success me-1"></i>แสดงเฉพาะโปรแกรมที่มีโมดูล <code>ai_knowledge</code> · คีย์เข้ารหัสด้วย Laravel Encryption และไม่ส่งค่าจริงแสดงบนหน้าเว็บ</small>
</div>

@if(!$selectedAiProgram)
    <div class="text-center text-muted py-5">ยังไม่มีโปรแกรมในระบบ License</div>
@else
    @php
        $hasAiModuleDef = $selectedAiProgram->modules->contains('code', 'ai_knowledge');
    @endphp

    <!-- 1. Program Default AI Config -->
    <div class="card border rounded-4 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-robot text-primary me-1"></i> ค่ากลาง AI สำหรับโปรแกรม <span class="text-primary">{{ $selectedAiProgram->name }}</span>
                    <code class="ms-1 small text-muted">{{ $selectedAiProgram->code }}</code>
                </h6>
                <small class="text-muted">ส่งผ่าน <code>/license/verify</code> อัตโนมัติเฉพาะใบอนุญาตที่ Active{{ $hasAiModuleDef ? ' และมีสิทธิ์โมดูล ai_knowledge' : '' }}</small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="testProgramAi({{ $selectedAiProgram->id }}, this)">
                <i class="fas fa-plug me-1"></i> ทดสอบ Fast / Deep
            </button>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('license.ai.program.save', $selectedAiProgram->id) }}" autocomplete="off" id="progAiForm{{ $selectedAiProgram->id }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">1. AI Base URL</label>
                        <input type="text" name="ai_api_url" id="progAiUrl" class="form-control font-monospace small" autocomplete="off"
                               value="{{ $selectedAiProgram->ai_api_url }}"
                               placeholder="https://huataphanhospital.go.th/llm/v1">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">
                            2. AI API Key กลาง (Fast / Deep เท่านั้น)
                            @if($selectedAiProgram->masked_ai_key)
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">ตั้งค่าแล้ว ({{ $selectedAiProgram->masked_ai_key }})</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1">ยังไม่ได้ตั้งค่า</span>
                            @endif
                        </label>
                        <input type="password" name="ai_api_key" id="progAiKey" class="form-control font-monospace small" autocomplete="new-password"
                               placeholder="เว้นว่าง = คงคีย์เดิมไว้ · กรอกใหม่เพื่อเปลี่ยนคีย์กลาง">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" class="btn btn-outline-primary rounded-pill w-100 fw-bold" id="btnFetchProgModels" onclick="fetchProgramModels({{ $selectedAiProgram->id }}, this)">
                            <i class="fas fa-sync-alt me-1"></i> ดึงโมเดล
                        </button>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">3. Fast Model (SQL / สรุปไว)</label>
                        <select name="ai_model_fast" id="progAiFast" class="form-select font-monospace small">
                            @if($selectedAiProgram->ai_model_fast)
                                <option value="{{ $selectedAiProgram->ai_model_fast }}" selected>{{ $selectedAiProgram->ai_model_fast }}</option>
                            @else
                                <option value="">-- กดปุ่ม "ดึงโมเดล" ด้านบน --</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">4. Deep Model (วิเคราะห์เชิงลึก)</label>
                        <select name="ai_model_deep" id="progAiDeep" class="form-select font-monospace small">
                            @if($selectedAiProgram->ai_model_deep)
                                <option value="{{ $selectedAiProgram->ai_model_deep }}" selected>{{ $selectedAiProgram->ai_model_deep }}</option>
                            @else
                                <option value="">-- กดปุ่ม "ดึงโมเดล" หรือเว้นว่างใช้ Fast --</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-4 d-flex flex-wrap align-items-end justify-content-end gap-2">
                        @if($selectedAiProgram->masked_ai_key)
                            <div class="form-check me-auto mb-2">
                                <input class="form-check-input" type="checkbox" value="1" name="clear_ai_key" id="clearProgKey{{ $selectedAiProgram->id }}">
                                <label class="form-check-label small text-danger" for="clearProgKey{{ $selectedAiProgram->id }}">ล้างคีย์กลาง</label>
                            </div>
                        @endif
                        <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                            <i class="fas fa-save me-1"></i> บันทึกค่ากลาง AI
                        </button>
                    </div>
                </div>
            </form>
            <div id="testProgAiResult" class="mt-3 d-none"></div>
        </div>
    </div>

    <!-- 2. Per-Hospital API Key & Provider Override -->
    <div class="card border rounded-4 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-hospital text-success me-1"></i> จัดการ Key / Provider แยกรายหน่วยงาน ({{ $selectedAiProgram->licenses->count() }})</h6>
            <small class="text-muted">เว้นว่าง = ใช้ค่ากลางของโปรแกรม {{ $selectedAiProgram->name }} (เปลี่ยนจาก Key กลางเป็น Key แยกราย รพ. ใน LiteLLM ได้ทันทีโดยไม่ต้องแก้โค้ด)</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr class="small text-muted">
                        <th class="ps-4">หน่วยงาน / รหัส รพ.</th>
                        <th>สถานะ / สิทธิ์ AI</th>
                        <th style="min-width: 190px;">Provider เฉพาะ รพ.</th>
                        <th style="min-width: 260px;">API Key เฉพาะ รพ.</th>
                        <th class="pe-4 text-end">บันทึก</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($selectedAiProgram->licenses as $lic)
                        @php
                            $licAiActive = $lic->status === 'active' && !$lic->isExpired();
                            if ($licAiActive && $hasAiModuleDef && ($lic->license_type ?? 'full') !== 'full') {
                                $licAiActive = $lic->activatedModules->contains(function ($m) {
                                    return $m->code === 'ai_knowledge'
                                        && $m->pivot->status === 'active'
                                        && (!$m->pivot->expired_at || !\Illuminate\Support\Carbon::parse($m->pivot->expired_at)->isPast());
                                });
                            }
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $lic->customer_name }}</div>
                                <small class="text-muted">รหัส รพ.: {{ $lic->hcode ?: '-' }} · หมดอายุ: {{ $lic->expired_at ? DateThai($lic->expired_at) : 'ตลอดชีพ' }}</small>
                            </td>
                            <td>
                                @if($licAiActive)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">เปิดใช้ AI ได้</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill">ปิด/หมดอายุ</span>
                                @endif
                            </td>
                            <td>
                                <select class="form-select form-select-sm" id="licProvider{{ $lic->id }}">
                                    <option value="openai_compatible" {{ ($lic->ai_provider ?: 'openai_compatible') === 'openai_compatible' ? 'selected' : '' }}>ข้าม รพ. (ห้ามรูป/รายชื่อคนไข้)</option>
                                    <option value="onprem" {{ $lic->ai_provider === 'onprem' ? 'selected' : '' }}>ใน รพ. เดียวกัน (On-Premise)</option>
                                </select>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <input type="password" class="form-control form-control-sm font-monospace" id="licKey{{ $lic->id }}" autocomplete="new-password"
                                           placeholder="{{ $lic->masked_ai_key ? 'คงเดิม (' . $lic->masked_ai_key . ')' : 'เว้นว่าง = ใช้คีย์กลาง' }}">
                                    <div class="d-flex align-items-center gap-2">
                                        <small id="licKeyBadge{{ $lic->id }}" class="text-muted" style="font-size:0.72rem;">
                                            {{ $lic->masked_ai_key ? 'ใช้คีย์เฉพาะ: ' . $lic->masked_ai_key : 'ใช้คีย์กลางของโปรแกรม' }}
                                        </small>
                                        @if($lic->masked_ai_key)
                                            <label class="small text-danger ms-auto mb-0" style="font-size:0.72rem;">
                                                <input type="checkbox" id="licClear{{ $lic->id }}"> ล้างคีย์
                                            </label>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="pe-4 text-end">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="saveLicenseAi({{ $lic->id }}, this)">
                                    <i class="fas fa-save me-1"></i> บันทึก
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">ยังไม่มี License ในโปรแกรมนี้</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Central Vector Knowledge Base (Phase 2: license_ai_docs & license_ai_chunks) -->
    <div class="card border rounded-4 shadow-sm">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-layer-group text-info me-1"></i> คลังเอกสาร & Vector กลาง ({{ $selectedAiProgram->name }})
                </h6>
                <small class="text-muted">เก็บแยกในตาราง <code>license_ai_docs</code> / <code>license_ai_chunks</code> (ไม่ปนกับ 10989) · ค้นผ่าน <code>POST /license/ai/search</code></small>
            </div>
            <span class="badge bg-info-subtle text-info-emphasis border rounded-pill px-3 py-1">
                {{ $selectedAiProgram->aiDocs->count() }} เอกสาร · {{ $selectedAiProgram->aiDocs->sum('chunk_count') }} ท่อน
            </span>
        </div>
        <div class="card-body p-4">
            <form id="licAiUploadForm" onsubmit="uploadLicenseAiDoc(event, {{ $selectedAiProgram->id }})" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">ชื่อเอกสาร</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="เช่น คู่มือบัญชีหน่วยบริการ 2561">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">ไฟล์ (.pdf, .docx, .txt, .md สูงสุด 50 MB)</label>
                    <input type="file" name="document" class="form-control form-control-sm" accept=".pdf,.docx,.txt,.md" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" id="btnLicDocUpload" class="btn btn-sm btn-primary rounded-pill w-100 fw-bold">
                        <i class="fas fa-upload me-1"></i> อัปโหลด & สร้าง Vector
                    </button>
                </div>
            </form>

            <div class="row g-2 mb-3">
                <div class="col-md-9">
                    <input type="text" id="licAiSearchQuery" class="form-control form-control-sm" placeholder="ทดสอบค้นหาในคลัง Vector ของโปรแกรม {{ $selectedAiProgram->name }}...">
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill w-100" onclick="testLicenseAiSearch({{ $selectedAiProgram->id }})">
                        <i class="fas fa-search me-1"></i> ทดสอบค้นหา
                    </button>
                </div>
            </div>
            <div id="licAiSearchResults" class="mb-3 d-none"></div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr class="small text-muted">
                            <th class="ps-3">ชื่อเอกสาร</th>
                            <th>ชนิด</th>
                            <th>ท่อน</th>
                            <th>สถานะ</th>
                            <th>โมเดล Embed</th>
                            <th>อัปเดต</th>
                            <th class="pe-3 text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($selectedAiProgram->aiDocs as $doc)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold small">{{ $doc->title }}</div>
                                    <div class="text-muted" style="font-size:0.72rem;">{{ $doc->filename }} ({{ number_format($doc->file_size / 1024, 1) }} KB)</div>
                                </td>
                                <td><span class="badge bg-light text-dark border text-uppercase">{{ $doc->file_type }}</span></td>
                                <td class="small">{{ number_format($doc->chunk_count) }}</td>
                                <td>
                                    @if($doc->status === 'ready')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Vector พร้อม</span>
                                    @elseif($doc->status === 'keyword_only')
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" title="{{ $doc->error_message }}">ค้นด้วยคำสำคัญ</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="{{ $doc->error_message }}">{{ $doc->status }}</span>
                                    @endif
                                </td>
                                <td class="small font-monospace text-muted">{{ $doc->embed_model ?: '-' }}</td>
                                <td class="small text-muted" data-order="{{ $doc->updated_at?->format('Y-m-d') }}">{{ $doc->updated_at ? DateThai($doc->updated_at) : '-' }}</td>
                                <td class="pe-3 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2" onclick="reindexLicenseAiDoc({{ $doc->id }}, this)" title="สร้าง Vector ใหม่">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="deleteLicenseAiDoc({{ $doc->id }}, this)" title="ลบเอกสาร">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4 small">ยังไม่มีเอกสารกลางสำหรับโปรแกรม {{ $selectedAiProgram->name }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
