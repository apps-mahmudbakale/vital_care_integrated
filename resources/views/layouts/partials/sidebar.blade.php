<aside id="layout-menu" class="layout-menu menu-vertical menu">
    @inject('settings', 'App\Settings\SystemSettings')
    @php $settings = \App\Services\BranchSettingsService::resolve(session('active_branch_id')); @endphp

    <div class="app-brand demo">
        <a href="{{ route('app.dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <span class="text-primary">
                    <img src="{{asset('logo.png')}}" alt="Nova Venus Core" style="max-width: 170px; max-height: 70px; object-fit: contain;">
                </span>
            </span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
            <i class="icon-base ti tabler-x d-block d-xl-none"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">

        {{-- Dashboard: always visible --}}
        <li class="menu-item {{ request()->is('app/dashboard*') ? 'active' : '' }}">
            <a href="{{ route('app.dashboard') }}" class="menu-link">
                <i class="icon-base ti tabler-home icon-22px me-3"></i>
                <div data-i18n="Dashboard">Dashboard</div>
            </a>
        </li>

        {{-- Authentication --}}
        @can('read-users')
            <li class="menu-item {{ request()->is('app/users*') || request()->is('app/roles*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="icon-base ti tabler-lock icon-22px me-3"></i>
                    <div>Authentication</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->is('app/users*') ? 'active' : '' }}">
                        <a href="{{ route('app.users.index') }}" class="menu-link">
                            <div>Users</div>
                        </a>
                    </li>
                    @can('read-roles')
                        <li class="menu-item {{ request()->is('app/roles*') ? 'active' : '' }}">
                            <a href="{{ route('app.roles.index') }}" class="menu-link">
                                <div>Roles</div>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcan
        @can('read-radiologists')
            <li class="menu-item {{ request()->is('app/radiologists*') ? 'active' : '' }}">
                <a href="{{ route('app.radiologists.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-stethoscope icon-22px me-3"></i>
                    <div>Radiologists</div>
                </a>
            </li>
        @endcan

            @can('read-ris')
            <li class="menu-item {{ request()->is('app/ris*') ? 'active' : '' }}">
                <a href="{{ route('app.ris.orders.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-scan icon-22px me-3"></i>
                    <div>RIS Worklist</div>
                </a>
            </li>
            @endcan

        {{-- Reports --}}
        @if($settings->show_reports)
            @can('read-report')
                <li class="menu-item {{ request()->is('app/reports*') ? 'active' : '' }}">
                    <a href="{{ route('app.reports.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-chart-bar icon-22px me-3"></i>
                        <div>Reports</div>
                    </a>
                </li>
            @endcan
        @endif

            @can('read-settings')
            <li class="menu-item {{ request()->is('app/settings*') ? 'active' : '' }}">
                <a href="{{ route('app.settings.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-settings icon-22px me-3"></i>
                    <div>Settings</div>
                </a>
            </li>
            @endcan

            @role('super-admin')
            <li class="menu-item {{ request()->is('app/license*') ? 'active' : '' }}">
                <a href="{{ route('app.license.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-license icon-22px me-3"></i>
                    <div>License</div>
                </a>
            </li>
            @endrole

    </ul>
</aside>

<div class="menu-mobile-toggler d-xl-none rounded-1">
    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
        <i class="ti tabler-menu icon-base"></i>
        <i class="ti tabler-chevron-right icon-base"></i>
    </a>
</div>
