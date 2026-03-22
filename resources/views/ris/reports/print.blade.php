<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>RIS Report - {{ $risReport->order->order_ref }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            line-height: 1.6;
        }
        .header {
            border-bottom: 2px solid #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        .facility-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .order-ref {
            font-size: 12px;
            color: #666;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-weight: bold;
            background-color: #f0f0f0;
            padding: 8px;
            margin-bottom: 10px;
            border-left: 4px solid #333;
        }
        .field {
            margin-bottom: 10px;
        }
        .field-label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .field-value {
            display: inline-block;
        }
        .findings {
            border: 1px solid #ddd;
            padding: 15px;
            background-color: #fafafa;
            margin-top: 10px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .footer {
            margin-top: 30px;
            border-top: 1px solid #ddd;
            padding-top: 15px;
            font-size: 12px;
            color: #666;
        }
        .approval-section {
            margin-top: 20px;
            padding: 15px;
            background-color: #e8f5e9;
            border: 1px solid #4caf50;
        }
        @media print {
            body {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="facility-name">{{ config('app.name', 'Healthcare Facility') }}</div>
        <div class="order-ref">RIS Report - {{ $risReport->order->order_ref }}</div>
    </div>

    <div class="section">
        <div class="section-title">Subject Information</div>
        <div class="field">
            <span class="field-label">Name:</span>
            <span class="field-value">{{ $risReport->order->subject_name }}</span>
        </div>
        <div class="field">
            <span class="field-label">Date of Birth:</span>
            <span class="field-value">{{ $risReport->order->subject_dob?->format('M d, Y') ?? 'N/A' }}</span>
        </div>
        <div class="field">
            <span class="field-label">Sex:</span>
            <span class="field-value">{{ $risReport->order->subject_sex ?? 'N/A' }}</span>
        </div>
        <div class="field">
            <span class="field-label">Phone:</span>
            <span class="field-value">{{ $risReport->order->subject_phone ?? 'N/A' }}</span>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Study Information</div>
        <div class="field">
            <span class="field-label">Modality:</span>
            <span class="field-value">{{ $risReport->order->test->category->name }}</span>
        </div>
        <div class="field">
            <span class="field-label">Test:</span>
            <span class="field-value">{{ $risReport->order->test->name }}</span>
        </div>
        <div class="field">
            <span class="field-label">Date:</span>
            <span class="field-value">{{ $risReport->order->created_at->format('M d, Y H:i') }}</span>
        </div>
        @if($risReport->order->clinical_indication)
            <div class="field">
                <span class="field-label">Clinical Indication:</span>
                <span class="field-value">{{ $risReport->order->clinical_indication }}</span>
            </div>
        @endif
    </div>

    <div class="section">
        <div class="section-title">Findings</div>
        <div class="findings">{{ $risReport->findings }}</div>
    </div>

    <div class="section">
        <div class="section-title">Radiologist Information</div>
        <div class="field">
            <span class="field-label">Radiologist:</span>
            <span class="field-value">{{ $risReport->radiologistProfile->user->firstname }} {{ $risReport->radiologistProfile->user->lastname }}</span>
        </div>
    </div>

    <div class="approval-section">
        <div class="field">
            <span class="field-label">Approved By:</span>
            <span class="field-value">{{ $risReport->approvedBy->firstname }} {{ $risReport->approvedBy->lastname }}</span>
        </div>
        <div class="field">
            <span class="field-label">Approval Date:</span>
            <span class="field-value">{{ $risReport->approved_at->format('M d, Y H:i') }}</span>
        </div>
    </div>

    <div class="footer">
        <p>This is an official radiology report. Printed on {{ now()->format('M d, Y H:i') }}</p>
    </div>
</body>
</html>
