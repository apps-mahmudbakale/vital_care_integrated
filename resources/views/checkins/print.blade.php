<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visit Summary — {{ $patient->user->FullName() }} — {{ $checkIn->check_in_date }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 12px;
            color: #1a1a1a;
            background: #fff;
            padding: 20px;
        }

        /* Print header */
        .print-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .print-header .facility-name {
            font-size: 18px;
            font-weight: 700;
            color: #0d6efd;
        }
        .print-header .facility-sub {
            font-size: 11px;
            color: #555;
            margin-top: 2px;
        }
        .print-header .doc-title {
            text-align: right;
        }
        .print-header .doc-title h2 {
            font-size: 14px;
            font-weight: 700;
            color: #333;
        }
        .print-header .doc-title small {
            font-size: 10px;
            color: #888;
        }

        /* Patient info bar */
        .patient-bar {
            background: #f0f4ff;
            border: 1px solid #c7d7f8;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }
        .patient-bar .pi-item {
            flex: 1 1 120px;
        }
        .patient-bar .pi-label {
            font-size: 10px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .patient-bar .pi-value {
            font-size: 13px;
            font-weight: 600;
            color: #1a1a1a;
        }

        /* Sections */
        .section {
            margin-bottom: 16px;
        }
        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #0d6efd;
            border-bottom: 1px solid #c7d7f8;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }
        .section-content {
            padding: 0 4px;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        table th {
            background: #f4f6fb;
            border: 1px solid #dde3f0;
            padding: 5px 8px;
            text-align: left;
            font-weight: 600;
            color: #444;
        }
        table td {
            border: 1px solid #e8ecf5;
            padding: 5px 8px;
            color: #333;
            vertical-align: top;
        }
        table tr:nth-child(even) td {
            background: #fafbff;
        }

        /* Badge-like status */
        .status-badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
        }
        .status-success { background: #d1fae5; color: #065f46; }
        .status-warning { background: #fef3c7; color: #92400e; }
        .status-info    { background: #dbeafe; color: #1e3a8a; }
        .status-muted   { background: #f3f4f6; color: #6b7280; }

        /* Vitals grid */
        .vitals-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .vital-card {
            border: 1px solid #c7d7f8;
            border-radius: 6px;
            padding: 8px 12px;
            min-width: 110px;
            text-align: center;
            background: #f8faff;
        }
        .vital-name  { font-size: 10px; color: #555; margin-bottom: 3px; }
        .vital-value { font-size: 16px; font-weight: 700; color: #0d6efd; }
        .vital-unit  { font-size: 10px; color: #888; }

        /* Rich text content */
        .rich-content {
            background: #fafbff;
            border: 1px solid #e8ecf5;
            border-radius: 4px;
            padding: 8px 12px;
            min-height: 30px;
            line-height: 1.5;
        }
        .rich-content p { margin-bottom: 4px; }
        .rich-content ul, .rich-content ol { padding-left: 18px; }

        /* Empty state */
        .empty-text {
            color: #aaa;
            font-style: italic;
            font-size: 11px;
        }

        /* Footer */
        .print-footer {
            border-top: 1px solid #dde3f0;
            padding-top: 8px;
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #999;
        }

        /* No-print button */
        .no-print {
            position: fixed;
            top: 16px;
            right: 16px;
            z-index: 999;
        }

        @media print {
            .no-print { display: none !important; }
            body { padding: 10px; }
            @page { margin: 15mm 12mm; }
        }
    </style>
</head>
<body>

    {{-- Print / Close buttons --}}
    <div class="no-print">
        <button onclick="window.print()" style="background:#0d6efd;color:#fff;border:none;padding:8px 18px;border-radius:6px;font-size:13px;cursor:pointer;margin-right:8px;">
            🖨 Print
        </button>
        <button onclick="window.close()" style="background:#6c757d;color:#fff;border:none;padding:8px 14px;border-radius:6px;font-size:13px;cursor:pointer;">
            ✕ Close
        </button>
    </div>

    {{-- Header --}}
    <div class="print-header">
        <div>
            <div class="facility-name">{{ config('app.name', 'EMR System') }}</div>
            <div class="facility-sub">Electronic Medical Records</div>
        </div>
        <div class="doc-title">
            <h2>Visit Summary</h2>
            <small>Printed: {{ now()->format('d M Y, H:i') }}</small>
        </div>
    </div>

    {{-- Patient bar --}}
    <div class="patient-bar">
        <div class="pi-item">
            <div class="pi-label">Patient Name</div>
            <div class="pi-value">{{ $patient->user->FullName() }}</div>
        </div>
        <div class="pi-item">
            <div class="pi-label">Hospital No.</div>
            <div class="pi-value">{{ $patient->hospital_no }}</div>
        </div>
        <div class="pi-item">
            <div class="pi-label">Age / Gender</div>
            <div class="pi-value">{{ $patient->getAge() }} · {{ $patient->gender }}</div>
        </div>
        <div class="pi-item">
            <div class="pi-label">Visit Date</div>
            <div class="pi-value">{{ \Carbon\Carbon::parse($checkIn->check_in_date)->format('d M Y') }}</div>
        </div>
        <div class="pi-item">
            <div class="pi-label">Clinic</div>
            <div class="pi-value">{{ $checkIn->clinic->name ?? '—' }}</div>
        </div>
        <div class="pi-item">
            <div class="pi-label">Specialty</div>
            <div class="pi-value">{{ $checkIn->specialty->name ?? '—' }}</div>
        </div>
        <div class="pi-item">
            <div class="pi-label">Status</div>
            <div class="pi-value">
                @if($checkIn->status === 'completed')
                    <span class="status-badge status-success">Concluded</span>
                @else
                    <span class="status-badge status-warning">In Progress</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Vitals --}}
    <div class="section">
        <div class="section-title">Vitals</div>
        <div class="section-content">
            @if($vitals->isEmpty())
                <span class="empty-text">No vitals recorded for this visit.</span>
            @else
                <div class="vitals-grid">
                    @foreach($vitals as $v)
                    <div class="vital-card">
                        <div class="vital-name">{{ $v->reference->name ?? '—' }}</div>
                        <div class="vital-value">{{ $v->value }}</div>
                        <div class="vital-unit">{{ $v->reference->unit ?? '' }}</div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Presenting Complaint --}}
    <div class="section">
        <div class="section-title">Presenting Complaint</div>
        <div class="section-content">
            @if($checkIn->presenting_complaint)
                <div class="rich-content">{!! $checkIn->presenting_complaint->toHtml() !!}</div>
            @else
                <span class="empty-text">No complaint recorded.</span>
            @endif
        </div>
    </div>

    {{-- Diagnoses --}}
    <div class="section">
        <div class="section-title">Diagnoses</div>
        <div class="section-content">
            @if($diagnoses->isEmpty())
                <span class="empty-text">No diagnoses recorded.</span>
            @else
                <table>
                    <thead>
                        <tr>
                            <th style="width:90px">ICD-10</th>
                            <th>Diagnosis</th>
                            <th style="width:90px">Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($diagnoses as $d)
                        <tr>
                            <td>{{ $d->icd10->number ?? '—' }}</td>
                            <td>{{ $d->icd10->name ?? '—' }}</td>
                            <td>
                                <span class="status-badge {{ $d->status == 'confirmed' ? 'status-success' : ($d->status == 'suspected' ? 'status-warning' : 'status-muted') }}">
                                    {{ ucfirst(str_replace('_', ' ', $d->status)) }}
                                </span>
                            </td>
                            <td>{{ $d->notes ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- Treatment Plan --}}
    <div class="section">
        <div class="section-title">Treatment Plan</div>
        <div class="section-content">
            @if($checkIn->treatment_plan)
                <div class="rich-content">{!! $checkIn->treatment_plan->toHtml() !!}</div>
            @else
                <span class="empty-text">No treatment plan recorded.</span>
            @endif
        </div>
    </div>

    {{-- Procedures --}}
    @if($procedures->isNotEmpty())
    <div class="section">
        <div class="section-title">Procedures</div>
        <div class="section-content">
            <table>
                <thead>
                    <tr>
                        <th>Procedure</th>
                        <th>ICD-10</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($procedures as $p)
                    <tr>
                        <td>{{ $p->procedure->name ?? '—' }}</td>
                        <td>{{ $p->icd10 ? $p->icd10->number . ' — ' . $p->icd10->name : '—' }}</td>
                        <td>{{ $p->notes ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Investigations --}}
    @if($labRequests->isNotEmpty() || $radiologyRequests->isNotEmpty())
    <div class="section">
        <div class="section-title">Investigations</div>
        <div class="section-content">

            @if($labRequests->isNotEmpty())
            <p style="font-weight:600;margin-bottom:5px;font-size:11px;">🔬 Laboratory</p>
            <table style="margin-bottom:10px;">
                <thead>
                    <tr>
                        <th>Test</th>
                        <th style="width:70px">Priority</th>
                        <th style="width:80px">Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($labRequests as $lr)
                    <tr>
                        <td>{{ $lr->test->name ?? '—' }}</td>
                        <td>{{ $lr->priority }}</td>
                        <td>
                            <span class="status-badge {{ $lr->status == 'Completed' ? 'status-success' : 'status-warning' }}">
                                {{ $lr->status }}
                            </span>
                        </td>
                        <td>{{ $lr->request_note ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif

            @if($radiologyRequests->isNotEmpty())
            <p style="font-weight:600;margin-bottom:5px;font-size:11px;">📡 Radiology</p>
            <table>
                <thead>
                    <tr>
                        <th>Test</th>
                        <th style="width:70px">Priority</th>
                        <th style="width:80px">Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($radiologyRequests as $rr)
                    <tr>
                        <td>{{ $rr->test->name ?? '—' }}</td>
                        <td>{{ $rr->priority }}</td>
                        <td>
                            <span class="status-badge {{ $rr->status == 'Completed' ? 'status-success' : 'status-warning' }}">
                                {{ $rr->status }}
                            </span>
                        </td>
                        <td>{{ $rr->request_note ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif

        </div>
    </div>
    @else
    <div class="section">
        <div class="section-title">Investigations</div>
        <div class="section-content"><span class="empty-text">No investigations ordered.</span></div>
    </div>
    @endif

    {{-- Prescriptions --}}
    <div class="section">
        <div class="section-title">Prescriptions</div>
        <div class="section-content">
            @if($drugRequests->isEmpty())
                <span class="empty-text">No prescriptions recorded.</span>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Drug</th>
                            <th style="width:80px">Dosage</th>
                            <th style="width:90px">Frequency</th>
                            <th style="width:80px">Duration</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($drugRequests as $dr)
                        <tr>
                            <td>
                                {{ $dr->drug->name ?? $dr->generic->name ?? '—' }}
                                @if($dr->drug && $dr->generic)
                                    <br><small style="color:#888;">{{ $dr->generic->name }}</small>
                                @endif
                            </td>
                            <td>{{ $dr->dosage ?: '—' }}</td>
                            <td>{{ $dr->frequency ?: '—' }}</td>
                            <td>{{ $dr->duration ? $dr->duration . ' ' . $dr->duration_unit : '—' }}</td>
                            <td>{{ $dr->notes ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- Ophthalmology --}}
    @if(app(App\Settings\SystemSettings::class)->show_ophthalmology)
    <div class="section">
        <div class="section-title">Ophthalmology Examination</div>
        <div class="section-content">
            @if(!$ophthalmology)
                <span class="empty-text">No ophthalmology examination recorded.</span>
            @else
                @php $rd = $ophthalmology->refraction_data ?? []; @endphp
                <table>
                    <thead>
                        <tr><th></th><th>DISTANCE</th><th>PH</th><th>NEAR</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>VA — RIGHT (OD)</strong></td>
                            <td>{{ $ophthalmology->va_od ?: '—' }}</td>
                            <td>{{ $ophthalmology->va_pinhole_od ?: '—' }}</td>
                            <td>{{ data_get($rd, 'va_test.near.od') ?: '—' }}</td>
                        </tr>
                        <tr>
                            <td><strong>VA — LEFT (OS)</strong></td>
                            <td>{{ $ophthalmology->va_os ?: '—' }}</td>
                            <td>{{ $ophthalmology->va_pinhole_os ?: '—' }}</td>
                            <td>{{ data_get($rd, 'va_test.near.os') ?: '—' }}</td>
                        </tr>
                        <tr>
                            <td><strong>VA — BOTH (OU)</strong></td>
                            <td colspan="3">{{ $ophthalmology->va_ou ?: '—' }}</td>
                        </tr>
                        <tr>
                            <td><strong>IOP (mmHg)</strong></td>
                            <td colspan="3">OD: {{ $ophthalmology->iop_od ?? '—' }} &nbsp; OS: {{ $ophthalmology->iop_os ?? '—' }}</td>
                        </tr>
                        @if($ophthalmology->va_glasses_od || $ophthalmology->va_glasses_os)
                        <tr>
                            <td><strong>VA with glasses</strong></td>
                            <td colspan="3">OD: {{ $ophthalmology->va_glasses_od ?: '—' }} &nbsp; OS: {{ $ophthalmology->va_glasses_os ?: '—' }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>

                @php
                    $printSections = [
                        'va_test' => ['VA Test', ['distance' => 'DIST', 'ph' => 'PH', 'near' => 'NEAR']],
                        'glasses' => ['Present Glasses', ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'prism' => 'PRISM', 'base' => 'BASE', 'va' => 'VA', 'add' => 'ADD', 'va2' => 'VA']],
                        'auto' => ['Auto Refraction', ['refraction' => 'AUTO', 'va' => 'VA']],
                        'retinoscopy' => ['Retinoscopy', ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'va' => 'VA']],
                        'subjective' => ['Subjective', ['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS', 'prism' => 'PRISM', 'base' => 'BASE', 'va' => 'VA', 'add' => 'ADD', 'va2' => 'VA']],
                    ];
                @endphp
                @foreach($printSections as $section => [$title, $cols])
                    @php $hasData = collect($cols)->contains(fn($l, $c) => data_get($rd, "$section.$c.od") || data_get($rd, "$section.$c.os")); @endphp
                    @if($hasData)
                        <p style="font-weight:bold; margin:8px 0 2px;">{{ $title }}</p>
                        <table>
                            <thead>
                                <tr><th></th>@foreach($cols as $label)<th>{{ $label }}</th>@endforeach</tr>
                            </thead>
                            <tbody>
                                @foreach(['od' => 'RIGHT', 'os' => 'LEFT'] as $eye => $eyeLabel)
                                <tr>
                                    <td><strong>{{ $eyeLabel }}</strong></td>
                                    @foreach(array_keys($cols) as $col)
                                    <td>{{ data_get($rd, "$section.$col.$eye") ?: '—' }}</td>
                                    @endforeach
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endforeach

                @if(data_get($rd, 'diagnosis') || data_get($rd, 'additional_info'))
                    @if(data_get($rd, 'diagnosis'))<p><strong>Refraction Diagnosis:</strong> {{ data_get($rd, 'diagnosis') }}</p>@endif
                    @if(data_get($rd, 'additional_info'))<p><strong>Additional Info:</strong> {{ data_get($rd, 'additional_info') }}</p>@endif
                @endif

                @if($ophthalmology->chief_complaint)
                    <p style="margin-top:6px;"><strong>Chief Complaint:</strong> {{ $ophthalmology->chief_complaint }}</p>
                @endif
                <p style="color:#888; font-size:10px; margin-top:4px;">Recorded {{ $ophthalmology->created_at->format('d M Y H:i') }}@if($ophthalmology->user) by {{ $ophthalmology->user->name }}@endif</p>
            @endif
        </div>
    </div>
    @endif

    {{-- Footer --}}
    <div class="print-footer">
        <span>Generated by {{ config('app.name', 'EMR System') }}</span>
        <span>Patient: {{ $patient->user->FullName() }} ({{ $patient->hospital_no }}) · Visit: {{ \Carbon\Carbon::parse($checkIn->check_in_date)->format('d M Y') }}</span>
        <span>{{ now()->format('d M Y H:i') }}</span>
    </div>

    <script>
        // Auto-open print dialog after a short delay for page load
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 400);
        });
    </script>
</body>
</html>
