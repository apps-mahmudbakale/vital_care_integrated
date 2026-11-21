@extends('layouts.app')

@section('title', 'Branch Settings - ' . $branch->name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 mb-4">
        <span class="text-muted fw-light">Settings / Branches /</span> {{ $branch->name }} Settings
    </h4>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Override Settings for {{ $branch->name }}</h5>
            <small class="text-muted">Leave toggles as-is to inherit from system defaults.</small>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('app.settings.branches.settings.update', $branch->id) }}">
                @csrf
                @method('PUT')

                <h6 class="text-uppercase text-muted mb-3">Feature Toggles</h6>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-primary mb-2">Clinical Services</label>
                        @foreach([
                            'show_laboratory' => 'Laboratory',
                            'show_pharmacy'   => 'Pharmacy',
                            'show_radiology'  => 'Radiology',
                            'show_ophthalmology' => 'Ophthalmology',
                            'show_dental'     => 'Dental',
                            'show_antenatal'  => 'Antenatal',
                            'show_dialysis'   => 'Dialysis',
                            'show_medical_reports' => 'Medical Reports',
                        ] as $field => $label)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}"
                                value="1" {{ $settings->$field ?? $system->$field ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $field }}">
                                {{ $label }}
                                @if(is_null($settings->$field))
                                    <small class="text-muted">(system default)</small>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-primary mb-2">Patient Management</label>
                        @foreach([
                            'show_admission'    => 'Admission',
                            'show_appointments' => 'Appointments',
                        ] as $field => $label)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}"
                                value="1" {{ $settings->$field ?? $system->$field ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $field }}">
                                {{ $label }}
                                @if(is_null($settings->$field))
                                    <small class="text-muted">(system default)</small>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-primary mb-2">Operations & Systems</label>
                        @foreach([
                            'show_billing'  => 'Billing',
                            'auto_checkin'  => 'Auto Check-in',
                            'ris_mode_enabled' => 'Standalone RIS Mode',
                        ] as $field => $label)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}"
                                value="1" {{ $settings->$field ?? $system->$field ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $field }}">
                                {{ $label }}
                                @if(is_null($settings->$field))
                                    <small class="text-muted">(system default)</small>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label" for="clinic_type">Clinic Type</label>
                        <select class="form-select" id="clinic_type" name="clinic_type">
                            <option value="">— Inherit from system —</option>
                            @foreach([
                                'diagnostic_center' => 'Diagnostic Center',
                                'dialysis_center'   => 'Dialysis Center',
                                'eye_clinic'        => 'Eye Clinic',
                                'full_hospital'     => 'Full Hospital',
                                'general'           => 'General Practice',
                            ] as $val => $label)
                            <option value="{{ $val }}" {{ ($settings->clinic_type ?? '') === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-2">
                    <button type="submit" class="btn btn-primary me-2">Save Branch Settings</button>
                    <a href="{{ route('app.settings.branches.index') }}" class="btn btn-label-secondary">Cancel</a>
                </div>
            </form>

            {{-- Service Availability --}}
            <hr class="my-4">
            <h6 class="text-uppercase text-muted mb-3">Service Availability</h6>
            <p class="text-muted small mb-4">Control which services are available at this branch. Unchecked items will not appear when ordering for patients at this branch.</p>

            <form method="POST" action="{{ route('app.settings.branches.settings.update', $branch->id) }}">
                @csrf
                @method('PUT')
                {{-- Re-submit toggle settings unchanged --}}
                @foreach(['show_laboratory','show_pharmacy','show_radiology','show_billing','show_admission','show_appointments','auto_checkin','ris_mode_enabled','show_ophthalmology','show_dental','show_antenatal','show_dialysis','show_medical_reports'] as $toggle)
                    <input type="hidden" name="{{ $toggle }}" value="{{ $settings->$toggle ? '1' : '0' }}">
                @endforeach
                <input type="hidden" name="clinic_type" value="{{ $settings->clinic_type }}">

                @php
                $servicePanels = [
                    ['key' => 'lab_test',       'input' => 'lab_tests',       'label' => 'Laboratory Tests',   'icon' => 'tabler-microscope',   'items' => $labTests],
                    ['key' => 'radiology_test',  'input' => 'radiology_tests',  'label' => 'Radiology Tests',    'icon' => 'tabler-radioactive',  'items' => $radiologyTests],
                    ['key' => 'drug',            'input' => 'drugs',            'label' => 'Pharmacy (Drugs)',   'icon' => 'tabler-pill',         'items' => $drugs],
                    ['key' => 'procedure',       'input' => 'procedures',       'label' => 'Procedures',         'icon' => 'tabler-stethoscope',  'items' => $procedures],
                    ['key' => 'consumable',      'input' => 'consumables',      'label' => 'Consumables',        'icon' => 'tabler-box',          'items' => $consumables],
                ];
                @endphp

                <div class="row g-4">
                    @foreach($servicePanels as $panel)
                    @php
                        $ids = $availableIds[$panel['key']];
                        $total = $panel['items']->count();
                        $enabled = count($ids);
                        $cssKey = str_replace('_', '-', $panel['key']);
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="card border h-100">
                            <div class="card-header d-flex align-items-center justify-content-between py-2">
                                <h6 class="mb-0">
                                    <i class="ti {{ $panel['icon'] }} me-1"></i>
                                    {{ $panel['label'] }}
                                    <span class="badge bg-label-primary ms-1">{{ $enabled }}/{{ $total }}</span>
                                </h6>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-xs btn-outline-success px-2 py-1"
                                        onclick="toggleAll('{{ $cssKey }}', true)" title="Enable all">
                                        <i class="ti tabler-check fs-6"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger px-2 py-1"
                                        onclick="toggleAll('{{ $cssKey }}', false)" title="Disable all">
                                        <i class="ti tabler-x fs-6"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-2" style="max-height: 300px; overflow-y: auto;">
                                @forelse($panel['items'] as $item)
                                <div class="form-check mb-1 px-3 py-1 rounded {{ in_array($item->id, $ids) || empty($ids) ? 'bg-label-success' : '' }}"
                                    style="transition: background 0.2s;">
                                    <input class="form-check-input {{ $cssKey }}-check" type="checkbox"
                                        name="{{ $panel['input'] }}[]"
                                        value="{{ $item->id }}"
                                        id="{{ $cssKey }}_{{ $item->id }}"
                                        {{ in_array($item->id, $ids) || empty($ids) ? 'checked' : '' }}
                                        onchange="this.closest('.form-check').classList.toggle('bg-label-success', this.checked)">
                                    <label class="form-check-label small" for="{{ $cssKey }}_{{ $item->id }}">
                                        {{ $item->name }}
                                        @if($item->category)
                                            <span class="text-muted"> — {{ $item->category->name }}</span>
                                        @endif
                                    </label>
                                </div>
                                @empty
                                <p class="text-muted small text-center py-3">No items found. Add them in the tariff settings first.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-device-floppy me-1"></i> Save Service Availability
                    </button>
                </div>
            </form>

            <script>
                function toggleAll(type, state) {
                    document.querySelectorAll('.' + type + '-check').forEach(cb => {
                        cb.checked = state;
                        cb.closest('.form-check').classList.toggle('bg-label-success', state);
                    });
                }
            </script>
        </div>
    </div>
</div>
@endsection
