@extends('layouts.app')
@section('title', 'New Consultation Request')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> New Consultation Request</h4>
        <a href="{{ route('app.online-consultations.index') }}" class="btn btn-secondary">
            <i class="ti tabler-arrow-left me-2"></i>Back
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Request a Video Consultation</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.online-consultations.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Patient <span class="text-danger">*</span></label>
                            <select name="patient_id" class="form-select @error('patient_id') is-invalid @enderror" required>
                                <option value="">— Select Patient —</option>
                                @foreach($patients as $patient)
                                    <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                        {{ $patient->user?->firstname }} {{ $patient->user?->lastname }} ({{ $patient->hospital_no }})
                                    </option>
                                @endforeach
                            </select>
                            @error('patient_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Doctor</label>
                            <select name="doctor_id" class="form-select @error('doctor_id') is-invalid @enderror">
                                <option value="">— Any Available Doctor —</option>
                                @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->firstname }} {{ $doc->lastname }}
                                    </option>
                                @endforeach
                            </select>
                            @error('doctor_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Leave empty to let any doctor pick it up.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Specialty (optional)</label>
                            <select name="specialty_id" class="form-select">
                                <option value="">— Any Specialty —</option>
                                @foreach($specialties as $s)
                                    <option value="{{ $s->id }}" {{ old('specialty_id') == $s->id ? 'selected' : '' }}>
                                        {{ $s->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Consultation Type <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="consultation_type"
                                           id="type_instant" value="instant"
                                           {{ old('consultation_type', 'instant') === 'instant' ? 'checked' : '' }}
                                           onchange="document.getElementById('scheduled_at_wrap').style.display = this.value === 'scheduled' ? 'block' : 'none'">
                                    <label class="form-check-label" for="type_instant">
                                        <i class="ti tabler-bolt me-1 text-warning"></i> Instant (ASAP)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="consultation_type"
                                           id="type_scheduled" value="scheduled"
                                           {{ old('consultation_type') === 'scheduled' ? 'checked' : '' }}
                                           onchange="document.getElementById('scheduled_at_wrap').style.display = this.value === 'scheduled' ? 'block' : 'none'">
                                    <label class="form-check-label" for="type_scheduled">
                                        <i class="ti tabler-calendar me-1 text-primary"></i> Scheduled
                                    </label>
                                </div>
                            </div>
                            @error('consultation_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3" id="scheduled_at_wrap" style="display: {{ old('consultation_type') === 'scheduled' ? 'block' : 'none' }};">
                            <label class="form-label">Scheduled Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="scheduled_at"
                                   class="form-control @error('scheduled_at') is-invalid @enderror"
                                   value="{{ old('scheduled_at') }}">
                            @error('scheduled_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror"
                                   value="{{ old('subject') }}" placeholder="e.g. Follow-up on blood pressure" required>
                            @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control @error('description') is-invalid @enderror"
                                      rows="4" placeholder="Reason for consultation, relevant history..." required>{{ old('description') }}</textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti tabler-send me-2"></i>Submit Request
                            </button>
                            <a href="{{ route('app.online-consultations.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
