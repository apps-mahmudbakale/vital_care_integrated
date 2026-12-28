@php $patient = $checkIn->patient; @endphp

<div class="modal-header">
    <h5 class="modal-title">
        <i class="ti tabler-file-description me-2"></i>
        Visit Chart — {{ $patient->user->FullName() }}
        <small class="text-muted fw-normal ms-2">{{ $checkIn->created_at->format('d M Y') }}</small>
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body p-3">
    {{-- Patient Header --}}
    <div class="card mb-4 border-0 shadow-none bg-label-primary">
        <div class="card-body py-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar">
                    <span class="avatar-initial rounded bg-primary"><i class="ti tabler-user"></i></span>
                </div>
                <div class="flex-grow-1">
                    <h5 class="mb-0 fw-bold text-primary">{{ $patient->user->FullName() }}</h5>
                    <div class="d-flex flex-wrap gap-3 mt-1 small text-muted">
                        <span><i class="ti tabler-id-badge me-1"></i>{{ $patient->hospital_no }}</span>
                        <span><i class="ti tabler-calendar me-1"></i>{{ $patient->getAge() }}</span>
                        <span><i class="ti tabler-gender-{{ strtolower($patient->gender) == 'male' ? 'male' : 'female' }} me-1"></i>{{ $patient->gender }}</span>
                        <span><i class="ti tabler-shield-check me-1"></i>{{ $patient->hmo->name ?? 'Self Pay' }}</span>
                    </div>
                </div>
                <div class="text-end">
                    <small class="text-muted d-block">Visit Date</small>
                    <span class="fw-bold">{{ $checkIn->created_at->format('d M Y, H:i') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <ul class="nav nav-tabs nav-fill mb-3" id="viewChartTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#vc-vitals" type="button">
                <i class="ti tabler-activity me-1"></i> Vitals
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-complaint" type="button">
                <i class="ti tabler-history me-1"></i> Medical History
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-findings" type="button">
                <i class="ti tabler-search me-1"></i> Findings
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-diagnosis" type="button">
                <i class="ti tabler-report-medical me-1"></i> Diagnosis
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-plan" type="button">
                <i class="ti tabler-stethoscope me-1"></i> Plan
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-investigations" type="button">
                <i class="ti tabler-microscope me-1"></i> Investigations
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-prescriptions" type="button">
                <i class="ti tabler-pill me-1"></i> Prescriptions
            </button>
        </li>
        @if(app(App\Settings\SystemSettings::class)->show_ophthalmology)
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vc-ophthalmology" type="button">
                <i class="ti tabler-eye me-1"></i> Ophthalmology
            </button>
        </li>
        @endif
    </ul>

    <div class="tab-content" style="min-height: 300px; max-height: 60vh; overflow-y: auto;">

        {{-- Vitals --}}
        <div class="tab-pane fade show active" id="vc-vitals">
            @if($vitals->isEmpty())
                <p class="text-muted text-center py-4"><i class="ti tabler-activity me-1"></i> No vitals recorded.</p>
            @else
            <div class="row g-3">
                @foreach($vitals as $v)
                @php $colors = ['primary','success','info','warning','danger','secondary']; $c = $colors[$loop->index % count($colors)]; @endphp
                <div class="col-md-4 col-6">
                    <div class="card border-top border-3 border-{{ $c }} text-center mb-0">
                        <div class="card-body py-3">
                            <p class="text-{{ $c }} fw-bold small mb-1 text-truncate">{{ $v->reference->name ?? '—' }}</p>
                            <h4 class="mb-0">{{ $v->value }}</h4>
                            <small class="text-muted">{{ $v->reference->unit ?? '' }}</small>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Medical History --}}
        <div class="tab-pane fade" id="vc-complaint">
            <h6 class="fw-bold mb-2">Medical History</h6>
            @if($checkIn->presenting_complaint)
                <div class="border rounded p-3 bg-light">
                    {!! $checkIn->presenting_complaint->toHtml() !!}
                </div>
            @else
                <p class="text-muted">No medical history recorded.</p>
            @endif
        </div>

        {{-- Findings --}}
        <div class="tab-pane fade" id="vc-findings">
            <h6 class="fw-bold mb-2">Examination Findings</h6>
            @if($checkIn->findings)
                <div class="border rounded p-3 bg-light">
                    {!! $checkIn->findings->toHtml() !!}
                </div>
            @else
                <p class="text-muted">No findings recorded.</p>
            @endif
        </div>

        {{-- Diagnosis --}}
        <div class="tab-pane fade" id="vc-diagnosis">
            @if($diagnoses->isEmpty())
                <p class="text-muted text-center py-4">No diagnoses recorded.</p>
            @else
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>ICD-10</th><th>Diagnosis</th><th>Status</th><th>Notes</th></tr></thead>
                    <tbody>
                        @foreach($diagnoses as $d)
                        <tr>
                            <td><span class="badge bg-label-primary">{{ $d->icd10->number ?? '—' }}</span></td>
                            <td>{{ $d->icd10->name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-label-{{ $d->status == 'confirmed' ? 'success' : ($d->status == 'suspected' ? 'warning' : 'secondary') }}">
                                    {{ ucfirst(str_replace('_', ' ', $d->status)) }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $d->notes ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        {{-- Plan --}}
        <div class="tab-pane fade" id="vc-plan">
            <h6 class="fw-bold mb-2">Treatment Plan</h6>
            @if($checkIn->treatment_plan)
                <div class="border rounded p-3 bg-light mb-4">
                    {!! $checkIn->treatment_plan->toHtml() !!}
                </div>
            @else
                <p class="text-muted mb-4">No treatment plan recorded.</p>
            @endif

            @if($procedures->isNotEmpty())
            <h6 class="fw-bold mb-2">Procedures</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Procedure</th><th>ICD-10</th><th>Notes</th></tr></thead>
                    <tbody>
                        @foreach($procedures as $p)
                        <tr>
                            <td>{{ $p->procedure->name ?? '—' }}</td>
                            <td class="small text-muted">{{ $p->icd10 ? $p->icd10->number . ' - ' . $p->icd10->name : '—' }}</td>
                            <td class="small text-muted">{{ $p->notes ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        {{-- Investigations --}}
        <div class="tab-pane fade" id="vc-investigations">
            @if($labRequests->isEmpty() && $radiologyRequests->isEmpty())
                <p class="text-muted text-center py-4">No investigations ordered.</p>
            @else
                @if($labRequests->isNotEmpty())
                <h6 class="fw-bold mb-2"><i class="ti tabler-flask me-1"></i> Lab</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>Test</th><th>Priority</th><th>Status</th><th>Notes</th></tr></thead>
                        <tbody>
                            @foreach($labRequests as $lr)
                            <tr>
                                <td>{{ $lr->test->name ?? '—' }}</td>
                                <td><span class="badge bg-label-info">{{ $lr->priority }}</span></td>
                                <td><span class="badge bg-label-{{ $lr->status == 'Completed' ? 'success' : 'warning' }}">{{ $lr->status }}</span></td>
                                <td class="small text-muted">{{ $lr->request_note ?: '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                @if($radiologyRequests->isNotEmpty())
                <h6 class="fw-bold mb-2"><i class="ti tabler-scan me-1"></i> Radiology</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>Test</th><th>Priority</th><th>Status</th><th>Notes</th></tr></thead>
                        <tbody>
                            @foreach($radiologyRequests as $rr)
                            <tr>
                                <td>{{ $rr->test->name ?? '—' }}</td>
                                <td><span class="badge bg-label-info">{{ $rr->priority }}</span></td>
                                <td><span class="badge bg-label-{{ $rr->status == 'Completed' ? 'success' : 'warning' }}">{{ $rr->status }}</span></td>
                                <td class="small text-muted">{{ $rr->request_note ?: '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            @endif
        </div>

        {{-- Prescriptions --}}
        <div class="tab-pane fade" id="vc-prescriptions">
            @if($drugRequests->isEmpty())
                <p class="text-muted text-center py-4">No prescriptions recorded.</p>
            @else
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Drug</th><th>Dose</th><th>Frequency</th><th>Duration</th><th>Notes</th></tr></thead>
                    <tbody>
                        @foreach($drugRequests as $dr)
                        <tr>
                            <td>
                                <span class="fw-medium">{{ $dr->drug->name ?? $dr->generic->name ?? '—' }}</span>
                                @if($dr->drug && $dr->generic)
                                    <small class="text-muted d-block">{{ $dr->generic->name }}</small>
                                @endif
                            </td>
                            <td>{{ $dr->dosage ?: '—' }}</td>
                            <td>{{ $dr->frequency ?: '—' }}</td>
                            <td>{{ $dr->duration ? $dr->duration . ' ' . $dr->duration_unit : '—' }}</td>
                            <td class="small text-muted">{{ $dr->notes ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        {{-- Ophthalmology --}}
        @if(app(App\Settings\SystemSettings::class)->show_ophthalmology)
        <div class="tab-pane fade" id="vc-ophthalmology">
            @if(!$ophthalmology)
                <p class="text-muted text-center py-4"><i class="ti tabler-eye me-1"></i> No ophthalmology examination recorded for this visit.</p>
            @else
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="text-muted small mb-0">
                        Recorded {{ $ophthalmology->created_at->format('d M Y H:i') }}
                        @if($ophthalmology->user) by {{ $ophthalmology->user->name }} @endif
                    </p>
                    <a href="{{ route('app.ophthalmology.show', $ophthalmology->id) }}" class="btn btn-sm btn-label-primary">
                        <i class="ti tabler-external-link me-1"></i> Full Record
                    </a>
                </div>

                <h6 class="fw-bold mb-2">Visual Acuity</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr><th></th><th>DISTANCE</th><th>PH</th><th>NEAR</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">RIGHT (OD)</td>
                                <td>{{ $ophthalmology->va_od ?: '—' }}</td>
                                <td>{{ $ophthalmology->va_pinhole_od ?: '—' }}</td>
                                <td>{{ data_get($ophthalmology->refraction_data, 'va_test.near.od') ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">LEFT (OS)</td>
                                <td>{{ $ophthalmology->va_os ?: '—' }}</td>
                                <td>{{ $ophthalmology->va_pinhole_os ?: '—' }}</td>
                                <td>{{ data_get($ophthalmology->refraction_data, 'va_test.near.os') ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">BOTH (OU)</td>
                                <td colspan="3">{{ $ophthalmology->va_ou ?: '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @if($ophthalmology->va_glasses_od || $ophthalmology->va_glasses_os || $ophthalmology->va_disabilities || $ophthalmology->va_comment)
                <p class="small text-muted">
                    With glasses: {{ $ophthalmology->va_glasses_od ?: '—' }} / {{ $ophthalmology->va_glasses_os ?: '—' }}
                    @if($ophthalmology->va_disabilities) · Disabilities: {{ $ophthalmology->va_disabilities }} @endif
                    @if($ophthalmology->va_comment) · {{ $ophthalmology->va_comment }} @endif
                </p>
                @endif

                <h6 class="fw-bold mb-2">Intraocular Pressure</h6>
                <p class="mb-3">OD: <strong>{{ $ophthalmology->iop_od ?? '—' }}</strong> mmHg &nbsp;·&nbsp; OS: <strong>{{ $ophthalmology->iop_os ?? '—' }}</strong> mmHg</p>

                <h6 class="fw-bold mb-2">Refraction</h6>
                @include('ophthalmology._refraction-display')

                @if($ophthalmology->chief_complaint)
                <h6 class="fw-bold mb-2 mt-3">Chief Complaint</h6>
                <div class="border rounded p-3 bg-light">{{ $ophthalmology->chief_complaint }}</div>
                @endif
            @endif
        </div>
        @endif

    </div>
</div>
</div>
