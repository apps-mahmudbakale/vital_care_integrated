<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; margin: 0; padding: 30px; color: #222; }
        .sheet { max-width: 850px; margin: auto; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #222; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 4px; font-size: 22px; }
        .header .muted { color: #666; }
        .meta { text-align: right; }
        .meta h2 { margin: 0 0 6px; font-size: 18px; letter-spacing: 2px; }
        .meta div { margin-bottom: 2px; }
        .parties { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .parties h4 { margin: 0 0 6px; font-size: 13px; text-transform: uppercase; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 6px; }
        th { background: #f2f2f2; border-bottom: 1px solid #ccc; font-size: 12px; text-transform: uppercase; }
        td { border-bottom: 1px solid #eee; }
        .text-end { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid #222; border-bottom: none; }
        .footer { margin-top: 30px; font-size: 11px; color: #777; }
        .no-print { margin-bottom: 16px; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print Invoice</button>
        <a href="{{ route('app.billing.sponsors') }}">Back to Sponsor Statements</a>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1>{{ config('app.name', 'VITAL CARE EMR') }}</h1>
                <div class="muted">Healthcare Provider Statement</div>
            </div>
            <div class="meta">
                <h2>INVOICE</h2>
                <div><strong>{{ $invoice->number }}</strong></div>
                <div>Date: {{ $invoice->invoice_date?->format('d M Y') }}</div>
                <div>
                    Period:
                    {{ $invoice->period_start?->format('d M Y') ?? '—' }}
                    to
                    {{ $invoice->period_end?->format('d M Y') ?? '—' }}
                </div>
                <div>Status: {{ ucfirst($invoice->status) }}</div>
            </div>
        </div>

        <div class="parties">
            <div>
                <h4>Bill To</h4>
                <div><strong>{{ $invoice->plan->name ?? 'Unknown Plan' }}</strong></div>
                @if($invoice->plan?->code)
                    <div class="muted">Plan Code: {{ $invoice->plan->code }}</div>
                @endif
            </div>
            <div class="text-end">
                <h4>Issued By</h4>
                <div>{{ $invoice->issuer->firstname ?? '' }} {{ $invoice->issuer->lastname ?? '' }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Service</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->lines as $index => $line)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $line->billing->created_at?->format('d M Y') }}</td>
                    <td>
                        @if($line->billing->patient)
                            {{ $line->billing->patient->user->firstname ?? '' }} {{ $line->billing->patient->user->lastname ?? '' }}
                            <small class="muted">({{ $line->billing->patient->hospital_no }})</small>
                        @else
                            Unknown
                        @endif
                    </td>
                    <td>{{ $line->billing->service }}</td>
                    <td class="text-end">₦ {{ number_format($line->amount, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center">No lines on this invoice.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end">Total Covered</td>
                    <td class="text-end">₦ {{ number_format($invoice->total, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer">
            This statement lists charges covered by {{ $invoice->plan->name ?? 'the sponsor plan' }} for the stated period.
        </div>
    </div>
</body>
</html>
