<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>RIS Report - {{ $risReport->order->order_ref }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; font-size: 13px; color: #222; background: #fff; }
        .page { max-width: 800px; margin: 0 auto; padding: 30px; }

        /* Header */
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #0D9394; padding-bottom: 16px; margin-bottom: 20px; }
        .header-left { display: flex; align-items: center; gap: 16px; }
        .header-logo img { max-height: 70px; max-width: 160px; object-fit: contain; }
        .header-info .facility-name { font-size: 18px; font-weight: bold; color: #0D9394; }
        .header-info .facility-sub { font-size: 11px; color: #666; margin-top: 2px; }
        .header-right { text-align: right; }
        .header-right .report-title { font-size: 15px; font-weight: bold; color: #0D9394; }
        .header-right .order-ref { font-size: 11px; color: #888; margin-top: 3px; }

        /* Status badge */
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; margin-top: 5px; }
        .status-approved { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .status-pending  { background: #fff8e1; color: #f57f17; border: 1px solid #ffe082; }

        /* Sections */
        .section { margin-bottom: 18px; }
        .section-title { font-weight: bold; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #0D9394; background: #f0fafa; padding: 6px 10px; border-left: 4px solid #0D9394; margin-bottom: 10px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 20px; }
        .field { margin-bottom: 6px; }
        .field-label { font-weight: bold; color: #555; font-size: 11px; display: block; margin-bottom: 1px; }
        .field-value { font-size: 13px; }

        /* Findings */
        .findings-box { border: 1px solid #ddd; border-radius: 4px; padding: 14px; background: #fafafa; white-space: pre-wrap; word-wrap: break-word; line-height: 1.7; font-size: 13px; }

        /* Approval */
        .approval-box { background: #e8f5e9; border: 1px solid #a5d6a7; border-radius: 4px; padding: 12px 16px; }
        .approval-box .grid-2 .field-label { color: #2e7d32; }
        .pending-box { background: #fff8e1; border: 1px solid #ffe082; border-radius: 4px; padding: 12px 16px; color: #f57f17; font-style: italic; }

        /* Signature line */
        .signature-section { margin-top: 30px; display: flex; justify-content: flex-end; }
        .signature-block { text-align: center; min-width: 200px; }
        .signature-line { border-top: 1px solid #333; margin-bottom: 4px; }
        .signature-label { font-size: 11px; color: #555; }

        /* Footer */
        .footer { margin-top: 24px; border-top: 1px solid #ddd; padding-top: 10px; font-size: 10px; color: #999; display: flex; justify-content: space-between; }

        @media print {
            body { margin: 0; }
            .page { padding: 15px; }
            @page { margin: 1cm; }
        }
    </style>
</head>
<body>
@php
    $settings = app(\App\Settings\SystemSettings::class);
    $printLogo = $settings->ris_logo ?? $settings->system_logo;
@endphp
<div class="page">

    {{-- Header --}}
    <div class="header">
        <div class="header-left">
            @if($printLogo)
            <div class="header-logo">
                <img src="{{ asset($printLogo) }}" alt="Logo">
            </div>
            @endif
            <div class="header-info">
                <div class="facility-name">{{ $settings->system_name }}</div>
                @if($settings->system_address)
                <div class="facility-sub">{{ $settings->system_address }}</div>
                @endif
                @if($settings->system_phone)
                <div class="facility-sub">Tel: {{ $settings->system_phone }}</div>
                @endif
            </div>
        </div>
        <div class="header-right">
            <div class="report-title">Radiology Report</div>
            <div class="order-ref">Ref: {{ $risReport->order->order_ref }}</div>
            <div class="order-ref">Date: {{ $risReport->created_at->format('d M Y') }}</div>
            @if($risReport->is_approved)
                <span class="status-badge status-approved">✓ Approved</span>
            @else
                <span class="status-badge status-pending">⏳ Pending Approval</span>
            @endif
        </div>
    </div>

    {{-- Subject Information --}}
    <div class="section">
        <div class="section-title">Patient / Subject Information</div>
        <div class="grid-2">
            <div class="field"><span class="field-label">Name</span><span class="field-value">{{ $risReport->order->subject_name }}</span></div>
            <div class="field"><span class="field-label">Date of Birth</span><span class="field-value">{{ $risReport->order->subject_dob?->format('d M Y') ?? 'N/A' }}</span></div>
            <div class="field"><span class="field-label">Sex</span><span class="field-value">{{ $risReport->order->subject_sex ?? 'N/A' }}</span></div>
            <div class="field"><span class="field-label">Phone</span><span class="field-value">{{ $risReport->order->subject_phone ?? 'N/A' }}</span></div>
        </div>
    </div>

    {{-- Study Information --}}
    <div class="section">
        <div class="section-title">Study Information</div>
        <div class="grid-2">
            <div class="field"><span class="field-label">Modality</span><span class="field-value">{{ $risReport->order->category?->name ?? $risReport->order->test?->category?->name ?? 'N/A' }}</span></div>
            <div class="field"><span class="field-label">Study / Examination</span><span class="field-value">{{ $risReport->order->test?->name ?? 'N/A' }}</span></div>
            <div class="field"><span class="field-label">Study Date</span><span class="field-value">{{ $risReport->order->created_at->format('d M Y H:i') }}</span></div>
            <div class="field"><span class="field-label">Priority</span><span class="field-value">{{ $risReport->order->priority ?? 'N/A' }}</span></div>
            @if($risReport->order->referring_clinician)
            <div class="field"><span class="field-label">Referring Clinician</span><span class="field-value">{{ $risReport->order->referring_clinician }}</span></div>
            @endif
            @if($risReport->order->referring_facility)
            <div class="field"><span class="field-label">Referring Facility</span><span class="field-value">{{ $risReport->order->referring_facility }}</span></div>
            @endif
        </div>
        @if($risReport->order->clinical_indication)
        <div class="field" style="margin-top:8px">
            <span class="field-label">Clinical Indication</span>
            <span class="field-value">{{ $risReport->order->clinical_indication }}</span>
        </div>
        @endif
    </div>

    {{-- Findings --}}
    <div class="section">
        <div class="section-title">Findings</div>
        <div class="findings-box">{!! $risReport->findings !!}</div>
    </div>

    {{-- Approval --}}
    <div class="section">
        <div class="section-title">Verification</div>
        @if($risReport->is_approved && $risReport->approvedBy)
        <div class="approval-box">
            <div class="grid-2">
                <div class="field"><span class="field-label">Approved By</span><span class="field-value">{{ $risReport->approvedBy->firstname }} {{ $risReport->approvedBy->lastname }}</span></div>
                <div class="field"><span class="field-label">Approval Date</span><span class="field-value">{{ $risReport->approved_at->format('d M Y, H:i') }}</span></div>
            </div>
        </div>
        @else
        <div class="pending-box">This report is pending approval and should not be used for clinical decisions.</div>
        @endif
    </div>

    {{-- Signature --}}
    <div class="signature-section">
        <div class="signature-block">
            <div style="height:40px;"></div>
            <div class="signature-line"></div>
            <div class="field-value" style="font-weight:bold;">{{ $risReport->radiologistProfile->user->firstname }} {{ $risReport->radiologistProfile->user->lastname }}</div>
            @if($risReport->radiologistProfile->specialization)
            <div class="signature-label">{{ $risReport->radiologistProfile->specialization }}</div>
            @endif
            <div class="signature-label">Reporting Radiologist</div>
        </div>
    </div>

    {{-- Footer --}}
    <div class="footer">
        <span>{{ $settings->system_name }} &mdash; Confidential Medical Report</span>
        <span>Printed: {{ now()->format('d M Y, H:i') }}</span>
    </div>

</div>

<script>window.onload = function() { window.print(); }</script>
</body>
</html>
