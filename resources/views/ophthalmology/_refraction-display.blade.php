@php
    // Read-only rendering of an OphthalmologyRecord's refraction_data sheet.
    // Expects $ophthalmology (OphthalmologyRecord).
    $rd = $ophthalmology?->refraction_data;
@endphp

@if($rd)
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
@endif
