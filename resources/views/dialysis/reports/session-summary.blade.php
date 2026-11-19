<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dialysis Session Summary - {{ $session->session_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #222; margin: 0; padding: 24px; }
        .sheet { max-width: 820px; margin: auto; border: 1px solid #ccc; padding: 32px 36px; }
        .header { text-align: center; border-bottom: 2px solid #0D9394; padding-bottom: 14px; margin-bottom: 22px; }
        .header img { max-height: 70px; margin-bottom: 8px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; letter-spacing: 1px; }
        .header p { margin: 2px 0; color: #555; }
        .title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 3px; text-transform: uppercase; margin: 18px 0 22px; }
        h3 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #0D9394; border-bottom: 1px solid #ddd; padding-bottom: 4px; margin: 20px 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        td { border-bottom: 1px dotted #ddd; padding: 4px 2px; vertical-align: top; }
        td.item { width: 38%; color: #555; }
        td.value { font-weight: 600; }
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
    <div class="actions no-print">
        <button onclick="window.print()">Print Summary</button>
        <a href="{{ route('app.dialysis.reports.export', $session) }}">Download Excel</a>
        <a href="{{ route('app.dialysis.show', $session) }}" class="secondary">Back to session</a>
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

        <div class="title">Dialysis Session Summary</div>

        @foreach($rows->groupBy('section') as $section => $items)
        <h3>{{ $section }}</h3>
        <table>
            <tbody>
                @foreach($items as $item)
                <tr>
                    <td class="item">{{ $item['item'] }}</td>
                    <td class="value">{{ $item['value'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endforeach

        <div class="footer">Generated from the EMR on {{ now()->format('d M Y, H:i') }}.</div>
    </div>
</body>
</html>
