@php
    $isEdit = isset($ophthalmology) && $ophthalmology;
    $record = $isEdit ? $ophthalmology : null;
    $val = fn ($field, $default = '') => old($field, $record?->{$field} ?? $default);
    $rd = old('refraction', $record?->refraction_data ?? []);
    $rdGet = fn (array $path, $default = '') => data_get($rd, implode('.', $path), $default);
@endphp

<form action="{{ $isEdit ? route('app.ophthalmology.update', $record) : route('app.ophthalmology.store') }}" method="POST">
    @csrf
    @if($isEdit) @method('PUT') @endif
    @if(isset($optometryRequest) && $optometryRequest)
        <input type="hidden" name="optometry_request_id" value="{{ $optometryRequest->id }}">
    @endif

    {{-- Patient & Visit --}}
    <div class="row mb-3">
        @unless($isEdit)
        <div class="col-md-6">
            <label for="patient_id" class="form-label">Patient <span class="text-danger">*</span></label>
            <select class="form-select @error('patient_id') is-invalid @enderror" id="patient_id" name="patient_id" required>
                <option value="">Select a patient...</option>
                @foreach ($patients ?? [] as $p)
                    <option value="{{ $p->id }}" {{ old('patient_id', $patient?->id) == $p->id ? 'selected' : '' }}>
                        {{ $p->user?->firstname }} {{ $p->user?->lastname }} ({{ $p->hospital_no }})
                    </option>
                @endforeach
            </select>
            @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @endunless
        <div class="col-md-{{ $isEdit ? '12' : '6' }}">
            <label for="visit_date" class="form-label">Visit Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control @error('visit_date') is-invalid @enderror"
                id="visit_date" name="visit_date"
                value="{{ old('visit_date', $record?->visit_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
            @error('visit_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="chief_complaint" class="form-label">Chief Complaint</label>
        <x-summernote-input id="chief_complaint" name="chief_complaint" value="{{ $val('chief_complaint') }}" height="120" placeholder="Chief complaint..." />
    </div>

    @include('ophthalmology._vision-exam')

    {{-- ══ CLINICAL ══ --}}
    <h6 class="text-primary mt-4 mb-2"><i class="ti tabler-stethoscope me-1"></i> Clinical Findings</h6>
    <div class="mb-3">
        <label for="slit_lamp_findings" class="form-label">Slit Lamp Findings</label>
        <x-summernote-input id="slit_lamp_findings" name="slit_lamp_findings" value="{{ $val('slit_lamp_findings') }}" height="150" placeholder="Slit lamp findings..." />
    </div>
    <div class="mb-3">
        <label for="fundus_examination" class="form-label">Fundus Examination</label>
        <x-summernote-input id="fundus_examination" name="fundus_examination" value="{{ $val('fundus_examination') }}" height="150" placeholder="Fundus examination findings..." />
    </div>
    <div class="row mb-3">
        <div class="col-md-6">
            <label for="diagnosis" class="form-label">Diagnosis</label>
            <x-summernote-input id="diagnosis" name="diagnosis" value="{{ $val('diagnosis') }}" height="120" placeholder="Diagnosis..." />
        </div>
        <div class="col-md-6">
            <label for="treatment_plan" class="form-label">Treatment Plan</label>
            <x-summernote-input id="treatment_plan" name="treatment_plan" value="{{ $val('treatment_plan') }}" height="120" placeholder="Treatment plan..." />
        </div>
    </div>
    <div class="mb-3">
        <label for="medications" class="form-label">Medications</label>
        <textarea class="form-control" id="medications" name="medications" rows="2">{{ $val('medications') }}</textarea>
    </div>

    {{-- Procedures --}}
    @if (($procedures ?? collect())->count() > 0)
        <div class="mb-3">
            <label class="form-label">Procedures Performed</label>
            <div class="border rounded p-3">
                @foreach ($procedures as $procedure)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="procedures[]"
                            value="{{ $procedure->id }}" id="procedure_{{ $procedure->id }}"
                            {{ in_array($procedure->id, old('procedures', $record?->proceduresPerformed->pluck('procedure_id')->all() ?? [])) ? 'checked' : '' }}>
                        <label class="form-check-label" for="procedure_{{ $procedure->id }}">{{ $procedure->name }}</label>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Follow-up --}}
    <div class="row mb-3">
        <div class="col-md-6">
            <label for="follow_up_date" class="form-label">Follow-up Date</label>
            <input type="date" class="form-control" id="follow_up_date" name="follow_up_date"
                value="{{ old('follow_up_date', $record?->follow_up_date?->format('Y-m-d')) }}">
        </div>
        <div class="col-md-6">
            <label for="follow_up_notes" class="form-label">Follow-up Notes</label>
            <textarea class="form-control" id="follow_up_notes" name="follow_up_notes" rows="1">{{ $val('follow_up_notes') }}</textarea>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-check me-2"></i>{{ $isEdit ? 'Update Record' : 'Save Record' }}
        </button>
        <a href="{{ route('app.ophthalmology.index') }}" class="btn btn-secondary">
            <i class="ti tabler-x me-2"></i>Cancel
        </a>
    </div>
</form>
