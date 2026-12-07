{{-- แท็บ "แผนยุทธศาสตร์" ในหน้าตั้งค่า Smart KPI --}}
@php
    use App\Models\KpiStrategicNode;
    use App\Services\Kpi\KpiService as K;
    use App\Services\Kpi\KpiStrategyService;
    $plans = $plans ?? collect();
    $selectedPlan = $selectedPlan ?? null;
    $strategyDash = $strategyDash ?? null;
    $planFocuses = $planFocuses ?? collect();
    $planYearsMap = $planYearsMap ?? collect();
    $planNodes = $planNodes ?? collect();
    $nodesByParent = $planNodes->groupBy('parent_id');
    $missions = $planNodes->where('node_type', 'mission')->sortBy(['sort_order', 'id'])->values();
    $tacticsAll = $planNodes->where('node_type', 'tactic')->sortBy(['sort_order', 'id'])->values();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        @if($plans->isNotEmpty())
            <form method="GET" class="m-0 d-flex align-items-center gap-2">
                <input type="hidden" name="tab" value="strategy">
                <input type="hidden" name="year" value="{{ $year }}">
                <select name="plan" class="form-select form-select-sm" style="min-width:260px;" onchange="this.form.submit()">
                    @foreach($plans as $pl)
                        <option value="{{ $pl->id }}" @selected($selectedPlan?->id === $pl->id)>{{ $pl->name }} ({{ $pl->start_year }}–{{ $pl->end_year }})</option>
                    @endforeach
                </select>
            </form>
        @else
            <span class="text-muted small">ยังไม่มีแผนยุทธศาสตร์ในระบบ</span>
        @endif
        @if($selectedPlan)
            <a href="{{ route('kpi.strategy', ['year' => $year]) }}" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-compass me-1"></i>ดูหน้าแผนยุทธศาสตร์จริง
            </a>
        @endif
    </div>
    @if($canCreate)
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('kpi.settings.strategy.import') }}" class="m-0"
                  data-confirm="นำเข้าโครงสร้างแผนยุทธศาสตร์ รพ.หัวตะพาน 2570–2574 (วิสัยทัศน์ พันธกิจ ยุทธศาสตร์ S1–S4 กลยุทธ์ 1.1–4.4 และตัวชี้วัดตั้งต้นปีงบ {{ $year >= 2570 && $year <= 2574 ? $year : 2570 }}) ใช่ไหม (ระบบจะไม่สร้างซ้ำกับตัวที่มีอยู่แล้ว)">
                @csrf
                <input type="hidden" name="budget_year" value="{{ $year >= 2570 && $year <= 2574 ? $year : 2570 }}">
                <button class="btn btn-sm btn-outline-success">
                    <i class="fas fa-wand-magic-sparkles me-1"></i>นำเข้าโครงแผน รพ.หัวตะพาน 2570–2574
                </button>
            </form>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#kpiNewPlanModal">
                <i class="fas fa-plus me-1"></i>สร้างแผน 5 ปีใหม่
            </button>
        </div>
    @endif
</div>

@if(!$selectedPlan)
    <div class="text-center py-5 border rounded-4 bg-light">
        <i class="fas fa-compass fa-2x text-muted mb-2"></i>
        <div class="fw-bold mb-1">ยังไม่มีแผนยุทธศาสตร์ในระบบ</div>
        <div class="small text-muted mb-3">เริ่มต้นได้ทันทีด้วยการกดปุ่ม “นำเข้าโครงแผน รพ.หัวตะพาน 2570–2574” หรือ “สร้างแผน 5 ปีใหม่”</div>
    </div>
