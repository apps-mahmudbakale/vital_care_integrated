<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discharge Certificate - {{ $admission->admission_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #222; margin: 0; padding: 24px; }
        .sheet { max-width: 780px; margin: auto; border: 1px solid #ccc; padding: 32px 36px; }
        .header { text-align: center; border-bottom: 2px solid #0D9394; padding-bottom: 14px; margin-bottom: 22px; }
        .header img { max-height: 70px; margin-bottom: 8px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; letter-spacing: 1px; }
        .header p { margin: 2px 0; color: #555; }
        .title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 3px; text-transform: uppercase; margin: 18px 0 22px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 28px; margin-bottom: 18px; }
        .row { display: flex; justify-content: space-between; border-bottom: 1px dotted #bbb; padding: 5px 0; }
        .row .label { color: #666; }
        .row .value { font-weight: 600; text-align: right; }
        .row.full { grid-column: 1 / -1; }
        h3 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #0D9394; border-bottom: 1px solid #ddd; padding-bottom: 4px; margin: 22px 0 10px; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 3px; font-weight: bold; font-size: 11px; letter-spacing: 1px; }
        .badge.ok { background: #d4f4dd; color: #146c2e; border: 1px solid #146c2e; }
        .badge.due { background: #fde2e1; color: #a01b1b; border: 1px solid #a01b1b; }
        .signatures { display: flex; justify-content: space-between; margin-top: 56px; }
        .sign-line { width: 42%; border-top: 1px solid #333; padding-top: 6px; text-align: center; color: #555; }
        .footer { text-align: center; margin-top: 28px; font-size: 10px; color: #888; font-style: italic; }
        .actions { text-align: center; margin: 18px 0; }
        .actions button { padding: 8px 18px; border: 0; background: #0D9394; color: #fff; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .actions a { margin-left: 10px; color: #0D9394; }
        @media print {
            body { padding: 0; }
            .sheet { border: none; max-width: none; padding: 0 8mm; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    @php
        $outstanding = $admission->outstandingBalance();
        $cleared = $outstanding <= 0.001;
    @endphp

    <div class="actions no-print">
        <button onclick="window.print()">Print Certificate</button>
        <a href="{{ route('app.admissions.show', $admission) }}">Back to admission</a>
    </div>

    <div class="sheet">
        <div class="header">
            @if($settings->system_logo ?? null)
                <img src="{{ asset($settings->system_logo) }}" alt="Logo">
            @endif
            <h1>{{ $settings->system_name ?? config('app.name') }}</h1>
            <p>{{ $settings->system_address ?? '' }}</p>
            @if($settings->system_phone ?? null)
                <p>Tel: {{ $settings->system_phone }}</p>
            @endif
        </div>

        <div class="title">Discharge Certificate</div>

        <div class="grid">
            <div class="row"><span class="label">Patient Name</span><span class="value">{{ $admission->patient->user->FullName() }}</span></div>
            <div class="row"><span class="label">Hospital No</span><span class="value">{{ $admission->patient->hospital_no }}</span></div>
            <div class="row"><span class="label">Gender</span><span class="value">{{ $admission->patient->gender ?? '—' }}</span></div>
            <div class="row"><span class="label">Admission No</span><span class="value">{{ $admission->admission_no }}</span></div>
            <div class="row"><span class="label">Ward / Bed</span><span class="value">{{ $admission->ward?->name ?? '—' }} {{ $admission->bed ? '/ ' . $admission->bed->name : '' }}</span></div>
            <div class="row"><span class="label">Consultant</span><span class="value">{{ $admission->consultant?->FullName() ?? '—' }}</span></div>
            <div class="row"><span class="label">Admitted</span><span class="value">{{ $admission->admitted_at->format('d M Y, H:i') }}</span></div>
            <div class="row"><span class="label">Discharged</span><span class="value">{{ $admission->discharged_at?->format('d M Y, H:i') ?? '—' }}</span></div>
            <div class="row"><span class="label">Length of Stay</span><span class="value">{{ $admission->lengthOfStay() }} day(s)</span></div>
            <div class="row"><span class="label">Outcome</span><span class="value">{{ $admission->outcome ? (\App\Models\Admission::OUTCOMES[$admission->outcome] ?? ucfirst($admission->outcome)) : '—' }}</span></div>
            <div class="row full"><span class="label">Reason for Admission</span><span class="value">{{ $admission->reason ?: '—' }}</span></div>
            @if($admission->outcome === 'died')
                <div class="row full"><span class="label">Cause of Death</span><span class="value">{{ $admission->cause_of_death ?: '—' }}</span></div>
            @endif
        </div>

        <h3>Diagnoses</h3>
        <div class="grid">
            @forelse($admission->patient->diagnoses as $diagnosis)
                <div class="row full">
                    <span class="label">{{ $diagnosis->created_at->format('d M Y') }} · {{ ucfirst($diagnosis->diagnosis_type) }}</span>
                    <span class="value">{{ $diagnosis->diagnosis_name }}</span>
                </div>
            @empty
                <div class="row full"><span class="label">No diagnoses recorded</span><span class="value">—</span></div>
            @endforelse
        </div>

        <h3>Financial Summary</h3>
        <div class="grid">
            <div class="row"><span class="label">Outstanding Balance</span><span class="value">₦{{ number_format($outstanding, 2) }}</span></div>
            <div class="row">
                <span class="label">Status</span>
                <span class="value">
                    @if($cleared)
                        <span class="badge ok">CLEARED</span>
                    @else
                        <span class="badge due">OUTSTANDING — ₦{{ number_format($outstanding, 2) }}</span>
                    @endif
                </span>
            </div>
            @if($admission->settlement_waiver_reason)
                <div class="row full"><span class="label">Waiver Reason</span><span class="value">{{ $admission->settlement_waiver_reason }}</span></div>
            @endif
        </div>

        <div class="signatures">
            <div class="sign-line">Discharging Officer<br>{{ $admission->discharger?->FullName() ?? '—' }}</div>
            <div class="sign-line">Consultant / Stamp</div>
        </div>

        <div class="footer">
            This certificate was generated on {{ now()->format('d M Y, H:i') }}.
        </div>
    </div>
</body>
</html>
