<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Medical Report - {{ $report->bill_ref }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; font-size: 13px; color: #222; background: #fff; }
        .page { max-width: 800px; margin: 0 auto; padding: 30px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #0D9394; padding-bottom: 16px; margin-bottom: 20px; }
        .header-left { display: flex; align-items: center; gap: 16px; }
        .header-logo img { max-height: 70px; max-width: 160px; object-fit: contain; }
        .facility-name { font-size: 18px; font-weight: bold; color: #0D9394; }
        .facility-sub { font-size: 11px; color: #666; margin-top: 2px; }
        .header-right { text-align: right; }
        .report-title { font-size: 15px; font-weight: bold; color: #0D9394; }
        .report-ref { font-size: 11px; color: #888; margin-top: 3px; }
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; margin-top: 6px; }
        .status-approved { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .status-other { background: #fff8e1; color: #f57f17; border: 1px solid #ffe082; }
        .section { margin-bottom: 18px; }
        .section-title { font-weight: bold; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #0D9394; background: #f0fafa; padding: 6px 10px; border-left: 4px solid #0D9394; margin-bottom: 10px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 20px; }
        .field-label { font-weight: bold; color: #555; font-size: 11px; display: block; margin-bottom: 1px; }
        .field-value { font-size: 13px; }
        .findings-box { border: 1px solid #ddd; border-radius: 4px; padding: 14px; background: #fafafa; line-height: 1.7; word-wrap: break-word; }
        .findings-box p, .findings-box ul, .findings-box ol { margin-bottom: 8px; }
        .empty { color: #999; font-style: italic; }
        .signature-section { margin-top: 30px; display: flex; justify-content: flex-end; }
        .signature-block { text-align: center; min-width: 220px; }
        .signature-line { border-top: 1px solid #333; margin-bottom: 4px; }
        .signature-label { font-size: 11px; color: #555; }
        .footer { margin-top: 24px; border-top: 1px solid #ddd; padding-top: 10px; font-size: 10px; color: #999; display: flex; justify-content: space-between; }
        @media print { body { margin: 0; } .page { padding: 15px; } @page { margin: 1cm; } }
    </style>
</head>
<body>
@php
    $printLogo = $settings->system_logo;
@endphp
<div class="page">
    <div class="header">
        <div class="header-left">
            @if($printLogo)
                <div class="header-logo"><img src="{{ asset($printLogo) }}" alt="Logo"></div>
            @endif
            <div>
                <div class="facility-name">{{ $settings->system_name }}</div>
                @if($settings->system_address)<div class="facility-sub">{{ $settings->system_address }}</div>@endif
                @if($settings->system_phone)<div class="facility-sub">Tel: {{ $settings->system_phone }}</div>@endif
            </div>
        </div>
        <div class="header-right">
            <div class="report-title">Medical Report</div>
            <div class="report-ref">Ref: {{ $report->bill_ref }}</div>
            <div class="report-ref">Date: {{ $report->created_at?->format('d M Y') }}</div>
            @if($report->status === \App\Models\PatientMedicalReport::STATUS_APPROVED)
                <span class="status-badge status-approved">Approved</span>
            @else
                <span class="status-badge status-other">{{ \App\Models\PatientMedicalReport::STATUSES[$report->status] ?? $report->status }}</span>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="section-title">Patient & Request</div>
        <div class="grid-2">
            <div><span class="field-label">Patient</span><span class="field-value">{{ $report->patient?->user?->FullName() ?? '—' }}</span></div>
            <div><span class="field-label">Hospital number</span><span class="field-value">{{ $report->patient?->hospital_no ?? '—' }}</span></div>
            <div><span class="field-label">Report</span><span class="field-value">{{ $report->catalog?->name ?? '—' }}</span></div>
            <div><span class="field-label">Requested by</span><span class="field-value">{{ $report->createdBy?->name ?? '—' }}</span></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Findings / Report</div>
        <div class="findings-box">
            @if($report->note)
                {!! $report->note !!}
            @else
                <span class="empty">No findings recorded.</span>
            @endif
        </div>
    </div>

    @if($report->notes()->where('type', \App\Models\PatientMedicalReport::NOTE_GENERAL)->exists())
        <div class="section">
            <div class="section-title">Additional Notes</div>
            @foreach($report->notes()->where('type', \App\Models\PatientMedicalReport::NOTE_GENERAL)->oldest()->get() as $note)
                <div class="findings-box" style="margin-bottom:8px">
                    <div class="field-label">{{ $note->user?->name ?? 'Unknown' }} &middot; {{ $note->created_at?->format('d M Y H:i') }}</div>
                    {!! $note->body !!}
                </div>
            @endforeach
        </div>
    @endif

    @if($report->status === \App\Models\PatientMedicalReport::STATUS_APPROVED)
        <div class="signature-section">
            <div class="signature-block">
                <div class="signature-line"></div>
                <div class="signature-label">Approved by {{ $report->approvedBy?->name ?? '—' }}</div>
                <div class="signature-label">{{ $report->approved_at?->format('d M Y H:i') }}</div>
            </div>
        </div>
    @endif

    <div class="footer">
        <span>Medical Report &middot; {{ $report->bill_ref }}</span>
        <span>Printed {{ now()->format('d M Y H:i') }}</span>
    </div>
</div>
</body>
</html>
