<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancelled Bill {{ $billing->bill_ref }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #222; margin: 0; padding: 24px; }
        .sheet { max-width: 820px; margin: auto; border: 1px solid #ccc; padding: 32px 36px; }
        .header { text-align: center; border-bottom: 2px solid #0D9394; padding-bottom: 14px; margin-bottom: 22px; }
        .header img { max-height: 70px; margin-bottom: 8px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; letter-spacing: 1px; }
        .header p { margin: 2px 0; color: #555; }
        .title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 3px; text-transform: uppercase; margin: 18px 0 22px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta td { padding: 4px 2px; vertical-align: top; }
        .meta td.label { width: 34%; color: #555; }
        table.lines { width: 100%; border-collapse: collapse; }
        table.lines th, table.lines td { border-bottom: 1px solid #ddd; padding: 6px 4px; text-align: left; }
        table.lines th { background: #f3f4f6; text-transform: uppercase; font-size: 10px; letter-spacing: 1px; }
        table.lines td.amount, table.lines th.amount { text-align: right; }
        .total { margin-top: 12px; text-align: right; }
        .notice { margin-top: 18px; border: 1px solid #f5c2c7; background: #f8d7da; color: #842029; padding: 10px 12px; border-radius: 4px; }
        .footer { text-align: center; margin-top: 28px; font-size: 10px; color: #888; font-style: italic; }
        .actions { text-align: center; margin: 18px 0; }
        .actions button, .actions a { padding: 8px 18px; border: 0; background: #0D9394; color: #fff; border-radius: 4px; cursor: pointer; font-size: 13px; text-decoration: none; }
        .actions a.secondary { background: #6c757d; margin-left: 10px; }
        @media print {
            body { padding: 0; }
            .sheet { border: none; max-width: none; padding: 0 8mm; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    @php
        $patientName = trim((optional(optional($patient)->user)->firstname ?? '').' '.(optional(optional($patient)->user)->lastname ?? ''));
        $paymentTotal = (float) $billing->payments->sum('paying_amount');
    @endphp

    <div class="actions no-print">
        <button onclick="window.print()">Print</button>
        <a href="{{ route('app.reports.billing.cancelled') }}" class="secondary">Back to cancelled bills</a>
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

        <div class="title">Cancelled Bill</div>

        <table class="meta">
            <tr><td class="label">Bill Ref</td><td>{{ $billing->bill_ref }}</td></tr>
            <tr><td class="label">Patient</td><td>{{ $patientName ?: '—' }}{{ optional($patient)->hospital_no ? ' ('.$patient->hospital_no.')' : '' }}</td></tr>
            <tr><td class="label">Service</td><td>{{ $billing->service }}</td></tr>
            <tr><td class="label">Plan</td><td>{{ optional($billing->plan)->name ?? 'Self pay' }}</td></tr>
            <tr><td class="label">Created</td><td>{{ optional($billing->created_at)->format('d M Y, H:i') }}</td></tr>
            <tr><td class="label">Cancelled</td><td>{{ optional($billing->updated_at)->format('d M Y, H:i') }}</td></tr>
            <tr><td class="label">Amount</td><td>₦{{ number_format((float) $billing->amount, 2) }}</td></tr>
            <tr><td class="label">Payable</td><td>₦{{ number_format((float) ($billing->payable_amount ?? $billing->amount), 2) }}</td></tr>
            <tr><td class="label">Written Off</td><td>₦{{ number_format((float) $billing->written_off_amount, 2) }}</td></tr>
        </table>

        <table class="lines">
            <thead>
                <tr><th>Date</th><th>Method</th><th>Cash Point</th><th class="amount">Amount</th></tr>
            </thead>
            <tbody>
                @forelse($billing->payments as $payment)
                <tr>
                    <td>{{ optional($payment->created_at)->format('d M Y, H:i') }}</td>
                    <td>{{ $payment->payment_method ?: 'Unknown' }}</td>
                    <td>{{ optional($payment->cashPoint)->name ?? '—' }}</td>
                    <td class="amount">₦{{ number_format((float) $payment->paying_amount, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:#777;">No payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="total"><strong>Payments Total: ₦{{ number_format($paymentTotal, 2) }}</strong></div>

        <div class="notice">
            <strong>Cancellation Reason:</strong> {{ $billing->cancelled_reason ?: 'No reason recorded.' }}
        </div>

        <div class="footer">Generated from the EMR on {{ now()->format('d M Y, H:i') }}.</div>
    </div>
</body>
</html>
