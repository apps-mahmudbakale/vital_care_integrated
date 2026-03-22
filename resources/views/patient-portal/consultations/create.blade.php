@extends('layouts.patient')
@section('title', 'Request Online Consultation')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Request an Online Consultation</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('patient.consultations.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Select Doctor <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select @error('doctor_id') is-invalid @enderror" required>
                            <option value="">— Choose a Doctor —</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>
                                    {{ $doc->firstname }} {{ $doc->lastname }}
                                </option>
                            @endforeach
                        </select>
                        @error('doctor_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
                                       onchange="toggleScheduled(this.value)">
                                <label class="form-check-label" for="type_instant">
                                    <i class="ti tabler-bolt me-1 text-warning"></i> Instant (ASAP)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="consultation_type"
                                       id="type_scheduled" value="scheduled"
                                       {{ old('consultation_type') === 'scheduled' ? 'checked' : '' }}
                                       onchange="toggleScheduled(this.value)">
                                <label class="form-check-label" for="type_scheduled">
                                    <i class="ti tabler-calendar me-1 text-primary"></i> Scheduled
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3" id="scheduled_at_field" style="{{ old('consultation_type') === 'scheduled' ? '' : 'display:none' }}">
                        <label class="form-label">Preferred Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="scheduled_at"
                               class="form-control @error('scheduled_at') is-invalid @enderror"
                               value="{{ old('scheduled_at') }}"
                               min="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}">
                        @error('scheduled_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror"
                               value="{{ old('subject') }}" placeholder="Brief reason for consultation" required>
                        @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" rows="4"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Describe your symptoms or concerns..." required>{{ old('description') }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti tabler-send me-1"></i> Submit Request
                        </button>
                        <a href="{{ route('patient.consultations') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleScheduled(val) {
    document.getElementById('scheduled_at_field').style.display = val === 'scheduled' ? '' : 'none';
    document.querySelector('[name="scheduled_at"]').required = val === 'scheduled';
}
</script>
@endpush
