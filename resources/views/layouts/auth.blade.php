<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) — {{ config('app.name') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon/favicon.png') }}" />

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

    <!-- Vendor CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/node-waves/node-waves.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}" />

    <style>
        * { font-family: 'Inter', sans-serif; }
        html, body { height: 100%; margin: 0; }

        .auth-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* LEFT PANEL */
        .auth-left {
            flex: 0 0 55%;
            position: relative;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 3rem;

            /* BASE GRADIENT */
            background: linear-gradient(
                145deg,
                #1a3a5c,
                #0d6efd,
                #0dcaf0
            );
        }

        /* PARTICLES (middle layer) */
        #tsparticles-auth {
            position: absolute;
            inset: 0;
            z-index: 1;
        }

        /* SOFT OVERLAY (for readability) */
        .auth-left::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 2;
            background: rgba(0, 0, 0, 0.25);
        }

        /* CONTENT (top layer) */
        .auth-left-content {
            position: relative;
            z-index: 3;
            text-align: center;
            color: #fff;
            max-width: 480px;
        }

        .brand-logo {
            width: 72px;
            height: 72px;
            background: rgba(255,255,255,0.15);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            backdrop-filter: blur(10px);
        }

        .auth-feature-item {
            display: flex;
            gap: 10px;
            padding: 10px;
            border-radius: 10px;
            background: rgba(255,255,255,0.08);
            margin-bottom: 10px;
        }

        /* RIGHT PANEL */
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

        @media (max-width: 991px) {
            .auth-left { display: none; }
            .auth-right { background: #fff; }
        }
    </style>
</head>

<body>

<div class="auth-wrapper">

    <!-- LEFT -->
    <iframe src="{{asset('dist/index.html')}}" frameborder="0" style="flex: 0 0 55%; width: 55%; height: 100vh; border: none;"></iframe>

    <!-- RIGHT -->
    <div class="auth-right">
        <div class="auth-form-box">
            @yield('content')
        </div>
    </div>

</div>

<!-- JS -->
<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>

<!-- tsParticles -->
<script src="https://cdn.jsdelivr.net/npm/tsparticles@3/tsparticles.bundle.min.js"></script>

<!-- INIT -->
<script>
window.onload = function () {

    console.log("Initializing tsParticles...");

    tsParticles.load("tsparticles-auth", {
        background: { color: "transparent" },

        particles: {
            number: {
                value: 60,
                density: { enable: true, area: 800 }
            },

            color: { value: "#ffffff" },

            links: {
                enable: true,
                distance: 140,
                color: "#ffffff",
                opacity: 0.4
            },

            move: {
                enable: true,
                speed: 1.5
            },

            opacity: {
                value: 0.6,
                random: true
            },

            size: {
                value: { min: 1, max: 3 }
            }
        },

        interactivity: {
            events: {
                onHover: {
                    enable: true,
                    mode: "grab"
                },
                onClick: {
                    enable: true,
                    mode: "push"
                }
            },

            modes: {
                grab: {
                    distance: 140,
                    links: { opacity: 0.6 }
                },
                push: {
                    quantity: 4
                }
            }
        },

        detectRetina: true
    });

};
</script>

@stack('scripts')

</body>
</html>