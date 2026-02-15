<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription - {{ $drugRequest->bill_ref }}</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 14px; margin: 0; padding: 20px; color: #333; line-height: 1.6; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .hospital-name { font-size: 24px; font-weight: bold; text-transform: uppercase; margin: 0; }
        .hospital-info { margin: 5px 0; font-size: 12px; }
        .doc-title { font-size: 18px; font-weight: bold; text-decoration: underline; margin: 15px 0; text-transform: uppercase; }
        .section { margin-bottom: 20px; }
        .section-title { font-weight: bold; border-bottom: 1px solid #ddd; margin-bottom: 10px; padding-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #666; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .info-item { margin-bottom: 5px; }
        .label { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #000; padding: 10px; text-align: left; }
        th { background: #f2f2f2; }
        .footer { margin-top: 50px; }
        .signature-area { display: flex; justify-content: space-between; margin-top: 50px; }
        .signature-box { border-top: 1px solid #000; width: 200px; text-align: center; padding-top: 5px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="background: #f8f9fa; padding: 10px; text-align: right; border-bottom: 1px solid #ddd; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Prescription</button>
    </div>

    <div class="header">
        <p class="hospital-name">{{ env('APP_NAME', 'Vital Care Hospital') }}</p>
        <p class="hospital-info">Address: 123 Healthcare Way, Medical City</p>
        <p class="hospital-info">Tel: 0800-VITAL-CARE | Email: pharmacy@vitalcare.com</p>
        <div class="doc-title">Drug Prescription</div>
    </div>

    <div class="section">
        <div class="section-title">Patient Information</div>
        <div class="info-grid">
            <div class="info-item"><span class="label">Patient Name:</span> {{ $drugRequest->patient->user->FullName() }}</div>
            <div class="info-item"><span class="label">Hospital No:</span> {{ $drugRequest->patient->hospital_no }}</div>
            <div class="info-item"><span class="label">Age/Sex:</span> {{ $drugRequest->patient->user->age ?? 'N/A' }} / {{ ucfirst($drugRequest->patient->user->gender ?? 'N/A') }}</div>
            <div class="info-item"><span class="label">Date:</span> {{ $drugRequest->created_at->format('d/m/Y H:i') }}</div>
            <div class="info-item"><span class="label">Reference:</span> {{ $drugRequest->bill_ref }}</div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Medication Details</div>
        <table>
            <thead>
                <tr>
                    <th width="40%">Drug / Generic Name</th>
                    <th width="10%">Qty</th>
                    <th width="50%">Dosage & Instructions</th>
                </tr>
            </thead>
            <tbody>
                @php 
                    $items = $siblings->count() > 0 ? $siblings : collect([$drugRequest]);
                @endphp
                @foreach($items as $item)
                <tr>
                    <td>
                        <strong>
                            @if($item->generic)
                                {{ $item->generic->name }}
                            @elseif($item->drug)
                                {{ $item->drug->name }}
                            @else
                                N/A
                            @endif
                        </strong>
                        @if($item->drug && $item->generic)
                            <br><small>Brand: {{ $item->drug->name }}</small>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $item->quantity }}</td>
                    <td>
                        <div><strong>Dosage:</strong> {{ $item->dosage }}</div>
                        <div><strong>Frequency:</strong> {{ $item->frequency }}</div>
                        <div><strong>Duration:</strong> {{ $item->duration }} {{ $item->duration_unit }}</div>
                        @if($item->notes)
                            <div style="margin-top: 5px; font-style: italic; font-size: 12px;">Notes: {{ $item->notes }}</div>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        <div class="signature-area">
            <div class="signature-box">
                Doctor's Signature & Stamp
                <br><br>
                <small>{{ $drugRequest->user->FullName() }}</small>
            </div>
            <div class="signature-box">
                Pharmacist's Signature & Stamp
                <br><br>
                <small>Dispensing Date: __________</small>
            </div>
        </div>
        <p style="text-align: center; margin-top: 50px; font-size: 10px; font-style: italic; color: #888;">
            * This is a computerized prescription. No manual signature required where stamps are provided. *
        </p>
    </div>
</body>
</html>
