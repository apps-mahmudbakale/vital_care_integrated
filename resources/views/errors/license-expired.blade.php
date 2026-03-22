<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>License Expired — Nova Venus Core</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon/favicon.png') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}"/>
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #f5f5f9; }
        .expired-card { max-width: 560px; width: 100%; padding: 2.5rem; background: #fff; border-radius: 1rem; box-shadow: 0 8px 32px rgba(0,0,0,0.10); text-align: center; }
        .expired-icon { font-size: 4rem; color: #ff3e1d; }
        .divider { border-top: 1px solid #e0e0e0; margin: 1.5rem 0; }
        .action-btn { display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; text-decoration: none; transition: all 0.2s; }
        .btn-renew { background: #696cff; color: #fff; }
        .btn-renew:hover { background: #5558e3; color: #fff; }
        .btn-backup { background: #f5f5f9; color: #333; border: 1px solid #ddd; }
        .btn-backup:hover { background: #e8e8f0; color: #333; }
        .warning-badge { display: inline-block; background: #fff3cd; color: #856404; border: 1px solid #ffc107; border-radius: 0.4rem; padding: 0.3rem 0.8rem; font-size: 0.85rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="expired-card">
        <div class="expired-icon mb-3">
            <span class="iconify" data-icon="tabler:license-off"></span>
        </div>

        <div class="warning-badge">
            <span class="iconify me-1" data-icon="tabler:alert-triangle"></span>
            Software License Expired
        </div>

        <h3 class="mb-2">Access Restricted</h3>
        <p class="text-muted mb-1">Your Nova Venus Core license has expired.</p>
        <p class="text-muted small mb-0">All features are locked. You may only renew your license or export a data backup.</p>

        <div class="divider"></div>

        <p class="text-muted small mb-3">
            To renew: generate a new key via terminal on the server, then paste it below.
        </p>

        <code class="d-block bg-light rounded p-2 mb-4 text-start small">
            php artisan license:generate --days=365 --notes="Your Hospital Name"
        </code>

        <div class="d-flex flex-column gap-3">
            @auth
                @role('super-admin')
                <a href="{{ route('app.license.index') }}" class="action-btn btn-renew">
                    <span class="iconify" data-icon="tabler:key"></span>
                    Renew License
                </a>
                @endrole
            @endauth

            @auth
                <a href="{{ route('app.backup.download') }}" class="action-btn btn-backup">
                    <span class="iconify" data-icon="tabler:database-export"></span>
                    Download Data Backup
                </a>
            @endauth

            @guest
                <a href="{{ route('login') }}" class="action-btn btn-renew">
                    <span class="iconify" data-icon="tabler:login"></span>
                    Sign In to Renew
                </a>
            @endguest
        </div>

        <div class="divider"></div>
        <p class="text-muted" style="font-size: 0.75rem;">Nova Venus Core &mdash; Contact your system administrator for support.</p>
    </div>
    <script src="{{ asset('assets/vendor/libs/iconify/iconify.min.js') }}"></script>
</body>
</html>
