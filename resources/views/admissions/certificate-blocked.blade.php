<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Blocked</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f6f7; margin: 0; padding: 48px 16px; color: #333; }
        .sheet { max-width: 560px; margin: auto; background: #fff; border: 1px solid #e3e3e3; border-top: 4px solid #c0392b; padding: 32px; text-align: center; }
        h1 { font-size: 18px; margin: 0 0 10px; color: #c0392b; }
        p { margin: 6px 0; line-height: 1.5; }
        .meta { color: #777; font-size: 12px; margin-top: 18px; }
        a { display: inline-block; margin-top: 22px; padding: 9px 18px; background: #0D9394; color: #fff; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="sheet">
        <h1>Discharge Certificate Unavailable</h1>
        <p>{{ $message }}</p>
        <p>Settle the balance or record a discharge waiver, then try again.</p>
        <p class="meta">
            {{ $admission->patient->user->FullName() }} · {{ $admission->patient->hospital_no }} · {{ $admission->admission_no }}
        </p>
        <a href="{{ route('app.admissions.show', $admission) }}">Back to admission</a>
    </div>
</body>
</html>
