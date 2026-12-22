@extends('layouts.app')

@section('title', 'Ophthalmology Record')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> Ophthalmology Record</h4>
            <div class="d-flex gap-2">
                <a href="{{ route('app.ophthalmology.edit', $ophthalmology->id) }}" class="btn btn-primary">
                    <i class="ti tabler-edit me-2"></i>Edit
                </a>
                <a href="{{ route('app.ophthalmology.index') }}" class="btn btn-secondary">
                    <i class="ti tabler-arrow-left me-2"></i>Back
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <!-- Patient Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Patient Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Patient Name</p>
                                <p class="fw-semibold">
                                    <a href="{{ route('app.patients.show', $ophthalmology->patient_id) }}" class="text-primary">
                                        {{ $ophthalmology->patient->user?->firstname }} {{ $ophthalmology->patient->user?->lastname }}
                                    </a>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Visit Date</p>
                                <p class="fw-semibold">{{ $ophthalmology->visit_date->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Provider</p>
                                <p class="fw-semibold">{{ $ophthalmology->user->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Record Created</p>
                                <p class="fw-semibold">{{ $ophthalmology->created_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chief Complaint -->
                @if ($ophthalmology->chief_complaint)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Chief Complaint</h5>
                        </div>
                        <div class="card-body">
                            <p>{{ $ophthalmology->chief_complaint }}</p>
                        </div>
                    </div>
                @endif

                <!-- Visual Acuity -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Visual Acuity</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <p class="text-muted mb-1">VA OD (Distance)</p>
                                <p class="fw-semibold">{{ $ophthalmology->va_od ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-4">
                                <p class="text-muted mb-1">VA OS (Distance)</p>
                                <p class="fw-semibold">{{ $ophthalmology->va_os ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-4">
                                <p class="text-muted mb-1">VA OU (Both)</p>
                                <p class="fw-semibold">{{ $ophthalmology->va_ou ?? 'N/A' }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <p class="text-muted mb-1">Pinhole OD / OS</p>
                                <p class="fw-semibold">{{ $ophthalmology->va_pinhole_od ?? '—' }} / {{ $ophthalmology->va_pinhole_os ?? '—' }}</p>
                            </div>
                            <div class="col-md-4">
                                <p class="text-muted mb-1">With Glasses OD / OS</p>
                                <p class="fw-semibold">{{ $ophthalmology->va_glasses_od ?? '—' }} / {{ $ophthalmology->va_glasses_os ?? '—' }}</p>
                            </div>
                            <div class="col-md-4">
                                <p class="text-muted mb-1">Disabilities</p>
                                <p class="fw-semibold">{{ $ophthalmology->va_disabilities ?? '—' }}</p>
                            </div>
                        </div>
                        @if ($ophthalmology->va_comment)
                            <p class="text-muted mb-1 mt-2">Comment</p>
                            <p>{{ $ophthalmology->va_comment }}</p>
                        @endif
                    </div>
                </div>

                <!-- Refraction -->
                @if ($ophthalmology->refraction_od || $ophthalmology->refraction_os)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Refraction</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="text-muted mb-1">Refraction OD</p>
                                    <p class="fw-semibold">{{ $ophthalmology->refraction_od ?? 'N/A' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p class="text-muted mb-1">Refraction OS</p>
                                    <p class="fw-semibold">{{ $ophthalmology->refraction_os ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($ophthalmology->refraction_data)
                @php $rd = $ophthalmology->refraction_data; @endphp
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Refraction Sheet</h5>
                    </div>
                    <div class="card-body">
                        @php
                            $rdSections = [
                                'va_test' => ['Visual Acuity Test', ['distance' => 'DISTANCE', 'ph' => 'PH', 'near' => 'NEAR']],
                                'glasses' => ['Present Glasses', ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'prism' => 'PRISM', 'base' => 'BASE', 'va' => 'VA', 'add' => 'ADD', 'va2' => 'VA']],
                                'auto' => ['Auto Refraction', ['refraction' => 'AUTO', 'va' => 'VA']],
                                'retinoscopy' => ['Retinoscopy', ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'va' => 'VA']],
                                'subjective' => ['Subjective Refraction', ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'prism' => 'PRISM', 'base' => 'BASE', 'va' => 'VA', 'add' => 'ADD', 'va2' => 'VA']],
                            ];
                        @endphp
                        @foreach($rdSections as $section => [$title, $cols])
                            @php $hasData = collect($cols)->contains(fn($l, $c) => data_get($rd, "$section.$c.od") || data_get($rd, "$section.$c.os")); @endphp
                            @if($hasData)
                                <h6 class="fw-semibold mt-3 mb-1">{{ $title }}</h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm">
                                        <thead class="table-light">
                                            <tr><th style="width:15%"></th>@foreach($cols as $label)<th>{{ $label }}</th>@endforeach</tr>
                                        </thead>
                                        <tbody>
                                            @foreach(['od' => 'RIGHT', 'os' => 'LEFT'] as $eye => $eyeLabel)
                                            <tr>
                                                <td class="fw-semibold">{{ $eyeLabel }}</td>
                                                @foreach(array_keys($cols) as $col)
                                                <td>{{ data_get($rd, "$section.$col.$eye") ?: '—' }}</td>
                                                @endforeach
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @endforeach
                        @if(data_get($rd, 'diagnosis') || data_get($rd, 'additional_info'))
                            <div class="row mt-3">
                                @if(data_get($rd, 'diagnosis'))
                                <div class="col-md-6"><p class="text-muted mb-1">Refraction Diagnosis</p><p>{{ data_get($rd, 'diagnosis') }}</p></div>
                                @endif
                                @if(data_get($rd, 'additional_info'))
                                <div class="col-md-6"><p class="text-muted mb-1">Additional Information</p><p>{{ data_get($rd, 'additional_info') }}</p></div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Intraocular Pressure -->
                @if ($ophthalmology->iop_od || $ophthalmology->iop_os)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Intraocular Pressure (IOP)</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="text-muted mb-1">IOP OD (mmHg)</p>
                                    <p class="fw-semibold">{{ $ophthalmology->iop_od ?? 'N/A' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p class="text-muted mb-1">IOP OS (mmHg)</p>
                                    <p class="fw-semibold">{{ $ophthalmology->iop_os ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Clinical Findings -->
                @if ($ophthalmology->slit_lamp_findings || $ophthalmology->fundus_examination)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Clinical Findings</h5>
                        </div>
                        <div class="card-body">
                            @if ($ophthalmology->slit_lamp_findings)
                                <div class="mb-3">
                                    <p class="text-muted mb-1">Slit Lamp Findings</p>
                                    <p>{{ $ophthalmology->slit_lamp_findings }}</p>
                                </div>
                            @endif
                            @if ($ophthalmology->fundus_examination)
                                <div>
                                    <p class="text-muted mb-1">Fundus Examination</p>
                                    <p>{{ $ophthalmology->fundus_examination }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Diagnosis & Treatment -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Diagnosis & Treatment</h5>
                    </div>
                    <div class="card-body">
                        @if ($ophthalmology->diagnosis)
                            <div class="mb-3">
                                <p class="text-muted mb-1">Diagnosis</p>
                                <p>{{ $ophthalmology->diagnosis }}</p>
                            </div>
                        @endif
                        @if ($ophthalmology->treatment_plan)
                            <div class="mb-3">
                                <p class="text-muted mb-1">Treatment Plan</p>
                                <p>{{ $ophthalmology->treatment_plan }}</p>
                            </div>
                        @endif
                        @if ($ophthalmology->medications)
                            <div>
                                <p class="text-muted mb-1">Medications</p>
                                <p>{{ $ophthalmology->medications }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Procedures Performed -->
                @if ($ophthalmology->proceduresPerformed->count() > 0)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Procedures Performed</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                @foreach ($ophthalmology->proceduresPerformed as $procedure)
                                    <li class="mb-2">
                                        <i class="ti tabler-check text-success me-2"></i>
                                        {{ $procedure->procedure->name ?? 'N/A' }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <!-- Follow-up -->
                @if ($ophthalmology->follow_up_date || $ophthalmology->follow_up_notes)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Follow-up</h5>
                        </div>
                        <div class="card-body">
                            @if ($ophthalmology->follow_up_date)
                                <div class="mb-3">
                                    <p class="text-muted mb-1">Follow-up Date</p>
                                    <p class="fw-semibold">{{ $ophthalmology->follow_up_date->format('M d, Y') }}</p>
                                </div>
                            @endif
                            @if ($ophthalmology->follow_up_notes)
                                <div>
                                    <p class="text-muted mb-1">Follow-up Notes</p>
                                    <p>{{ $ophthalmology->follow_up_notes }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('app.ophthalmology.edit', $ophthalmology->id) }}" class="btn btn-primary w-100 mb-2">
                            <i class="ti tabler-edit me-2"></i>Edit Record
                        </a>
                        <form action="{{ route('app.ophthalmology.destroy', $ophthalmology->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Are you sure? This action cannot be undone.')">
                                <i class="ti tabler-trash me-2"></i>Delete Record
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
