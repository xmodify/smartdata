@extends('layouts.app')

@section('title', 'แผนยุทธศาสตร์ รพ. - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('content')
@php use App\Services\Kpi\KpiService as K; @endphp
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', [
        'title' => 'แผนยุทธศาสตร์ รพ.',
        'icon' => 'fa-compass',
        'subtitle' => $plan ? ($plan->name . ' · ศึกษาวิสัยทัศน์ พันธกิจ ค่านิยม ยุทธศาสตร์ และแผนผังเชื่อมโยง KPI') : 'ทิศทางองค์กรและแผนยุทธศาสตร์โรงพยาบาล',
    ])

    @if(!$plan || !$dash)
        <div class="kpi-card text-center py-5">
            <i class="fas fa-compass fa-2x text-muted mb-2"></i>
            <div class="fw-bold mb-1">ยังไม่มีแผนยุทธศาสตร์สำหรับปีงบประมาณ {{ $year }}</div>
            <div class="small text-muted mb-3">ผู้ดูแล KPI สามารถสร้างหรือนำเข้าโครงแผนยุทธศาสตร์ได้ที่หน้าตั้งค่า</div>
            @if(auth()->user()->canModule('kpi.settings', 'create'))
                <a href="{{ route('kpi.settings', ['tab' => 'strategy', 'year' => $year]) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-sliders-h me-1"></i>ไปหน้าตั้งค่าแผนยุทธศาสตร์
                </a>
            @endif
        </div>
    @else
        {{-- แถบสลับแท็บ: ทิศทางองค์กร | แผนผัง Mind Map --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('kpi.strategy', ['year' => $year, 'tab' => 'overview']) }}"
                   class="btn btn-sm rounded-pill px-3 {{ $tab === 'overview' ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="fas fa-book-open me-1"></i>ทิศทางองค์กร (วิสัยทัศน์ • พันธกิจ • ค่านิยม • ยุทธศาสตร์)
                </a>
                <a href="{{ route('kpi.strategy', ['year' => $year, 'tab' => 'mindmap', 'mode' => $liveMode ? 'live' : null]) }}"
                   class="btn btn-sm rounded-pill px-3 {{ $tab === 'mindmap' ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="fas fa-diagram-project me-1"></i>แผนผัง Mind Map
                </a>
            </div>
            <a href="{{ route('kpi.org', ['year' => $year]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 bg-white">
                <i class="fas fa-chart-line me-1"></i>ดูคะแนนและติดตามผล KPI องค์กร
            </a>
        </div>

        @if($tab === 'mindmap')
            @include('smartdata.kpi.partials._strategy_mindmap', ['dash' => $dash, 'liveMode' => $liveMode])
        @else
            {{-- 1. Hero Vision Banner --}}
            <div class="kpi-vision-hero mb-3">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-8">
                        <div class="small text-uppercase fw-semibold opacity-75 mb-1">
                            <i class="fas fa-star me-1 text-warning"></i>วิสัยทัศน์ พ.ศ. {{ $plan->start_year }}–{{ $plan->end_year }}
                        </div>
                        <h3 class="fw-bold mb-2 text-white" style="line-height:1.4;">“{{ $plan->vision }}”</h3>
                        @if($plan->long_focus)
                            <div class="small opacity-90"><span class="badge bg-warning text-dark me-1">เข็มมุ่ง {{ $plan->end_year }}</span>{{ $plan->long_focus }}</div>
                        @endif
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="kpi-vision-kpi-box d-inline-block text-start">
                            <div class="small opacity-75">ตัวชี้วัดความสำเร็จของแผน ({{ $dash['overall']['sp_code'] }})</div>
                            <div class="fw-bold fs-5">คะแนนถ่วงน้ำหนัก ≥ {{ K::number($dash['overall']['target_score']) }}%</div>
                            <div class="small mt-1">
                                ปีงบ {{ $year }}:
                                @if($dash['overall']['score'] !== null)
                                    <span class="badge {{ $dash['overall']['status'] === 'ok' ? 'bg-success' : 'bg-danger' }}">ทำได้ {{ K::number($dash['overall']['score']) }}%</span>
                                @else
                                    <span class="badge bg-light text-dark">รอผลการประเมิน</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. เข็มมุ่งประจำปีงบ --}}
            @if($dash['focuses']->isNotEmpty())
                <div class="kpi-card mb-3" style="background: linear-gradient(135deg, #fffaf0 0%, #ffffff 100%); border: 1px solid #f6c48f;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="fw-bold" style="color:#b5651a;"><i class="fas fa-bullseye me-1"></i>เข็มมุ่งประจำปีงบประมาณ {{ $year }}</div>
                        <span class="small text-muted">จุดเน้นสำคัญที่ทุกหน่วยงานร่วมขับเคลื่อนในปีนี้</span>
                    </div>
                    <div class="row g-2">
                        @foreach($dash['focuses'] as $idx => $fc)
                            <div class="col-md-6">
                                <div class="bg-white border rounded-3 p-3 h-100" style="border-color:#fde68a !important;">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="badge rounded-pill text-bg-warning text-dark fw-bold mt-1">★ {{ $idx + 1 }}</span>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $fc['focus']->title }}</div>
                                            @if($fc['focus']->description)
                                                <div class="small text-muted mt-1">{{ $fc['focus']->description }}</div>
                                            @endif
                                            @if($fc['kpis']->isNotEmpty())
                                                <div class="d-flex flex-wrap gap-1 mt-2">
                                                    @foreach($fc['kpis'] as $fk)
                                                        <a href="{{ route('kpi.show', $fk['item']) }}" class="badge rounded-pill text-decoration-none kpi-open-result kpi-{{ $fk['status'] }}">
                                                            {{ $fk['sp_code'] ?: 'KPI' }} · ผล {{ $fk['actual'] }} (เป้า {{ $fk['target'] }})
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 3. ค่านิยมองค์กร (VALUE) & สมรรถนะหลัก (Core Competency) --}}
            @php
                $values = $plan->values_json ?? [];
                $core = $plan->core_competencies_json ?? [];
                $coreItems = $core['items'] ?? [];
            @endphp
            @if(!empty($values) || !empty($coreItems))
                <div class="row g-3 mb-3">
                    @if(!empty($values))
                        <div class="col-lg-7">
                            <div class="kpi-card h-100 mb-0">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="fw-bold text-dark"><i class="fas fa-heart text-danger me-1"></i>ค่านิยมองค์กร <span style="color:#e8892b;">VALUE</span></div>
                                    @if($plan->motto)
                                        <span class="badge rounded-pill px-3 py-2 text-white" style="background:#174a3c;">“{{ $plan->motto }}”</span>
                                    @endif
                                </div>
                                <div class="d-flex flex-column gap-2 mt-2">
                                    @foreach($values as $v)
                                        <div class="d-flex align-items-start gap-2 p-2 rounded-3" style="background:#f8fafc;">
                                            <span class="kpi-val-dot" style="background:{{ $v['color'] ?? '#23845e' }}">{{ $v['letter'] ?? '' }}</span>
                                            <div>
                                                <b style="color:{{ $v['color'] ?? '#23845e' }}">{{ $v['title'] ?? '' }}</b>
                                                <div class="small text-muted">{{ $v['desc'] ?? '' }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                    @if(!empty($coreItems) || !empty($core['slogan']))
                        <div class="col-lg-5">
                            <div class="kpi-card h-100 mb-0" style="background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 100%); border: 1px solid #99f6e4;">
                                <div class="fw-bold mb-2" style="color:#0b5f58;"><i class="fas fa-gem me-1"></i>สมรรถนะหลักองค์กร (Core Competency)</div>
                                @if(!empty($core['slogan']))
                                    <div class="rounded-3 p-2 px-3 text-white text-center fw-semibold mb-3" style="background:#0f766e;">“{{ $core['slogan'] }}”</div>
                                @endif
                                <div class="d-flex flex-column gap-2">
                                    @foreach($coreItems as $idx => $ci)
                                        <div class="d-flex align-items-start gap-2 bg-white border rounded-3 p-2">
                                            <span class="kpi-val-dot" style="background:#0f766e">{{ $ci['no'] ?? ($idx + 1) }}</span>
                                            <div>
                                                <b class="small" style="color:#0b5f58;">{{ $ci['title'] ?? '' }}</b>
                                                <div class="small text-muted">{{ $ci['desc'] ?? '' }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- 4. พันธกิจ (M1–M4) → ยุทธศาสตร์ (S1–S4) → เป้าประสงค์ → กลยุทธ์ → KPI --}}
            <div class="mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-layer-group me-1 text-primary"></i>ร้อยเรียงพันธกิจ → ยุทธศาสตร์ ({{ count($dash['strategies']) }} เสาหลัก) → เป้าประสงค์ → กลยุทธ์ → ตัวชี้วัด</h6>
                <span class="small text-muted">คลิกที่แต่ละยุทธศาสตร์เพื่อศึกษากลยุทธ์และตัวชี้วัดที่เชื่อมโยง</span>
            </div>
            <div class="row g-3 mb-3">
                @foreach($dash['strategies'] as $st)
                    <div class="col-lg-6">
                        <div class="kpi-card h-100 mb-0 p-0 overflow-hidden" style="border: 1px solid {{ $st['color'] }}40;">
                            <div class="p-3 text-white" style="background: {{ $st['color'] }};">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="small opacity-85">
                                            <span class="badge bg-white text-dark me-1">{{ $st['mission']->code }}</span>{{ $st['mission']->name }}
                                        </div>
                                        <div class="fw-bold mt-1">{{ $st['code'] }} {{ $st['name'] }}</div>
                                    </div>
                                    <span class="badge bg-white fw-bold fs-6" style="color:{{ $st['color'] }};">{{ K::number($st['weight']) }}%</span>
                                </div>
                            </div>
                            <div class="p-3">
                                @if($st['mission']->description)
                                    <div class="small text-muted mb-2 pb-2 border-bottom"><b>พันธกิจ:</b> {{ $st['mission']->description }}</div>
                                @endif
                                @foreach($st['goals'] as $g)
                                    <div class="rounded-3 p-2 px-3 mb-2 small" style="background: {{ $st['color'] }}12;">
                                        <b>เป้าประสงค์:</b> {{ $g['node']->name }}
                                        @if($g['node']->description)<div class="text-muted">{{ $g['node']->description }}</div>@endif
                                    </div>
                                    @foreach($g['tactics'] as $tc)
                                        <details class="border rounded-3 px-3 py-2 mb-2 bg-white">
                                            <summary class="small fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-1" style="cursor:pointer;">
                                                <span>
                                                    @if($tc['node']->tag)<span class="badge me-1" style="background:{{ $st['color'] }}20; color:{{ $st['color'] }};">{{ $tc['node']->tag }}</span>@endif
                                                    {{ $tc['node']->code }} {{ $tc['node']->name }}
                                                </span>
                                                <span class="badge rounded-pill text-bg-light border fw-normal">{{ count($tc['kpis']) }} KPI</span>
                                            </summary>
                                            @if($tc['node']->description)
                                                <div class="small text-muted mt-1">{{ $tc['node']->description }}</div>
                                            @endif
                                            @if(!empty($tc['kpis']))
                                                <div class="mt-2 pt-2 border-top d-flex flex-column gap-1">
                                                    @foreach($tc['kpis'] as $kRow)
                                                        <a href="{{ route('kpi.show', $kRow['item']) }}" class="text-decoration-none text-dark small d-flex flex-wrap justify-content-between align-items-center gap-1 py-1 px-2 rounded-2 kpi-open-result" style="background:#f8fafc;">
                                                            <span>
                                                                @if($kRow['sp_code'])<b style="color:{{ $st['color'] }}">{{ $kRow['sp_code'] }}</b> @endif
                                                                @if($kRow['is_focus'])<span class="badge text-bg-warning">★</span> @endif
                                                                {{ $kRow['item']->template->name }}
                                                            </span>
                                                            <span class="text-nowrap">
                                                                <span class="text-muted me-1">เป้า {{ $kRow['formatted_target'] }}</span>
                                                                <span class="kpi-badge kpi-{{ $kRow['annual_status'] }}">{{ $kRow['formatted_actual'] }}</span>
                                                            </span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </details>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- 5. Roadmap 5 ปี + เกณฑ์ประตูลงทุน --}}
            @if(!empty($dash['roadmap']) || !empty($plan->investment_gates_json))
                <div class="kpi-card">
                    <div class="fw-bold text-dark mb-2"><i class="fas fa-road me-1 text-primary"></i>Roadmap {{ $plan->start_year }}–{{ $plan->end_year }} · แผนขับเคลื่อนรายปี</div>
                    <div class="kpi-mm-road">
                        @foreach($dash['roadmap'] as $rm)
                            <div class="kpi-mm-yr {{ $rm['is_current'] ? 'is-now' : '' }}">
                                <b>{{ $rm['year'] }} {{ $rm['title'] }} @if($rm['is_current'])<span style="color:#b5651a">★ ปีที่ดู</span>@endif</b>
                                <span>{{ $rm['detail'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if(!empty($plan->investment_gates_json))
                        <div class="mt-3 pt-2 border-top small">
                            <b class="text-dark"><i class="fas fa-shield-halved me-1 text-success"></i>เกณฑ์ผ่านประตูลงทุน ({{ count($plan->investment_gates_json) }} ข้อ):</b>
                            <span class="d-inline-flex flex-wrap gap-1 ms-1">
                                @foreach($plan->investment_gates_json as $gate)
                                    <span class="badge rounded-pill text-bg-light border text-dark fw-normal">{{ $gate }}</span>
                                @endforeach
                            </span>
                        </div>
                    @endif
                </div>
            @endif
        @endif
    @endif

    @include('smartdata.kpi.partials._modal_host')
</div>
@endsection
