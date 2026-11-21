<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antenatal Visit — {{ $visit->visit_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 0; padding: 24px; font-size: 12px; }
        h1, h2, h3 { margin: 0 0 8px; }
        h1 { font-size: 20px; }
        h2 { font-size: 14px; border-bottom: 2px solid #333; padding-bottom: 4px; margin-top: 20px; }
        .header { border-bottom: 3px double #333; padding-bottom: 12px; margin-bottom: 16px; }
        .header .meta { float: right; text-align: right; color: #555; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px 24px; }
        .grid.three { grid-template-columns: repeat(3, 1fr); }
        .label { color: #666; display: inline-block; min-width: 120px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #999; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f0f0f0; }
        .notes { white-space: pre-wrap; }
        .signature { margin-top: 48px; display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        .signature div { border-top: 1px solid #333; padding-top: 6px; }
        .no-print { margin-bottom: 16px; }
        .no-print button { padding: 8px 16px; font-size: 13px; cursor: pointer; }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
            @page { margin: 16mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print visit</button>
    </div>

    <div class="header">
        <div class="meta">
            <strong>{{ config('app.name', 'EMR') }}</strong><br>
            Antenatal Clinic<br>
            Visit {{ $visit->visit_no }}
        </div>
        <h1>Antenatal Visit Summary</h1>
        <div>
            <strong>{{ $enrollment->patient?->user?->FullName() ?? 'Unknown patient' }}</strong><br>
            Hospital No: {{ $enrollment->patient?->hospital_no ?? '—' }}<br>
            Enrollment: {{ $enrollment->enrollment_no }} · Package: {{ $enrollment->package?->name ?? '—' }}
        </div>
        <div style="clear: both;"></div>
    </div>

    <h2>Visit &amp; Obstetric Details</h2>
    <div class="grid three">
        <div><span class="label">Visit date</span>{{ $visit->visit_date?->format('d/m/Y H:i') ?? '—' }}</div>
        <div><span class="label">Gestational age</span>{{ $enrollment->gestational_age }}</div>
        <div><span class="label">Follow-up</span>{{ $visit->follow_up_date?->format('d/m/Y') ?? '—' }}</div>
        <div><span class="label">Weight (kg)</span>{{ $visit->weight_kg ?? '—' }}</div>
        <div><span class="label">BP</span>{{ ($visit->systolic ?? '—') . '/' . ($visit->diastolic ?? '—') }}</div>
        <div><span class="label">Pulse</span>{{ $visit->pulse ?? '—' }}</div>
        <div><span class="label">Temperature</span>{{ $visit->temperature ?? '—' }}</div>
        <div><span class="label">Fundal height</span>{{ $visit->fundal_height_cm ?? '—' }} cm</div>
        <div><span class="label">Fetal heart rate</span>{{ $visit->fetal_heart_rate ?? '—' }}</div>
        <div><span class="label">Presentation</span>{{ $visit->presentation ?? '—' }}</div>
        <div><span class="label">Lie</span>{{ $visit->lie ?? '—' }}</div>
        <div><span class="label">Engagement</span>{{ $visit->engagement ?? '—' }}</div>
    </div>

    <h2>Clinical Notes</h2>
    <div class="grid">
        <div><span class="label">Complaint</span><div class="notes">{{ $visit->complaint ?: '—' }}</div></div>
        <div><span class="label">Assessment</span><div class="notes">{{ $visit->assessment ?: '—' }}</div></div>
        <div><span class="label">Plan</span><div class="notes">{{ $visit->plan ?: '—' }}</div></div>
    </div>

    <h2>Diagnoses</h2>
    <table>
        <thead><tr><th>Code</th><th>Diagnosis</th></tr></thead>
        <tbody>
            @forelse($visit->diagnoses as $diagnosis)
                <tr><td>{{ $diagnosis->icd10?->code ?? '—' }}</td><td>{{ $diagnosis->icd10?->name ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="2">None recorded.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Investigations</h2>
    <table>
        <thead><tr><th>Type</th><th>Service</th><th>Status</th></tr></thead>
        <tbody>
            @foreach($visit->labRequests as $request)
                <tr><td>Laboratory</td><td>{{ $request->test?->name ?? 'Test #' . $request->test_id }}</td><td>{{ $request->status ?? '—' }}</td></tr>
            @endforeach
            @foreach($visit->radiologyRequests as $request)
                <tr><td>Radiology</td><td>{{ $request->test?->name ?? 'Scan #' . $request->radiology_test_id }}</td><td>{{ $request->status ?? '—' }}</td></tr>
            @endforeach
            @if($visit->labRequests->isEmpty() && $visit->radiologyRequests->isEmpty())
                <tr><td colspan="3">None ordered.</td></tr>
            @endif
        </tbody>
    </table>

    <h2>Prescriptions</h2>
    <table>
        <thead><tr><th>Drug</th><th>Quantity</th><th>Dosage</th><th>Frequency</th><th>Duration</th></tr></thead>
        <tbody>
            @forelse($visit->drugRequests as $request)
                <tr>
                    <td>{{ $request->drug?->name ?? 'Drug #' . $request->drug_id }}</td>
                    <td>{{ $request->quantity ?? '—' }}</td>
                    <td>{{ $request->dosage ?? '—' }}</td>
                    <td>{{ $request->frequency ?? '—' }}</td>
                    <td>{{ $request->duration ? $request->duration . ' ' . ($request->duration_unit ?? '') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">None prescribed.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature">
        <div>Recorded by: {{ $visit->author?->FullName() ?? $visit->author?->name ?? '—' }}</div>
        <div>Date: {{ $visit->created_at?->format('d/m/Y') ?? '—' }}</div>
    </div>
</body>
</html>
