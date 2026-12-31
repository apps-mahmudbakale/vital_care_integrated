@extends('layouts.app')

@section('title', 'Dental Record')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> Dental Record</h4>
            <div class="d-flex gap-2">
                <a href="{{ route('app.dental.edit', $record->id) }}" class="btn btn-primary">
                    <i class="ti tabler-edit me-2"></i>Edit
                </a>
                <a href="{{ route('app.dental.index') }}" class="btn btn-secondary">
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
                                    <a href="{{ route('app.patients.show', $record->patient_id) }}" class="text-primary">
                                        {{ $record->patient->user?->firstname }} {{ $record->patient->user?->lastname }}
                                    </a>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Visit Date</p>
                                <p class="fw-semibold">{{ $record->visit_date->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Provider</p>
                                <p class="fw-semibold">{{ $record->user->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Record Created</p>
                                <p class="fw-semibold">{{ $record->created_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chief Complaint -->
                @if ($record->chief_complaint)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Chief Complaint</h5>
                        </div>
                        <div class="card-body">
                            <p>{{ $record->chief_complaint }}</p>
                        </div>
                    </div>
                @endif

                <!-- Examination -->
                @if ($record->extraoral_examination || $record->intraoral_examination)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Clinical Examination</h5>
                        </div>
                        <div class="card-body">
                            @if ($record->extraoral_examination)
                                <div class="mb-3">
                                    <p class="text-muted mb-1">Extraoral Examination</p>
                                    <p>{{ $record->extraoral_examination }}</p>
                                </div>
                            @endif
                            @if ($record->intraoral_examination)
                                <div>
                                    <p class="text-muted mb-1">Intraoral Examination</p>
                                    <p>{{ $record->intraoral_examination }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Periodontal & Occlusion -->
                @if ($record->periodontal_status || $record->occlusion)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Periodontal & Occlusion</h5>
                        </div>
                        <div class="card-body">
                            @if ($record->periodontal_status)
                                <div class="mb-3">
                                    <p class="text-muted mb-1">Periodontal Status</p>
                                    <p>{{ $record->periodontal_status }}</p>
                                </div>
                            @endif
                            @if ($record->occlusion)
                                <div>
                                    <p class="text-muted mb-1">Occlusion</p>
                                    <p>{{ $record->occlusion }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Tooth Chart -->
                @if (!empty($record->tooth_findings))
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Tooth Chart</h5>
                        </div>
                        <div class="card-body">
                            @include('dental.partials.tooth-chart', ['findings' => $record->tooth_findings, 'editable' => false])
                        </div>
                    </div>
                @endif

                <!-- Radiographs -->
                @if ($record->radiographs)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Radiographs</h5>
                        </div>
                        <div class="card-body">
                            <p>{{ $record->radiographs }}</p>
                        </div>
                    </div>
                @endif

                <!-- Diagnosis & Treatment -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Diagnosis & Treatment</h5>
                    </div>
                    <div class="card-body">
                        @if ($record->diagnosis)
                            <div class="mb-3">
                                <p class="text-muted mb-1">Diagnosis</p>
                                <p>{{ $record->diagnosis }}</p>
                            </div>
                        @endif
                        @if ($record->treatment_plan)
                            <div class="mb-3">
                                <p class="text-muted mb-1">Treatment Plan</p>
                                <p>{{ $record->treatment_plan }}</p>
                            </div>
                        @endif
                        @if ($record->medications)
                            <div>
                                <p class="text-muted mb-1">Medications</p>
                                <p>{{ $record->medications }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Procedures Performed -->
                @if ($record->proceduresPerformed->count() > 0)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Procedures Performed</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                @foreach ($record->proceduresPerformed as $procedure)
                                    <li class="mb-2">
                                        <i class="ti tabler-check text-success me-2"></i>
                                        {{ $procedure->procedure->name ?? 'N/A' }}
                                        @if ($procedure->tooth_number)
                                            <span class="badge bg-label-secondary ms-1">Tooth {{ $procedure->tooth_number }}</span>
                                        @endif
                                        @if ($procedure->status)
                                            <span class="badge bg-label-info ms-1">{{ ucfirst(str_replace('_', ' ', $procedure->status)) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <!-- Follow-up -->
                @if ($record->follow_up_date || $record->follow_up_notes)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Follow-up</h5>
                        </div>
                        <div class="card-body">
                            @if ($record->follow_up_date)
                                <div class="mb-3">
                                    <p class="text-muted mb-1">Follow-up Date</p>
                                    <p class="fw-semibold">{{ $record->follow_up_date->format('M d, Y') }}</p>
                                </div>
                            @endif
                            @if ($record->follow_up_notes)
                                <div>
                                    <p class="text-muted mb-1">Follow-up Notes</p>
                                    <p>{{ $record->follow_up_notes }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('app.dental.edit', $record->id) }}" class="btn btn-primary w-100 mb-2">
                            <i class="ti tabler-edit me-2"></i>Edit Record
                        </a>
                        <form action="{{ route('app.dental.destroy', $record->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Are you sure? This action cannot be undone.')">
                                <i class="ti tabler-trash me-2"></i>Delete Record
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Clinical Notes</h5>
                    </div>
                    <div class="card-body">
                        <livewire:clinical-notes :noteable="$record" :key="'notes-'.$record->id" />
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Documents</h5>
                    </div>
                    <div class="card-body">
                        <livewire:record-documents :attachable="$record" :key="'docs-'.$record->id" />
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
