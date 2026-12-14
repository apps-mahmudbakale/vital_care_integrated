@php
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    $twoDigits = function (int $n) use ($ones, $tens): string {
        if ($n < 20) return $ones[$n];
        return trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]);
    };

    $threeDigits = function (int $n) use ($twoDigits): string {
        $parts = [];
        if ($n >= 100) { $parts[] = $twoDigits(intdiv($n, 100)) . ' Hundred'; $n %= 100; }
        if ($n > 0) $parts[] = $twoDigits($n);
        return implode(' ', $parts);
    };

    $numberToWords = function (float $amount) use ($threeDigits): string {
        $naira = (int) floor($amount);
        $kobo = (int) round(($amount - $naira) * 100);

        $scales = [
            1000000000 => 'Billion', 1000000 => 'Million', 1000 => 'Thousand',
        ];

        $words = [];
        foreach ($scales as $value => $label) {
            if ($naira >= $value) {
                $words[] = $threeDigits(intdiv($naira, $value)) . ' ' . $label;
                $naira %= $value;
            }
        }
        if ($naira > 0 || empty($words)) {
            $words[] = $threeDigits($naira);
        }

        $result = implode(' ', $words) . ' Naira';
        if ($kobo > 0) {
            $result .= ' and ' . $twoDigits($kobo) . ' Kobo';
        }
        return $result . ' Only';
    };

    $patientName = trim(($billing->patient->user->firstname ?? '') . ' ' . ($billing->patient->user->lastname ?? ''));
    $cashierName = trim(($payment->user->firstname ?? '') . ' ' . ($payment->user->lastname ?? ''))
        ?: trim((auth()->user()->firstname ?? '') . ' ' . (auth()->user()->lastname ?? ''));
    $paidAt = $payment?->created_at ?? now();
    $logo = $settings->system_logo ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Payment Receipt</title>
    <style type="text/css">
        * {
            font-size: 13px;
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
        }

        td, th, tr, table, .bordered {
            border-top: 1px solid black;
            border-collapse: collapse;
            width: 100%
        }

        td.description, th.description {
            text-align: left;
        }

        td.price, th.price {
            text-align: right;
        }

        .centered {
            text-align: center;
            align-content: center;
        }

        .small {
            font-size: x-small;
        }

        .ticket {
            width: 70mm;
            max-width: 70mm;
        }

        img {
            max-width: inherit;
            width: inherit;
        }

        @media print {
            .hidden-print, .hidden-print * {
                display: none !important;
            }
        }
    </style>
</head>
<body>
<div class="ticket">
    <p style="text-align: center">
        @if($logo)
            <img src="{{ asset($logo) }}" style="width:60%;margin:0 auto" alt="Logo">
        @endif
    </p>
    <div class="centered">
        <div>{{ $settings->system_name }}<br>
            {{ $settings->system_address }}<br>
            {{ $settings->system_phone }}
        </div>
    </div>
    <br>
    <strong class="centered">PAYMENT RECEIPT</strong>
    <br>
    <table>
        <thead>
        <tr>
            <th class="description">Description</th>
            <th class="price">₦</th>
        </tr>
        </thead>
        <tbody>
        @foreach($items as $item)
        <tr>
            <td class="description">{{ $item->service }}</td>
            <td class="price">{{ number_format((float) ($item->payable_amount ?? $item->amount), 2) }}</td>
        </tr>
        @endforeach
        <tr>
            <td class="price" colspan="2"><em>{{ $numberToWords((float) $amount) }}</em></td>
        </tr>
        <tr><td colspan="2">&nbsp;</td></tr>
        </tbody>
    </table>
    <div class="centered- bordered-">Received From:<br> {{ $patientName ?: 'Unknown Patient' }}</div>
    <br>
    <div class="centered-">Date:<br> {{ $paidAt->format('d M Y H:i') }}</div>
    <br>
    @if($payment)
    <div class="centered-">Amount Paid: ₦{{ number_format((float) $payment->paying_amount, 2) }}@if($payment->paymentMethod || $payment->payment_method) ({{ $payment->paymentMethod->name ?? $payment->payment_method }})@endif</div>
    <br>
    @endif
    <p class="centered small">Cashier: {{ $cashierName ?: '—' }}</p>
    <p class="centered small">&copy; {{ date('Y') }} - {{ $settings->system_name }}</p>
</div>
<button id="btnPrint" class="hidden-print">Print</button>
<script type="text/javascript">
    window.addEventListener('load', function () {
        // Give the browser a moment to finish layout/paint before printing,
        // otherwise the print dialog can capture a blank page.
        setTimeout(function () { window.print(); }, 500);
    });
    document.querySelector("#btnPrint").addEventListener("click", function () {
        window.print();
    });
</script>
</body>
</html>
