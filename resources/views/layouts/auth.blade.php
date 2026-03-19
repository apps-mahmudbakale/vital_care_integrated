<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) — {{ config('app.name') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/node-waves/node-waves.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
    <style>
        * { font-family: 'Inter', sans-serif; }
        html, body { height: 100%; margin: 0; }

        .auth-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Left panel */
        .auth-left {
            flex: 0 0 55%;
            background: linear-gradient(145deg, #1a3a5c 0%, #0d6efd 60%, #0dcaf0 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }
        .auth-left::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 320px; height: 320px;
            border-radius: 50%;
            background: rgba(255,255,255,0.07);
        }
        .auth-left::after {
            content: '';
            position: absolute;
            bottom: -100px; left: -60px;
            width: 400px; height: 400px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
        }
        .auth-left-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: #fff;
            max-width: 480px;
        }
        .auth-left-content .brand-logo {
            width: 72px; height: 72px;
            background: rgba(255,255,255,0.15);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1.5rem;
            backdrop-filter: blur(10px);
        }
        .auth-left-content h1 {
            font-size: 2rem; font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .auth-left-content p {
            font-size: 1rem; opacity: 0.85;
            line-height: 1.7;
        }
        .auth-features {
            margin-top: 2.5rem;
            display: flex; flex-direction: column; gap: 1rem;
            text-align: left;
        }
        .auth-feature-item {
            display: flex; align-items: center; gap: 0.75rem;
            background: rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            backdrop-filter: blur(6px);
        }
        .auth-feature-item i {
            font-size: 1.25rem; flex-shrink: 0;
        }
        .auth-feature-item span {
            font-size: 0.9rem; opacity: 0.9;
        }

        /* Right panel */
        .auth-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            padding: 2rem;
        }
        .auth-form-box {
            width: 100%;
            max-width: 420px;
        }
        .auth-form-box .form-control {
            padding: 0.65rem 1rem;
            border-radius: 10px;
            border: 1.5px solid #dee2e6;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .auth-form-box .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13,110,253,0.12);
        }
        .auth-form-box .btn-primary {
            padding: 0.7rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
        }
        .auth-form-box .input-group .form-control {
            border-right: none;
        }
        .auth-form-box .input-group-text {
            border-radius: 0 10px 10px 0;
            border: 1.5px solid #dee2e6;
            border-left: none;
            background: #fff;
            cursor: pointer;
        }
        .auth-form-box .input-group:focus-within .input-group-text {
            border-color: #0d6efd;
        }

        @media (max-width: 991px) {
            .auth-left { display: none; }
            .auth-right { background: #fff; }
        }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <!-- Left branding panel -->
    <div class="auth-left d-none d-lg-flex">
        <div class="auth-left-content">
            <div class="brand-logo">
                <i class="ti tabler-heart-rate-monitor" style="font-size:2rem; color:#fff;"></i>
            </div>
            <h1>{{ config('app.name', 'Vital Care') }}</h1>
            <p>A comprehensive electronic medical records system built for modern healthcare facilities.</p>

            <div class="auth-features">
                <div class="auth-feature-item">
                    <i class="ti tabler-users"></i>
                    <span>Complete patient management and medical history</span>
                </div>
                <div class="auth-feature-item">
                    <i class="ti tabler-flask"></i>
                    <span>Integrated laboratory and radiology workflows</span>
                </div>
                <div class="auth-feature-item">
                    <i class="ti tabler-receipt"></i>
                    <span>Billing, HMO management and financial reports</span>
                </div>
                <div class="auth-feature-item">
                    <i class="ti tabler-shield-check"></i>
                    <span>Role-based access control and audit trails</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right form panel -->
    <div class="auth-right">
        <div class="auth-form-box">
            <!-- Mobile logo -->
            <div class="d-flex d-lg-none align-items-center gap-2 mb-4">
                <div style="width:40px;height:40px;background:#0d6efd;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                    <i class="ti tabler-heart-rate-monitor" style="color:#fff;font-size:1.2rem;"></i>
                </div>
                <span class="fw-bold fs-5">{{ config('app.name') }}</span>
            </div>

            @yield('content')
        </div>
    </div>
</div>

<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/node-waves/node-waves.js') }}"></script>
<script>
    // Toggle password visibility
    document.querySelectorAll('.toggle-password').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const input = this.closest('.input-group').querySelector('input');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('tabler-eye-off', 'tabler-eye');
            } else {
                input.type = 'password';
                icon.classList.replace('tabler-eye', 'tabler-eye-off');
            }
        });
    });
</script>
@stack('scripts')
</body>
</html>
