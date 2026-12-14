<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sponsor Payment {{ $payment->id }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; margin: 0; padding: 30px; color: #222; }
        .sheet { max-width: 800px; margin: auto; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #222; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 4px; font-size: 22px; }
        .muted { color: #666; }
        .meta { text-align: right; }
        .meta h2 { margin: 0 0 6px; font-size: 18px; letter-spacing: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #eee; }
        th { background: #f2f2f2; border-bottom: 1px solid #ccc; font-size: 12px; text-transform: uppercase; }
        .text-end { text-align: right; }
        .total { font-size: 16px; font-weight: bold; }
        .no-print { margin-bottom: 16px; }
        @media print { body { padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print Receipt</button>
        <a href="{{ route('app.billing.sponsors') }}">Back to Sponsor Statements</a>
        <a href="{{ route('app.insurance.debtors') }}">Insurance Debtors</a>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1>{{ config('app.name', 'VITAL CARE EMR') }}</h1>
                <div class="muted">Sponsor Payment Receipt</div>
            </div>
            <div class="meta">
                <h2>RECEIPT</h2>
                <div><strong>SP-{{ str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT) }}</strong></div>
                <div>Received: {{ $payment->received_at?->format('d M Y') }}</div>
                <div>{{ $payment->is_capitation ? 'Capitation' : 'Fee for service' }}</div>
            </div>
        </div>

        <table>
            <tr><th style="width:35%">Sponsor</th><td>{{ $plan->name }}</td></tr>
            <tr><th>Amount Received</th><td class="total">₦{{ number_format($payment->amount, 2) }}</td></tr>
            <tr><th>Applied to Bills</th><td>₦{{ number_format($payment->allocated_amount, 2) }}</td></tr>
            <tr><th>Payment Method</th><td>{{ $payment->paymentMethod->name ?? '—' }}</td></tr>
            <tr><th>Cash Point</th><td>{{ $payment->cashPoint->name ?? '—' }}</td></tr>
            <tr><th>Reference</th><td>{{ $payment->reference ?: '—' }}</td></tr>
            @if($payment->invoice)
                <tr><th>Invoice</th><td>{{ $payment->invoice->number }}</td></tr>
            @endif
            <tr><th>Received By</th><td>{{ trim(($payment->receiver->firstname ?? '') . ' ' . ($payment->receiver->lastname ?? '')) ?: '—' }}</td></tr>
            @if($payment->notes)
                <tr><th>Notes</th><td>{{ $payment->notes }}</td></tr>
            @endif
        </table>

        @if($payment->allocations->isNotEmpty())
            <h4 style="margin-top:24px;">Bills settled</h4>
            <table>
                <thead>
                    <tr><th>Date</th><th>Patient</th><th>Service</th><th class="text-end">Amount</th></tr>
                </thead>
                <tbody>
                    @foreach($payment->allocations as $allocation)
                        <tr>
                            <td>{{ $allocation->billing?->created_at?->format('d M Y') }}</td>
                            <td>
                                {{ trim(($allocation->billing?->patient?->user->firstname ?? '') . ' ' . ($allocation->billing?->patient?->user->lastname ?? '')) ?: '—' }}
                                <small class="muted">({{ $allocation->billing?->patient?->hospital_no }})</small>
                            </td>
                            <td>{{ $allocation->billing?->service }}</td>
                            <td class="text-end">₦{{ number_format($allocation->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p class="muted" style="margin-top:24px;">
            Thank you. This receipt acknowledges payment received from {{ $plan->name }}.
        </p>
    </div>
    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 500);
        });
    </script>
</body>
</html>
