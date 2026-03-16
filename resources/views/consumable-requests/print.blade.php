<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Consumable Request #{{ $consumableRequest->bill_ref }}</title>
    <style>
        body { font-family: sans-serif; font-size: 14px; line-height: 1.5; }
        .header { text-align: center; margin-bottom: 30px; }
        .logo { max-height: 60px; margin-bottom: 10px; }
        .meta { margin-bottom: 20px; border-bottom: 1px solid #ccc; padding-bottom: 10px; }
        .row { display: flex; justify-content: space-between; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .table th { background-color: #f5f5f5; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 12px; text-align: center; border-top: 1px solid #ccc; padding-top: 10px; }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h2>{{ config('app.name') }}</h2>
        <h3>Medical Consumables Request</h3>
    </div>

    <div class="meta">
        <div class="row">
            <div>
                <strong>Patient:</strong> {{ $consumableRequest->patient->user->FullName() }}<br>
                <strong>Card Number:</strong> {{ $consumableRequest->patient->card_number }}
            </div>
            <div style="text-align: right;">
                <strong>Ref:</strong> #{{ $consumableRequest->bill_ref }}<br>
                <strong>Date:</strong> {{ $consumableRequest->created_at->format('d M Y, h:i A') }}
            </div>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Category</th>
                <th style="width: 100px;">Quantity</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            <tr>
                <td>{{ $item->consumable->name }}</td>
                <td>{{ $item->consumable->category->name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ ucfirst($item->status) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 40px;">
        <div class="row">
            <div>
                <strong>Requested By:</strong><br>
                {{ $consumableRequest->user->FullName() }}
            </div>
            <div style="text-align: right;">
                <strong>Authorized Signature:</strong><br>
                _______________________
            </div>
        </div>
    </div>

    <div class="footer">
        Generated on {{ now()->format('d M Y H:i') }}
    </div>
</body>
</html>