@else
    {{-- 1. สรุปหัวแผน + ปุ่มแก้ไข --}}
    <div class="border rounded-4 p-3 mb-3" style="background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%); border-color:#cbd5e1 !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge rounded-pill" style="background:#174a3c;">{{ $selectedPlan->start_year }}–{{ $selectedPlan->end_year }}</span>
                    <span class="fw-bold text-dark fs-6">{{ $selectedPlan->name }}</span>
                    <span class="badge text-bg-light border">{{ $selectedPlan->sp_code ?: 'SP0.0.01' }} ≥ {{ K::number($selectedPlan->target_score) }}%</span>
                    <span class="badge text-bg-light border">{{ KpiStrategyService::SCORING_MODES[$selectedPlan->scoring_mode] ?? '' }}</span>
                </div>
                <div class="small text-dark"><b>วิสัยทัศน์:</b> {{ $selectedPlan->vision }}</div>
                @if($selectedPlan->long_focus)
                    <div class="small text-muted mt-1"><b>เข็มมุ่ง 5 ปี:</b> {{ $selectedPlan->long_focus }}</div>
                @endif
            </div>
            @if($canEdit)
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#kpiEditPlanModal">
                    <i class="fas fa-pen-to-square me-1"></i>แก้ไขข้อมูลแผน / ค่านิยม / Roadmap
                </button>
            @endif
        </div>
    </div>

    {{-- 2. เข็มมุ่งประจำปีงบ --}}
    <div class="border rounded-4 p-3 mb-3 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <b class="text-dark"><i class="fas fa-star text-warning me-1"></i>เข็มมุ่งประจำปีงบประมาณ {{ $year }}</b>
                <span class="small text-muted ms-1">(แยกตามปีงบ — ย้อนดูปีเดิมได้)</span>
            </div>
            @if($canCreate)
                <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#kpiFocusModal"
                        data-url="{{ route('kpi.settings.strategy.focuses.store') }}" data-method="POST" data-title="เพิ่มเข็มมุ่งปีงบ {{ $year }}">
                    <i class="fas fa-plus me-1"></i>เพิ่มเข็มมุ่ง
                </button>
            @endif
        </div>
        @if($planFocuses->isEmpty())
            <div class="small text-muted">ยังไม่ได้กำหนดเข็มมุ่งสำหรับปีงบ {{ $year }}</div>
        @else
            <div class="row g-2">
                @foreach($planFocuses as $idx => $focus)
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-start gap-2 border rounded-3 p-2 h-100" style="background:#fffaf3; border-color:#f6c48f !important;">
                            <div>
                                <div class="fw-semibold small"><span class="badge text-bg-warning me-1">★ {{ $idx + 1 }}</span>{{ $focus->title }}</div>
                                @if($focus->description)<div class="small text-muted mt-1">{{ $focus->description }}</div>@endif
                            </div>
                            @if($canEdit || $canDelete)
                                <div class="d-flex gap-1 flex-shrink-0">
                                    @if($canEdit)
                                        <button type="button" class="btn btn-sm btn-light border py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiFocusModal"
                                                data-url="{{ route('kpi.settings.strategy.focuses.update', $focus) }}" data-method="PUT" data-title="แก้ไขเข็มมุ่ง"
                                                data-focus-title="{{ $focus->title }}" data-focus-desc="{{ $focus->description }}" data-sort="{{ $focus->sort_order }}">
                                            <i class="fas fa-pen text-primary"></i>
                                        </button>
                                    @endif
                                    @if($canDelete)
                                        <form method="POST" action="{{ route('kpi.settings.strategy.focuses.destroy', $focus) }}" class="m-0" data-confirm="ลบเข็มมุ่งนี้ใช่ไหม">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light border py-0 px-2"><i class="fas fa-trash text-danger"></i></button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 3. โครงสร้างต้นไม้ 4 ชั้น: พันธกิจ → ยุทธศาสตร์ → เป้าประสงค์ → กลยุทธ์ → KPI --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <b><i class="fas fa-sitemap me-1 text-primary"></i>โครงสร้างเชื่อมโยง พันธกิจ → ยุทธศาสตร์ → เป้าประสงค์ → กลยุทธ์ → KPI (ปีงบ {{ $year }})</b>
            @if($strategyDash)
                <span class="small text-muted ms-2">
                    น้ำหนักรวม <b>{{ K::number($strategyDash['overall']['total_weight']) }}%</b> · ผูกแล้ว <b>{{ $strategyDash['overall']['primary_total'] }}</b> ตัวชี้วัดหลัก
                </span>
            @endif
        </div>
        @if($canCreate)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                    data-url="{{ route('kpi.settings.strategy.nodes.store') }}" data-method="POST" data-title="เพิ่มพันธกิจ"
                    data-node-type="mission" data-parent-id="" data-code="M{{ $missions->count() + 1 }}" data-sort="{{ $missions->count() + 1 }}">
                <i class="fas fa-plus me-1"></i>เพิ่มพันธกิจ
            </button>
        @endif
    </div>

    @if($missions->isEmpty())
        <div class="alert alert-light border small text-muted">ยังไม่มีพันธกิจและยุทธศาสตร์ในแผนนี้ — กด “เพิ่มพันธกิจ” เพื่อเริ่มต้น</div>
    @else
        @php
            $linksByTactic = \App\Models\KpiStrategyLink::with(['item.template', 'annualFocus'])
                ->whereIn('tactic_id', $tacticsAll->pluck('id'))
                ->whereHas('item', fn ($q) => $q->where('budget_year', $year)->where('active', 'Y'))
                ->orderBy('sort_order')->orderBy('id')
                ->get()
                ->groupBy('tactic_id');
        @endphp
        @foreach($missions as $mission)
            @php
                $strategies = ($nodesByParent->get($mission->id) ?? collect())->where('node_type', 'strategy')->sortBy(['sort_order', 'id']);
                $sColor = $strategies->first()?->color ?: '#0e7490';
            @endphp
            <div class="border rounded-4 mb-3 overflow-hidden bg-white shadow-sm">
                <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: {{ $sColor }}12; border-bottom: 1px solid #edf2f7;">
                    <div>
                        <span class="badge text-white me-1" style="background:{{ $sColor }}">{{ $mission->code }}</span>
                        <b class="text-dark">{{ $mission->name }}</b>
                        @if($mission->description)<div class="small text-muted">{{ $mission->description }}</div>@endif
                    </div>
                    @if($canCreate || $canEdit || $canDelete)
                        <div class="d-flex flex-wrap gap-1">
                            @if($canCreate)
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                        data-url="{{ route('kpi.settings.strategy.nodes.store') }}" data-method="POST" data-title="เพิ่มยุทธศาสตร์ใต้ {{ $mission->code }}"
                                        data-node-type="strategy" data-parent-id="{{ $mission->id }}" data-code="S{{ $planNodes->where('node_type','strategy')->count() + 1 }}" data-color="#23845e" data-weight="25">
                                    <i class="fas fa-plus me-1"></i>ยุทธศาสตร์
                                </button>
                            @endif
                            @if($canEdit)
                                <button type="button" class="btn btn-sm btn-light border py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                        data-url="{{ route('kpi.settings.strategy.nodes.update', $mission) }}" data-method="PUT" data-title="แก้ไขพันธกิจ"
                                        data-node-type="mission" data-parent-id="" data-code="{{ $mission->code }}" data-name="{{ $mission->name }}" data-desc="{{ $mission->description }}" data-sort="{{ $mission->sort_order }}">
                                    <i class="fas fa-pen text-primary"></i>
                                </button>
                            @endif
                            @if($canDelete)
                                <form method="POST" action="{{ route('kpi.settings.strategy.nodes.destroy', $mission) }}" class="m-0" data-confirm="ลบพันธกิจ {{ $mission->code }} ใช่ไหม">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light border py-0 px-2"><i class="fas fa-trash text-danger"></i></button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="p-3">
                    @forelse($strategies as $strategy)
                        @php
                            $stColor = $strategy->color ?: '#0e7490';
                            $goals = ($nodesByParent->get($strategy->id) ?? collect())->where('node_type', 'goal')->sortBy(['sort_order', 'id']);
                        @endphp
                        <div class="border rounded-3 p-3 mb-2" style="border-left: 4px solid {{ $stColor }} !important;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <span class="badge text-white me-1" style="background:{{ $stColor }}">{{ $strategy->code }}</span>
                                    <b>{{ $strategy->name }}</b>
                                    @if($strategy->weight !== null)
                                        <span class="badge rounded-pill text-bg-light border ms-1">น้ำหนัก {{ K::number($strategy->weight) }}%</span>
                                    @endif
                                </div>
                                @if($canCreate || $canEdit || $canDelete)
                                    <div class="d-flex gap-1">
                                        @if($canCreate)
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                                    data-url="{{ route('kpi.settings.strategy.nodes.store') }}" data-method="POST" data-title="เพิ่มเป้าประสงค์ใต้ {{ $strategy->code }}"
                                                    data-node-type="goal" data-parent-id="{{ $strategy->id }}" data-code="G{{ $strategy->code }}">
                                                <i class="fas fa-plus me-1"></i>เป้าประสงค์
                                            </button>
                                        @endif
                                        @if($canEdit)
                                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                                    data-url="{{ route('kpi.settings.strategy.nodes.update', $strategy) }}" data-method="PUT" data-title="แก้ไขยุทธศาสตร์"
                                                    data-node-type="strategy" data-parent-id="{{ $mission->id }}" data-code="{{ $strategy->code }}" data-name="{{ $strategy->name }}" data-desc="{{ $strategy->description }}" data-weight="{{ $strategy->weight }}" data-color="{{ $stColor }}" data-sort="{{ $strategy->sort_order }}">
                                                <i class="fas fa-pen text-primary"></i>
                                            </button>
                                        @endif
                                        @if($canDelete)
                                            <form method="POST" action="{{ route('kpi.settings.strategy.nodes.destroy', $strategy) }}" class="m-0" data-confirm="ลบยุทธศาสตร์ {{ $strategy->code }} ใช่ไหม">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-light border py-0 px-2"><i class="fas fa-trash text-danger"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @foreach($goals as $goal)
                                @php $tactics = ($nodesByParent->get($goal->id) ?? collect())->where('node_type', 'tactic')->sortBy(['sort_order', 'id']); @endphp
                                <div class="bg-light rounded-3 p-2 px-3 mb-2">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div class="small">
                                            <b>เป้าประสงค์:</b> {{ $goal->name }}
                                            @if($goal->description)<span class="text-muted"> · {{ $goal->description }}</span>@endif
                                        </div>
                                        @if($canCreate || $canEdit || $canDelete)
                                            <div class="d-flex gap-1">
                                                @if($canCreate)
                                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                                            data-url="{{ route('kpi.settings.strategy.nodes.store') }}" data-method="POST" data-title="เพิ่มกลยุทธ์"
                                                            data-node-type="tactic" data-parent-id="{{ $goal->id }}" data-code="{{ preg_replace('/\D/', '', $strategy->code) }}.{{ $tactics->count() + 1 }}" data-sort="{{ $tactics->count() + 1 }}">
                                                        <i class="fas fa-plus me-1"></i>กลยุทธ์
                                                    </button>
                                                @endif
                                                @if($canEdit)
                                                    <button type="button" class="btn btn-sm btn-white border py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                                            data-url="{{ route('kpi.settings.strategy.nodes.update', $goal) }}" data-method="PUT" data-title="แก้ไขเป้าประสงค์"
                                                            data-node-type="goal" data-parent-id="{{ $strategy->id }}" data-code="{{ $goal->code }}" data-name="{{ $goal->name }}" data-desc="{{ $goal->description }}" data-sort="{{ $goal->sort_order }}">
                                                        <i class="fas fa-pen text-primary"></i>
                                                    </button>
                                                @endif
                                                @if($canDelete)
                                                    <form method="POST" action="{{ route('kpi.settings.strategy.nodes.destroy', $goal) }}" class="m-0" data-confirm="ลบเป้าประสงค์นี้ใช่ไหม">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-sm btn-white border py-0 px-2"><i class="fas fa-trash text-danger"></i></button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    @foreach($tactics as $tactic)
                                        @php $tLinks = $linksByTactic->get($tactic->id, collect()); @endphp
                                        <div class="bg-white border rounded-3 p-2 mt-2">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div class="small">
                                                    @if($tactic->tag)<span class="badge me-1" style="background:{{ $stColor }}20; color:{{ $stColor }};">{{ $tactic->tag }}</span>@endif
                                                    <b>{{ $tactic->code }} {{ $tactic->name }}</b>
                                                    @if($tactic->description)<span class="text-muted"> · {{ $tactic->description }}</span>@endif
                                                </div>
                                                @if($canCreate || $canEdit || $canDelete)
                                                    <div class="d-flex gap-1">
                                                        @if($canCreate)
                                                            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiLinkModal"
                                                                    data-tactic-id="{{ $tactic->id }}" data-tactic-label="{{ $tactic->code }} {{ $tactic->name }}">
                                                                <i class="fas fa-link me-1"></i>ผูก KPI
                                                            </button>
                                                        @endif
                                                        @if($canEdit)
                                                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" data-bs-toggle="modal" data-bs-target="#kpiNodeModal"
                                                                    data-url="{{ route('kpi.settings.strategy.nodes.update', $tactic) }}" data-method="PUT" data-title="แก้ไขกลยุทธ์"
                                                                    data-node-type="tactic" data-parent-id="{{ $goal->id }}" data-code="{{ $tactic->code }}" data-tag="{{ $tactic->tag }}" data-name="{{ $tactic->name }}" data-desc="{{ $tactic->description }}" data-sort="{{ $tactic->sort_order }}">
                                                                <i class="fas fa-pen text-primary"></i>
                                                            </button>
                                                        @endif
                                                        @if($canDelete)
                                                            <form method="POST" action="{{ route('kpi.settings.strategy.nodes.destroy', $tactic) }}" class="m-0" data-confirm="ลบกลยุทธ์ {{ $tactic->code }} ใช่ไหม">
                                                                @csrf @method('DELETE')
                                                                <button class="btn btn-sm btn-light border py-0 px-2"><i class="fas fa-trash text-danger"></i></button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>

                                            @if($tLinks->isNotEmpty())
                                                <div class="mt-2 pt-2 border-top d-flex flex-column gap-1">
                                                    @foreach($tLinks as $lk)
                                                        @php $it = $lk->item; $tp = $it?->template; @endphp
                                                        @continue(!$it || !$tp)
                                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small py-1 px-2 rounded-2" style="background:#f8fafc;">
                                                            <div>
                                                                @if($lk->sp_code)<span class="badge text-white me-1" style="background:{{ $stColor }}">{{ $lk->sp_code }}</span>@endif
                                                                @if($lk->annual_focus_id)<span class="badge text-bg-warning me-1">★ เข็มมุ่ง</span>@endif
                                                                <a href="{{ route('kpi.show', $it) }}" class="text-decoration-none text-dark fw-semibold kpi-open-result">{{ $tp->name }}</a>
                                                                <span class="text-muted ms-1">· เป้า {{ K::targetText($it->target_op, $it->target_value, $tp->multiplier, $tp->unit_label, $tp->scale_labels) }}</span>
                                                                @if($lk->source_tag)<span class="badge text-bg-light border ms-1">{{ $lk->source_tag }}</span>@endif
                                                            </div>
                                                            @if($canDelete)
                                                                <form method="POST" action="{{ route('kpi.settings.strategy.links.destroy', $lk) }}" class="m-0" data-confirm="ยกเลิกการผูกตัวชี้วัดนี้ออกจากกลยุทธ์ {{ $tactic->code }} ใช่ไหม (ตัวชี้วัดและผลเดิมไม่ถูกลบ)">
                                                                    @csrf @method('DELETE')
                                                                    <button class="btn btn-sm btn-link text-danger py-0 px-1" title="ยกเลิกการผูก"><i class="fas fa-unlink"></i></button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <div class="small text-muted">ยังไม่มีรายการยุทธศาสตร์ใต้พันธกิจนี้</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    @endif

    {{-- Modal: แก้ไขแผนยุทธศาสตร์ --}}
    @if($canEdit)
        @php
            $valuesText = collect($selectedPlan->values_json ?? [])->map(fn ($v) => implode(' | ', [$v['letter'] ?? '', $v['title'] ?? '', $v['desc'] ?? '', $v['color'] ?? '']))->implode("\n");
            $coreData = $selectedPlan->core_competencies_json ?? [];
            $coreItemsText = collect($coreData['items'] ?? [])->map(fn ($c) => ($c['title'] ?? '') . ' | ' . ($c['desc'] ?? ''))->implode("\n");
            $gatesText = implode("\n", $selectedPlan->investment_gates_json ?? []);
        @endphp
        <div class="modal fade" id="kpiEditPlanModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form method="POST" action="{{ route('kpi.settings.strategy.plans.update', $selectedPlan) }}" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    @csrf @method('PUT')
                    <input type="hidden" name="redirect_year" value="{{ $year }}">
                    <div class="modal-header kpi-modal-header border-0">
                        <h5 class="modal-title fw-bold"><i class="fas fa-compass me-2"></i>แก้ไขข้อมูลแผนยุทธศาสตร์</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3 p-md-4">
                        <div class="row g-2">
                            <div class="col-md-8"><label class="form-label small mb-0">ชื่อแผน</label><input name="name" class="form-control" required value="{{ $selectedPlan->name }}"></div>
                            <div class="col-6 col-md-2"><label class="form-label small mb-0">ปีเริ่ม</label><input name="start_year" type="number" class="form-control" required value="{{ $selectedPlan->start_year }}"></div>
                            <div class="col-6 col-md-2"><label class="form-label small mb-0">ปีสิ้นสุด</label><input name="end_year" type="number" class="form-control" required value="{{ $selectedPlan->end_year }}"></div>
                            <div class="col-12"><label class="form-label small mb-0">วิสัยทัศน์ (Vision)</label><textarea name="vision" rows="2" class="form-control" required>{{ $selectedPlan->vision }}</textarea></div>
                            <div class="col-12"><label class="form-label small mb-0">เข็มมุ่งระยะ 5 ปี</label><textarea name="long_focus" rows="2" class="form-control">{{ $selectedPlan->long_focus }}</textarea></div>
                            <div class="col-md-4"><label class="form-label small mb-0">รหัสคะแนนรวมแผน</label><input name="sp_code" class="form-control" value="{{ $selectedPlan->sp_code }}"></div>
                            <div class="col-md-3"><label class="form-label small mb-0">เกณฑ์คะแนนผ่าน (%)</label><input name="target_score" type="number" step="0.01" class="form-control" required value="{{ $selectedPlan->target_score }}"></div>
                            <div class="col-md-5">
                                <label class="form-label small mb-0">วิธีคิดคะแนนรวม (SP0.0.01)</label>
                                <select name="scoring_mode" class="form-select">
                                    @foreach(KpiStrategyService::SCORING_MODES as $mKey => $mLabel)
                                        <option value="{{ $mKey }}" @selected($selectedPlan->scoring_mode === $mKey)>{{ $mLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label small mb-0">คำขวัญค่านิยมองค์กร (Motto)</label><input name="motto" class="form-control" value="{{ $selectedPlan->motto }}"></div>
                            <div class="col-12"><label class="form-label small mb-0">ค่านิยมองค์กร (บรรทัดละ 1 ข้อ รูปแบบ <code>ตัวอักษร | ชื่อ | คำอธิบาย | สีhex</code>)</label><textarea name="values_text" rows="4" class="form-control form-control-sm">{{ $valuesText }}</textarea></div>
                            <div class="col-12"><label class="form-label small mb-0">สโลแกนสมรรถนะหลัก (Core Competency)</label><input name="core_slogan" class="form-control" value="{{ $coreData['slogan'] ?? '' }}"></div>
                            <div class="col-12"><label class="form-label small mb-0">รายการสมรรถนะหลัก (บรรทัดละ 1 ข้อ รูปแบบ <code>หัวข้อ | รายละเอียด</code>)</label><textarea name="core_items_text" rows="2" class="form-control form-control-sm">{{ $coreItemsText }}</textarea></div>
                            <div class="col-12"><label class="form-label small mb-0">เกณฑ์ผ่านประตูลงทุน (บรรทัดละ 1 ข้อ)</label><textarea name="investment_gates_text" rows="2" class="form-control form-control-sm">{{ $gatesText }}</textarea></div>
                            <div class="col-12 mt-2">
                                <label class="form-label small fw-bold mb-1">Roadmap รายปี ({{ $selectedPlan->start_year }}–{{ $selectedPlan->end_year }})</label>
                                @for($yr = $selectedPlan->start_year; $yr <= $selectedPlan->end_year; $yr++)
                                    @php $py = $planYearsMap->get($yr); @endphp
                                    <div class="row g-2 mb-1 align-items-center">
                                        <div class="col-md-2"><span class="badge text-bg-light border w-100 py-2">ปีงบ {{ $yr }}</span></div>
                                        <div class="col-md-3"><input name="roadmap[{{ $yr }}][title]" class="form-control form-control-sm" placeholder="หัวข้อปี" value="{{ $py?->roadmap_title }}"></div>
                                        <div class="col-md-7"><input name="roadmap[{{ $yr }}][detail]" class="form-control form-control-sm" placeholder="จุดเน้นของปีนี้" value="{{ $py?->roadmap_detail }}"></div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-1"></i>บันทึกแผน</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal: เพิ่ม/แก้ไขโหนด (พันธกิจ/ยุทธศาสตร์/เป้าประสงค์/กลยุทธ์) --}}
    @if($canCreate || $canEdit)
        <div class="modal fade" id="kpiNodeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    @csrf
                    <input type="hidden" name="_method" value="POST">
                    <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
                    <input type="hidden" name="node_type" value="mission">
                    <input type="hidden" name="parent_id" value="">
                    <div class="modal-header kpi-modal-header border-0">
                        <h5 class="modal-title fw-bold"></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-4"><label class="form-label small mb-0">รหัส</label><input name="code" class="form-control" required maxlength="30"></div>
                            <div class="col-4 kpi-node-tag"><label class="form-label small mb-0">แท็ก (ST/WO)</label><input name="tag" class="form-control" maxlength="30"></div>
                            <div class="col-4"><label class="form-label small mb-0">ลำดับ</label><input name="sort_order" type="number" min="0" class="form-control" value="0"></div>
                            <div class="col-12"><label class="form-label small mb-0">ชื่อรายการ</label><input name="name" class="form-control" required maxlength="500"></div>
                            <div class="col-12"><label class="form-label small mb-0">คำอธิบาย / ผลลัพธ์ที่คาดหวัง</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                            <div class="col-6 kpi-node-strategy"><label class="form-label small mb-0">น้ำหนักยุทธศาสตร์ (%)</label><input name="weight" type="number" step="0.01" min="0" max="100" class="form-control"></div>
                            <div class="col-6 kpi-node-strategy"><label class="form-label small mb-0">สีประจำยุทธศาสตร์</label><input name="color" type="color" class="form-control form-control-color w-100" value="#23845e"></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-1"></i>บันทึก</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: เพิ่ม/แก้ไขเข็มมุ่งประจำปี --}}
        <div class="modal fade" id="kpiFocusModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    @csrf
                    <input type="hidden" name="_method" value="POST">
                    <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
                    <input type="hidden" name="budget_year" value="{{ $year }}">
                    <div class="modal-header kpi-modal-header border-0">
                        <h5 class="modal-title fw-bold"></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2"><label class="form-label small mb-0">หัวข้อเข็มมุ่งปีงบ {{ $year }}</label><input name="title" class="form-control" required maxlength="500"></div>
                        <div class="mb-2"><label class="form-label small mb-0">รายละเอียด</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                        <div><label class="form-label small mb-0">ลำดับ</label><input name="sort_order" type="number" min="0" class="form-control" value="1"></div>
                    </div>
                    <div class="modal-footer border-0 bg-light">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-1"></i>บันทึก</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: ผูก KPI เข้ากลยุทธ์ --}}
        <div class="modal fade" id="kpiLinkModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('kpi.settings.strategy.links.store') }}" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    @csrf
                    <input type="hidden" name="tactic_id" value="">
                    <div class="modal-header kpi-modal-header border-0">
                        <h5 class="modal-title fw-bold"><i class="fas fa-link me-2"></i>ผูก KPI เข้ากลยุทธ์</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border py-2 small mb-2"><b>กลยุทธ์:</b> <span class="kpi-link-tactic-label"></span></div>
                        <div class="mb-2">
                            <label class="form-label small mb-0">เลือกตัวชี้วัด (ปีงบ {{ $year }})</label>
                            <select name="item_id" class="form-select" required>
                                <option value="">— เลือกตัวชี้วัด —</option>
                                @foreach($items->where('active', 'Y') as $it)
                                    <option value="{{ $it->id }}">[{{ $ownerName($it) }}] {{ $it->template->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small mb-0">รหัส SP (ว่าง=รันอัตโนมัติ)</label><input name="sp_code" class="form-control" maxlength="30" placeholder="เช่น SP1.2.05"></div>
                            <div class="col-6"><label class="form-label small mb-0">ป้ายที่มา</label><input name="source_tag" class="form-control" maxlength="60" placeholder="เช่น PCT, จากแผน"></div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-0">ผูกกับเข็มมุ่งปี {{ $year }} (ถ้ามี)</label>
                            <select name="annual_focus_id" class="form-select">
                                <option value="">— ไม่ใช่ตัวชี้วัดเข็มมุ่ง —</option>
                                @foreach($planFocuses as $focus)
                                    <option value="{{ $focus->id }}">★ {{ $focus->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" name="is_primary" value="1" id="kpiLinkPrimary" checked>
                            <label class="form-check-label small" for="kpiLinkPrimary">เป็นตัวชี้วัดหลัก (นำไปคำนวณคะแนนยุทธศาสตร์ และแสดงในหน้า KPI องค์กรอัตโนมัติ)</label>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button class="btn btn-primary rounded-pill px-4"><i class="fas fa-link me-1"></i>ผูกตัวชี้วัด</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif

{{-- Modal: สร้างแผน 5 ปีใหม่ --}}
@if($canCreate)
    <div class="modal fade" id="kpiNewPlanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('kpi.settings.strategy.plans.store') }}" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                @csrf
                <input type="hidden" name="redirect_year" value="{{ $year }}">
                <div class="modal-header kpi-modal-header border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus me-2"></i>สร้างแผนยุทธศาสตร์ 5 ปีใหม่</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small mb-0">ชื่อแผน</label><input name="name" class="form-control" required placeholder="เช่น แผนยุทธศาสตร์ โรงพยาบาล พ.ศ. 2575–2579"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small mb-0">ปีงบเริ่ม (พ.ศ.)</label><input name="start_year" type="number" class="form-control" required value="{{ max($year, 2570) }}"></div>
                        <div class="col-6"><label class="form-label small mb-0">ปีงบสิ้นสุด (พ.ศ.)</label><input name="end_year" type="number" class="form-control" required value="{{ max($year, 2570) + 4 }}"></div>
                    </div>
                    <div class="mb-2"><label class="form-label small mb-0">วิสัยทัศน์ (Vision)</label><textarea name="vision" rows="2" class="form-control" required></textarea></div>
                    <div class="row g-2">
                        <div class="col-5"><label class="form-label small mb-0">เกณฑ์ผ่านแผน (%)</label><input name="target_score" type="number" step="0.01" class="form-control" required value="80"></div>
                        <div class="col-7">
                            <label class="form-label small mb-0">วิธีคิดคะแนน</label>
                            <select name="scoring_mode" class="form-select">
                                @foreach(KpiStrategyService::SCORING_MODES as $mKey => $mLabel)
                                    <option value="{{ $mKey }}">{{ $mLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-1"></i>สร้างแผน</button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
    document.getElementById('kpiNodeModal')?.addEventListener('show.bs.modal', e => {
        const d = e.relatedTarget.dataset;
        const form = e.target.querySelector('form');
        form.reset();
        form.action = d.url;
        form.elements._method.value = d.method;
        form.elements.node_type.value = d.nodeType;
        form.elements.parent_id.value = d.parentId || '';
        form.elements.code.value = d.code || '';
        form.elements.tag.value = d.tag || '';
        form.elements.name.value = d.name || '';
        form.elements.description.value = d.desc || '';
        form.elements.sort_order.value = d.sort || 0;
        if (d.weight) form.elements.weight.value = d.weight;
        if (d.color) form.elements.color.value = d.color;
        e.target.querySelector('.modal-title').textContent = d.title;
        e.target.querySelectorAll('.kpi-node-strategy').forEach(el => el.style.display = d.nodeType === 'strategy' ? '' : 'none');
        e.target.querySelectorAll('.kpi-node-tag').forEach(el => el.style.display = d.nodeType === 'tactic' ? '' : 'none');
    });

    document.getElementById('kpiFocusModal')?.addEventListener('show.bs.modal', e => {
        const d = e.relatedTarget.dataset;
        const form = e.target.querySelector('form');
        form.reset();
        form.action = d.url;
        form.elements._method.value = d.method;
        form.elements.title.value = d.focusTitle || '';
        form.elements.description.value = d.focusDesc || '';
        form.elements.sort_order.value = d.sort || 1;
        e.target.querySelector('.modal-title').textContent = d.title;
    });

    document.getElementById('kpiLinkModal')?.addEventListener('show.bs.modal', e => {
        const d = e.relatedTarget.dataset;
        const form = e.target.querySelector('form');
        form.reset();
        form.elements.tactic_id.value = d.tacticId;
        e.target.querySelector('.kpi-link-tactic-label').textContent = d.tacticLabel;
    });
</script>
@endpush
