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

    {{-- ══ VISUAL ACUITY ══ --}}
    <h6 class="text-primary mt-4 mb-2"><i class="ti tabler-eye me-1"></i> Visual Acuity Test</h6>
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr>
                    <th style="width:30%"></th>
                    <th>DISTANCE</th>
                    <th>PH</th>
                    <th>NEAR</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">RIGHT (OD)</td>
                    <td><input type="text" name="va_od" class="form-control form-control-sm" placeholder="e.g. 20/20" value="{{ $val('va_od') }}"></td>
                    <td><input type="text" name="va_pinhole_od" class="form-control form-control-sm" placeholder="Pinhole" value="{{ $val('va_pinhole_od') }}"></td>
                    <td><input type="text" name="refraction[va_test][near][od]" class="form-control form-control-sm" value="{{ $rdGet(['va_test','near','od']) }}"></td>
                </tr>
                <tr>
                    <td class="fw-semibold">LEFT (OS)</td>
                    <td><input type="text" name="va_os" class="form-control form-control-sm" placeholder="e.g. 20/20" value="{{ $val('va_os') }}"></td>
                    <td><input type="text" name="va_pinhole_os" class="form-control form-control-sm" placeholder="Pinhole" value="{{ $val('va_pinhole_os') }}"></td>
                    <td><input type="text" name="refraction[va_test][near][os]" class="form-control form-control-sm" value="{{ $rdGet(['va_test','near','os']) }}"></td>
                </tr>
                <tr>
                    <td class="fw-semibold">BOTH (OU)</td>
                    <td colspan="3"><input type="text" name="va_ou" class="form-control form-control-sm" placeholder="e.g. 20/20" value="{{ $val('va_ou') }}"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label small fw-semibold">With Present Glasses (VA)</label>
            <div class="input-group input-group-sm mb-1">
                <span class="input-group-text" style="width:70px">OD</span>
                <input type="text" name="va_glasses_od" class="form-control" value="{{ $val('va_glasses_od') }}">
            </div>
            <div class="input-group input-group-sm">
                <span class="input-group-text" style="width:70px">OS</span>
                <input type="text" name="va_glasses_os" class="form-control" value="{{ $val('va_glasses_os') }}">
            </div>
        </div>
        <div class="col-md-6">
            <label for="va_disabilities" class="form-label small fw-semibold">Visual Disabilities / Notes</label>
            <input type="text" id="va_disabilities" name="va_disabilities" class="form-control form-control-sm mb-1" placeholder="e.g. NPL, CF, HM" value="{{ $val('va_disabilities') }}">
            <input type="text" name="va_comment" class="form-control form-control-sm" placeholder="Comment..." value="{{ $val('va_comment') }}">
        </div>
    </div>

    {{-- ══ IOP ══ --}}
    <h6 class="text-primary mt-4 mb-2"><i class="ti tabler-droplet me-1"></i> Intraocular Pressure (IOP)</h6>
    <div class="row mb-3">
        <div class="col-md-6">
            <label for="iop_od" class="form-label">IOP OD (mmHg)</label>
            <input type="number" step="0.1" class="form-control" id="iop_od" name="iop_od" placeholder="e.g. 15.5" value="{{ $val('iop_od') }}">
        </div>
        <div class="col-md-6">
            <label for="iop_os" class="form-label">IOP OS (mmHg)</label>
            <input type="number" step="0.1" class="form-control" id="iop_os" name="iop_os" placeholder="e.g. 15.5" value="{{ $val('iop_os') }}">
        </div>
    </div>

    {{-- ══ REFRACTION ══ --}}
    <h6 class="text-primary mt-4 mb-2"><i class="ti tabler-search me-1"></i> Refraction</h6>

    {{-- VA Test detail --}}
    <p class="fw-semibold small mb-1">Visual Acuity Test (Distance / PH)</p>
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr><th style="width:30%"></th><th>DISTANCE</th><th>PH</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">RIGHT (OD)</td>
                    <td><input type="text" name="refraction[va_test][distance][od]" class="form-control form-control-sm" value="{{ $rdGet(['va_test','distance','od']) }}"></td>
                    <td><input type="text" name="refraction[va_test][ph][od]" class="form-control form-control-sm" value="{{ $rdGet(['va_test','ph','od']) }}"></td>
                </tr>
                <tr>
                    <td class="fw-semibold">LEFT (OS)</td>
                    <td><input type="text" name="refraction[va_test][distance][os]" class="form-control form-control-sm" value="{{ $rdGet(['va_test','distance','os']) }}"></td>
                    <td><input type="text" name="refraction[va_test][ph][os]" class="form-control form-control-sm" value="{{ $rdGet(['va_test','ph','os']) }}"></td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Present Glasses --}}
    <p class="fw-semibold small mb-1">Present Glasses</p>
    @php
        $glassCols = ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'prism' => 'PRISM', 'base' => 'BASE', 'va' => 'VA', 'add' => 'ADD', 'va2' => 'VA'];
    @endphp
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr><th style="width:15%"></th>@foreach($glassCols as $label)<th>{{ $label }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @foreach(['od' => 'RIGHT', 'os' => 'LEFT'] as $eye => $eyeLabel)
                <tr>
                    <td class="fw-semibold">{{ $eyeLabel }}</td>
                    @foreach(array_keys($glassCols) as $col)
                    <td><input type="text" name="refraction[glasses][{{ $col }}][{{ $eye }}]" class="form-control form-control-sm" value="{{ $rdGet(['glasses',$col,$eye]) }}"></td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Auto Refraction --}}
    <p class="fw-semibold small mb-1">Auto Refraction</p>
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-sm">
            <thead class="table-light"><tr><th style="width:30%"></th><th>AUTO REFRACTION</th><th>VA</th></tr></thead>
            <tbody>
                @foreach(['od' => 'RIGHT', 'os' => 'LEFT'] as $eye => $eyeLabel)
                <tr>
                    <td class="fw-semibold">{{ $eyeLabel }}</td>
                    <td><input type="text" name="refraction[auto][refraction][{{ $eye }}]" class="form-control form-control-sm" value="{{ $rdGet(['auto','refraction',$eye]) }}"></td>
                    <td><input type="text" name="refraction[auto][va][{{ $eye }}]" class="form-control form-control-sm" value="{{ $rdGet(['auto','va',$eye]) }}"></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Retinoscopy --}}
    <p class="fw-semibold small mb-1">Retinoscopy Findings</p>
    @php $retinoCols = ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'va' => 'VA']; @endphp
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-sm">
            <thead class="table-light"><tr><th style="width:15%"></th>@foreach($retinoCols as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach(['od' => 'RIGHT', 'os' => 'LEFT'] as $eye => $eyeLabel)
                <tr>
                    <td class="fw-semibold">{{ $eyeLabel }}</td>
                    @foreach(array_keys($retinoCols) as $col)
                    <td><input type="text" name="refraction[retinoscopy][{{ $col }}][{{ $eye }}]" class="form-control form-control-sm" value="{{ $rdGet(['retinoscopy',$col,$eye]) }}"></td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Subjective Refraction --}}
    <p class="fw-semibold small mb-1">Subjective Refraction</p>
    <div class="table-responsive mb-3">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr><th style="width:15%"></th>@foreach($glassCols as $label)<th>{{ $label }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @foreach(['od' => 'RIGHT', 'os' => 'LEFT'] as $eye => $eyeLabel)
                <tr>
                    <td class="fw-semibold">{{ $eyeLabel }}</td>
                    @foreach(array_keys($glassCols) as $col)
                    <td><input type="text" name="refraction[subjective][{{ $col }}][{{ $eye }}]" class="form-control form-control-sm" value="{{ $rdGet(['subjective',$col,$eye]) }}"></td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label">Refraction Diagnosis</label>
            <textarea name="refraction[diagnosis]" class="form-control" rows="2">{{ $rdGet(['diagnosis']) }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Additional Information</label>
            <textarea name="refraction[additional_info]" class="form-control" rows="2">{{ $rdGet(['additional_info']) }}</textarea>
        </div>
    </div>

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
