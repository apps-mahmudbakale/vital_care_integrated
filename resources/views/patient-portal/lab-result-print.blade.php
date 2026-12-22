<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Report — {{ $labRequest->patient->user->FullName() }}</title>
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

        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { background: #f8f9fa; border-bottom: 2px solid #dee2e6; padding: 10px; text-align: left; font-size: 12px; text-transform: uppercase; color: #555; }
        td { border-bottom: 1px solid #eee; padding: 10px; font-size: 14px; }

        .result-value { font-weight: bold; }
        .remark-high   { color: #d32f2f; font-weight: bold; }
        .remark-low    { color: #1976d2; font-weight: bold; }
        .remark-normal { color: #388e3c; }

        .comments-section { margin-top: 30px; padding: 15px; background: #fcfcfc; border: 1px solid #f0f0f0; border-radius: 4px; }
        .comments-label { font-weight: bold; font-size: 12px; color: #1a237e; text-transform: uppercase; margin-bottom: 8px; display: block; }
        .comments-text { white-space: pre-wrap; font-style: italic; color: #444; font-size: 13px; }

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
    <h1>Laboratory Investigation Report</h1>
    <p>{{ $settings->system_name }}</p>
    <p style="font-size:11px;">{{ $settings->system_address }}</p>
</div>

<div class="info-section">
    <div class="info-box">
        <div class="info-row"><div class="info-label">Patient Name:</div><div class="info-value">{{ $labRequest->patient->user->FullName() }}</div></div>
        <div class="info-row"><div class="info-label">Hospital No:</div><div class="info-value">{{ $settings->hospital_number_prefix }}-{{ $labRequest->patient->hospital_no }}</div></div>
        <div class="info-row"><div class="info-label">Age / Gender:</div><div class="info-value">{{ $labRequest->patient->getAge() }} / {{ ucfirst($labRequest->patient->gender) }}</div></div>
    </div>
    <div class="info-box" style="text-align:right;">
        <div><strong>Ref No:</strong> {{ $labRequest->request_ref }}</div>
        <div><strong>Requested:</strong> {{ $labRequest->created_at->format('d M Y, H:i') }}</div>
        <div><strong>Reported:</strong> {{ $result->created_at->format('d M Y, H:i') }}</div>
    </div>
</div>

<div style="margin-bottom:20px;">
    <h3 style="margin:0;color:#1a237e;border-left:4px solid #1a237e;padding-left:10px;">
        {{ strtoupper($labRequest->test->name ?? 'Laboratory Test') }}
    </h3>
</div>

<table>
    <thead>
        <tr>
            <th style="width:35%">Parameter</th>
            <th style="width:20%">Result</th>
            <th style="width:25%">Reference Range</th>
            <th style="width:20%">Remark</th>
        </tr>
    </thead>
    <tbody>
        @foreach($result->items as $item)
        <tr>
            <td>{{ $item->templateItem->parameter->name ?? '—' }}</td>
            <td class="result-value">{{ $item->value }} {{ $item->templateItem->unit ?? '' }}</td>
            <td style="color:#666;font-size:13px;">{{ $item->templateItem->reference ?? '—' }} {{ $item->templateItem->unit ?? '' }}</td>
            <td>
                @php $remark = $item->remark; @endphp
                @if($remark)
                    <span class="remark-{{ strtolower($remark) }}">{{ $remark }}</span>
                @else —
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($result->pathologist_comments)
<div class="comments-section">
    <span class="comments-label">Clinical Interpretation / Comments:</span>
    <div class="comments-text">{{ $result->pathologist_comments }}</div>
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
