<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="layout-navbar-fixed layout-menu-fixed layout-compact"
      dir="ltr" data-skin="default"
      data-assets-path="{{ asset('assets') }}/"
      data-template="vertical-menu-template"
      data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>@yield('title', 'Patient Portal') — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon/favicon.png') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/node-waves/node-waves.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.css') }}" />
    @stack('css')
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/template-customizer.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <!-- Sidebar -->
        <aside id="layout-menu" class="layout-menu menu-vertical menu">
            <div class="app-brand demo">
                <a href="{{ route('patient.dashboard') }}" class="app-brand-link">
                    <span class="app-brand-logo demo">
                        <img src="{{ asset('logo.png') }}" alt="{{ config('app.name') }}" style="max-width:170px;max-height:70px;object-fit:contain;">
                    </span>
                </a>
                <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
                    <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
                    <i class="icon-base ti tabler-x d-block d-xl-none"></i>
                </a>
            </div>
            <div class="menu-inner-shadow"></div>
            <ul class="menu-inner py-1">
                <li class="menu-item {{ request()->is('patient/dashboard*') ? 'active' : '' }}">
                    <a href="{{ route('patient.dashboard') }}" class="menu-link">
                        <i class="icon-base ti tabler-home icon-22px me-3"></i>
                        <div>My Dashboard</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('patient/appointments*') ? 'active' : '' }}">
                    <a href="{{ route('patient.appointments') }}" class="menu-link">
                        <i class="icon-base ti tabler-calendar icon-22px me-3"></i>
                        <div>My Appointments</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('patient/lab-results*') ? 'active' : '' }}">
                    <a href="{{ route('patient.lab-results') }}" class="menu-link">
                        <i class="icon-base ti tabler-flask icon-22px me-3"></i>
                        <div>Lab Results</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('patient/billing*') ? 'active' : '' }}">
                    <a href="{{ route('patient.billing') }}" class="menu-link">
                        <i class="icon-base ti tabler-receipt icon-22px me-3"></i>
                        <div>My Bills</div>
                    </a>
                </li>
                @if(app(\App\Settings\SystemSettings::class)->show_video_call)
                <li class="menu-item {{ request()->is('patient/consultations*') ? 'active' : '' }}">
                    <a href="{{ route('patient.consultations') }}" class="menu-link">
                        <i class="icon-base ti tabler-video icon-22px me-3"></i>
                        <div>Online Consultations</div>
                    </a>
                </li>
                @endif
            </ul>
        </aside>

        <div class="layout-page">
            <!-- Navbar -->
            <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
                <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                    <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                        <i class="icon-base ti tabler-menu-2 icon-22px"></i>
                    </a>
                </div>
                <div class="navbar-nav-right d-flex align-items-center ms-auto" id="navbar-collapse">
                    <ul class="navbar-nav flex-row align-items-center ms-auto">
                        <li class="nav-item navbar-dropdown dropdown-user dropdown">
                            <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <div class="avatar avatar-online">
                                    <span class="avatar-initial rounded-circle bg-label-primary">
                                        {{ strtoupper(substr(auth()->user()->firstname, 0, 1)) }}
                                    </span>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <div class="dropdown-item">
                                        <div class="d-flex">
                                            <div class="flex-grow-1">
                                                <span class="fw-semibold d-block">{{ auth()->user()->firstname }} {{ auth()->user()->lastname }}</span>
                                                <small class="text-muted">Patient</small>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                                <li><div class="dropdown-divider"></div></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="icon-base ti tabler-logout me-2 icon-22px"></i>
                                        <span>Log Out</span>
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y">
                    @yield('content')
                </div>
                @include('layouts.partials.footer')
                <div class="content-backdrop fade"></div>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
</div>

<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script>window.jQuery = window.$ = jQuery;</script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/node-waves/node-waves.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>
<script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>
<script src="{{ asset('assets/js/main.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(session('success'))
        Swal.fire({ icon: 'success', title: 'Success!', text: "{{ session('success') }}", customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
    @endif
    @if(session('error'))
        Swal.fire({ icon: 'error', title: 'Error!', text: "{{ session('error') }}", customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
    @endif
});
</script>
@stack('scripts')
</body>
</html>
