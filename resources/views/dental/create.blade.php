@extends('layouts.app')

@section('title', 'Create Dental Record')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> New Dental Record</h4>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">New Dental Record</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('app.dental.store') }}" method="POST">
                            @csrf

                            <!-- Patient Selection -->
                            <div class="mb-3">
                                <label for="patient_id" class="form-label">Patient <span class="text-danger">*</span></label>
                                <select class="form-select @error('patient_id') is-invalid @enderror" 
                                    id="patient_id" name="patient_id" required>
                                    <option value="">Select a patient...</option>
                                    @foreach (\App\Models\Patient::with('user')->orderBy('id')->get() as $patient)
                                        <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                            {{ $patient->user?->firstname }} {{ $patient->user?->lastname }} ({{ $patient->hospital_no }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('patient_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Visit Information -->
                            <div class="mb-3">
                                <label for="visit_date" class="form-label">Visit Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('visit_date') is-invalid @enderror" 
                                    id="visit_date" name="visit_date" value="{{ old('visit_date', now()->format('Y-m-d')) }}" required>
                                @error('visit_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="chief_complaint" class="form-label">Chief Complaint</label>
                                <x-summernote-input id="chief_complaint" name="chief_complaint" value="{{ old('chief_complaint') }}" height="150" placeholder="Chief complaint..." />
                                @error('chief_complaint')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Examination -->
                            <div class="mb-3">
                                <label for="extraoral_examination" class="form-label">Extraoral Examination</label>
                                <x-summernote-input id="extraoral_examination" name="extraoral_examination" value="{{ old('extraoral_examination') }}" height="150" placeholder="Extraoral examination findings..." />
                                @error('extraoral_examination')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="intraoral_examination" class="form-label">Intraoral Examination</label>
                                <x-summernote-input id="intraoral_examination" name="intraoral_examination" value="{{ old('intraoral_examination') }}" height="200" placeholder="Intraoral examination findings..." />
                                @error('intraoral_examination')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Periodontal & Occlusion -->
                            <div class="mb-3">
                                <label for="periodontal_status" class="form-label">Periodontal Status</label>
                                <x-summernote-input id="periodontal_status" name="periodontal_status" value="{{ old('periodontal_status') }}" height="150" placeholder="Periodontal status findings..." />
                                @error('periodontal_status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="occlusion" class="form-label">Occlusion</label>
                                <x-summernote-input id="occlusion" name="occlusion" value="{{ old('occlusion') }}" height="150" placeholder="Occlusion notes..." />
                                @error('occlusion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Tooth Chart -->
                            <div class="mb-3">
                                <label class="form-label">Tooth Chart</label>
                                <div class="border rounded p-3">
                                    @include('dental.partials.tooth-chart', ['findings' => old('tooth_findings') ? json_decode(old('tooth_findings'), true) : [], 'editable' => true])
                                </div>
                            </div>

                            <!-- Radiographs -->
                            <div class="mb-3">
                                <label for="radiographs" class="form-label">Radiographs</label>
                                <textarea class="form-control @error('radiographs') is-invalid @enderror" 
                                    id="radiographs" name="radiographs" rows="2">{{ old('radiographs') }}</textarea>
                                @error('radiographs')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Diagnosis & Treatment -->
                            <div class="mb-3">
                                <label for="diagnosis" class="form-label">Diagnosis</label>
                                <textarea class="form-control @error('diagnosis') is-invalid @enderror" 
                                    id="diagnosis" name="diagnosis" rows="2">{{ old('diagnosis') }}</textarea>
                                @error('diagnosis')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="treatment_plan" class="form-label">Treatment Plan</label>
                                <x-summernote-input id="treatment_plan" name="treatment_plan" value="{{ old('treatment_plan') }}" height="150" placeholder="Treatment plan details..." />
                                @error('treatment_plan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="medications" class="form-label">Medications</label>
                                <textarea class="form-control @error('medications') is-invalid @enderror" 
                                    id="medications" name="medications" rows="2">{{ old('medications') }}</textarea>
                                @error('medications')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Procedures -->
                            @if ($procedures->count() > 0)
                                <div class="mb-3">
                                    <label class="form-label">Procedures Performed</label>
                                    <div class="border rounded p-3">
                                        @foreach ($procedures as $procedure)
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="procedures[]"
                                                        value="{{ $procedure->id }}" id="procedure_{{ $procedure->id }}">
                                                    <label class="form-check-label" for="procedure_{{ $procedure->id }}">
                                                        {{ $procedure->name }}
                                                        @if ($procedure->price)
                                                            <span class="text-muted small">({{ number_format($procedure->price, 2) }})</span>
                                                        @endif
                                                    </label>
                                                </div>
                                                <input type="number" name="procedure_teeth[{{ $procedure->id }}]"
                                                    class="form-control form-control-sm" style="width: 90px;"
                                                    min="11" max="48" placeholder="Tooth #"
                                                    title="Tooth number (FDI)">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Follow-up -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="follow_up_date" class="form-label">Follow-up Date</label>
                                    <input type="date" class="form-control @error('follow_up_date') is-invalid @enderror" 
                                        id="follow_up_date" name="follow_up_date" value="{{ old('follow_up_date') }}">
                                    @error('follow_up_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="follow_up_notes" class="form-label">Follow-up Notes</label>
                                    <textarea class="form-control @error('follow_up_notes') is-invalid @enderror" 
                                        id="follow_up_notes" name="follow_up_notes" rows="1">{{ old('follow_up_notes') }}</textarea>
                                    @error('follow_up_notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti tabler-check me-2"></i>Save Record
                                </button>
                                <a href="{{ route('app.dental.index') }}" class="btn btn-secondary">
                                    <i class="ti tabler-x me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
