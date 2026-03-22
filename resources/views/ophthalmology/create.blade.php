@extends('layouts.app')

@section('title', 'Create Ophthalmology Record')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> New Ophthalmology Record</h4>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">New Ophthalmology Record</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('app.ophthalmology.store') }}" method="POST">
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
                                <textarea class="form-control @error('chief_complaint') is-invalid @enderror" 
                                    id="chief_complaint" name="chief_complaint" rows="2">{{ old('chief_complaint') }}</textarea>
                                @error('chief_complaint')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Visual Acuity -->
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="va_od" class="form-label">VA OD (Right)</label>
                                    <input type="text" class="form-control @error('va_od') is-invalid @enderror" 
                                        id="va_od" name="va_od" placeholder="e.g., 20/20" value="{{ old('va_od') }}">
                                    @error('va_od')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="va_os" class="form-label">VA OS (Left)</label>
                                    <input type="text" class="form-control @error('va_os') is-invalid @enderror" 
                                        id="va_os" name="va_os" placeholder="e.g., 20/20" value="{{ old('va_os') }}">
                                    @error('va_os')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="va_ou" class="form-label">VA OU (Both)</label>
                                    <input type="text" class="form-control @error('va_ou') is-invalid @enderror" 
                                        id="va_ou" name="va_ou" placeholder="e.g., 20/20" value="{{ old('va_ou') }}">
                                    @error('va_ou')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Refraction -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="refraction_od" class="form-label">Refraction OD</label>
                                    <input type="text" class="form-control @error('refraction_od') is-invalid @enderror" 
                                        id="refraction_od" name="refraction_od" placeholder="e.g., -1.00 -0.50 x 180" value="{{ old('refraction_od') }}">
                                    @error('refraction_od')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="refraction_os" class="form-label">Refraction OS</label>
                                    <input type="text" class="form-control @error('refraction_os') is-invalid @enderror" 
                                        id="refraction_os" name="refraction_os" placeholder="e.g., -1.00 -0.50 x 180" value="{{ old('refraction_os') }}">
                                    @error('refraction_os')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Intraocular Pressure -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="iop_od" class="form-label">IOP OD (mmHg)</label>
                                    <input type="number" step="0.1" class="form-control @error('iop_od') is-invalid @enderror" 
                                        id="iop_od" name="iop_od" placeholder="e.g., 15.5" value="{{ old('iop_od') }}">
                                    @error('iop_od')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="iop_os" class="form-label">IOP OS (mmHg)</label>
                                    <input type="number" step="0.1" class="form-control @error('iop_os') is-invalid @enderror" 
                                        id="iop_os" name="iop_os" placeholder="e.g., 15.5" value="{{ old('iop_os') }}">
                                    @error('iop_os')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Clinical Findings -->
                            <div class="mb-3">
                                <label for="slit_lamp_findings" class="form-label">Slit Lamp Findings</label>
                                <textarea class="form-control @error('slit_lamp_findings') is-invalid @enderror" 
                                    id="slit_lamp_findings" name="slit_lamp_findings" rows="3">{{ old('slit_lamp_findings') }}</textarea>
                                @error('slit_lamp_findings')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="fundus_examination" class="form-label">Fundus Examination</label>
                                <textarea class="form-control @error('fundus_examination') is-invalid @enderror" 
                                    id="fundus_examination" name="fundus_examination" rows="3">{{ old('fundus_examination') }}</textarea>
                                @error('fundus_examination')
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
                                <textarea class="form-control @error('treatment_plan') is-invalid @enderror" 
                                    id="treatment_plan" name="treatment_plan" rows="2">{{ old('treatment_plan') }}</textarea>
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
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" name="procedures[]" 
                                                    value="{{ $procedure->id }}" id="procedure_{{ $procedure->id }}">
                                                <label class="form-check-label" for="procedure_{{ $procedure->id }}">
                                                    {{ $procedure->name }}
                                                </label>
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
                                <a href="{{ route('app.ophthalmology.index') }}" class="btn btn-secondary">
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
