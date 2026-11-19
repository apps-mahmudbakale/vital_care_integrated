<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dialysis Consent - {{ $dialysisSession->session_no }}</title>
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
        .statement { border: 1px solid #ddd; padding: 14px; line-height: 1.6; margin-bottom: 24px; }
        .signature-block { margin-top: 32px; }
        .signature-img { max-height: 90px; display: block; margin-bottom: 6px; }
        .sign-line { width: 48%; border-top: 1px solid #333; padding-top: 6px; text-align: center; color: #555; }
        .signatures { display: flex; justify-content: space-between; margin-top: 40px; }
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
    <div class="actions no-print">
        <button onclick="window.print()">Print Consent</button>
        <a href="{{ route('app.dialysis.show', $dialysisSession) }}">Back to session</a>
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

        <div class="title">Dialysis Treatment Consent</div>

        <div class="grid">
            <div class="row"><span class="label">Patient Name</span><span class="value">{{ $dialysisSession->patient?->user?->FullName() ?? '—' }}</span></div>
            <div class="row"><span class="label">Hospital No</span><span class="value">{{ $dialysisSession->patient?->hospital_no ?? '—' }}</span></div>
            <div class="row"><span class="label">Session No</span><span class="value">{{ $dialysisSession->session_no }}</span></div>
            <div class="row"><span class="label">Treatment</span><span class="value">{{ $dialysisSession->dialysis?->name ?? '—' }}</span></div>
            <div class="row"><span class="label">Scheduled</span><span class="value">{{ $dialysisSession->scheduled_at?->format('d M Y, H:i') ?? '—' }}</span></div>
            <div class="row"><span class="label">Signed By</span><span class="value">{{ $consent->signed_by }}</span></div>
            <div class="row"><span class="label">Relationship</span><span class="value">{{ $consent->relationship }}</span></div>
            <div class="row"><span class="label">Date Signed</span><span class="value">{{ $consent->signed_at?->format('d M Y, H:i') ?? '—' }}</span></div>
        </div>

        <div class="statement">{{ $consent->statement }}</div>

        <div class="signature-block">
            @if($consent->signature_path)
                <img src="{{ asset('storage/' . $consent->signature_path) }}" alt="Signature" class="signature-img">
            @endif
            <div class="sign-line">{{ $consent->signed_by }}</div>
        </div>

        <div class="signatures">
            <div class="sign-line">Patient / Signatory</div>
            <div class="sign-line">Witness / Clinician</div>
        </div>

        <div class="footer">Generated from the EMR on {{ now()->format('d M Y, H:i') }}.</div>
    </div>
</body>
</html>
