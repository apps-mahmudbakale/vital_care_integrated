<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Radiology Report — {{ $radiologyRequest->patient->user->FullName() }}</title>
    <style>
        body { font-family: 'Helvetica', Arial, sans-serif; color: #333; line-height: 1.4; margin: 0; padding: 20px; }
        .report-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #444; padding-bottom: 10px; }
        .report-header h1 { margin: 0; color: #000; text-transform: uppercase; letter-spacing: 2px; font-size: 1.3rem; }
        .report-header p { margin: 5px 0 0; color: #666; font-size: .9rem; }

        .info-section { display: flex; justify-content: space-between; margin-bottom: 30px; font-size: 14px; }
        .info-box { width: 48%; }
        .info-row { display: flex; margin-bottom: 5px; }
        .info-label { width: 120px; font-weight: bold; color: #555; }
        .info-value { flex: 1; }

        .findings-section { margin-top: 20px; padding: 20px; background: #fcfcfc; border: 1px solid #f0f0f0; border-radius: 4px; min-height: 280px; }
        .findings-label { font-weight: bold; font-size: 12px; color: #1a237e; text-transform: uppercase; margin-bottom: 12px; display: block; }
        .findings-text { white-space: pre-wrap; color: #333; font-size: 14px; line-height: 1.7; }

        .footer { margin-top: 50px; border-top: 1px solid #eee; padding-top: 15px; display: flex; justify-content: space-between; font-size: 11px; color: #666; }

        .btn-print {
            position: fixed; top: 20px; right: 20px;
            padding: 10px 20px; background: #696cff; color: #fff;
            border: none; border-radius: 6px; cursor: pointer;
            font-weight: bold; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,.2);
        }
        @media print {
            .btn-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

<button class="btn-print" onclick="window.print()">🖨 Print Report</button>

<div class="report-header">
    @if($settings->system_logo)
        <img src="{{ asset($settings->system_logo) }}" alt="Logo" style="max-height:70px;margin-bottom:10px;">
    @endif
    <h1>Radiology Report</h1>
    <p>{{ $settings->system_name }}</p>
    <p style="font-size:11px;">{{ $settings->system_address }}</p>
</div>

<div class="info-section">
    <div class="info-box">
        <div class="info-row"><div class="info-label">Patient Name:</div><div class="info-value">{{ $radiologyRequest->patient->user->FullName() }}</div></div>
        <div class="info-row"><div class="info-label">Hospital No:</div><div class="info-value">{{ $settings->hospital_number_prefix }}-{{ $radiologyRequest->patient->hospital_no }}</div></div>
        <div class="info-row"><div class="info-label">Age / Gender:</div><div class="info-value">{{ $radiologyRequest->patient->getAge() }} / {{ ucfirst($radiologyRequest->patient->gender) }}</div></div>
    </div>
    <div class="info-box" style="text-align:right;">
        <div><strong>Ref No:</strong> {{ $radiologyRequest->request_ref }}</div>
        <div><strong>Requested:</strong> {{ $radiologyRequest->created_at->format('d M Y, H:i') }}</div>
        <div><strong>Reported:</strong> {{ $result->created_at->format('d M Y, H:i') }}</div>
    </div>
</div>

<div style="margin-bottom:20px;">
    <h3 style="margin:0;color:#1a237e;border-left:4px solid #1a237e;padding-left:10px;">
        {{ strtoupper($radiologyRequest->test->name ?? 'Radiology Test') }}
    </h3>
</div>

<div class="findings-section">
    <span class="findings-label">Radiologist's Findings / Report:</span>
    <div class="findings-text">{!! $result->findings !!}</div>
</div>

@if($result->image)
<div style="margin-top:20px;text-align:center;">
    <img src="{{ asset($result->image) }}" alt="Radiology Image"
         style="max-width:100%;max-height:400px;border:1px solid #eee;border-radius:4px;">
</div>
@endif

<div class="footer">
    <div>
        <strong>Reported by:</strong> {{ $result->user->FullName() }} &nbsp;|&nbsp; {{ $result->created_at->format('d M Y, H:i') }}
        @if($result->is_approved)
            &nbsp;|&nbsp; <strong>Approved by:</strong> {{ $result->approvedBy?->FullName() ?? '—' }} &nbsp;|&nbsp; {{ $result->approved_at?->format('d M Y, H:i') }}
        @endif
        <br>Printed on {{ now()->format('d M Y, H:i') }}
    </div>
    <div style="text-align:right;">
        {{ $settings->system_address }}
        @if($settings->system_phone) &nbsp;| {{ $settings->system_phone }} @endif
    </div>
</div>

</body>
</html>
