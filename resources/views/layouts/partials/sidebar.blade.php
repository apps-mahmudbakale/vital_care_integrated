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
            <!-- <span class="app-brand-text demo menu-text fw-bold ms-3">Nova Venus</span> -->
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
            <i class="icon-base ti tabler-x d-block d-xl-none"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <li class="menu-item {{ request()->is('app/dashboard*') ? 'active' : '' }}">
            <a href="{{ route('app.dashboard') }}" class="menu-link">
                <i class="icon-base ti tabler-home icon-22px me-3"></i>
                <div data-i18n="Dashboard">Dashboard</div>
            </a>
        </li>

        @php
            $risOnly = $settings->ris_mode_enabled &&
                       !$settings->show_laboratory &&
                       !$settings->show_pharmacy &&
                       !$settings->show_radiology &&
                       !$settings->show_billing &&
                       !$settings->show_admission &&
                       !$settings->show_appointments;
        @endphp

        @if($settings->ris_mode_enabled)
        <li class="menu-item {{ request()->is('app/ris*') ? 'active' : '' }}">
            <a href="{{ route('app.ris.orders.index') }}" class="menu-link">
                <i class="icon-base ti tabler-scan icon-22px me-3"></i>
                <div>RIS Worklist</div>
            </a>
        </li>
        @endif

        @if(!$risOnly)
        @unlessrole('patient')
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
                    <li class="menu-item {{ request()->is('app/roles*') ? 'active' : '' }}">
                        <a href="{{ route('app.roles.index') }}" class="menu-link">
                            <div>Roles</div>
                        </a>
                    </li>
                </ul>
            </li>
        @endcan
        @endunlessrole

        <li class="menu-item {{ request()->is('app/appointments*') ? 'active' : '' }}">
            <a href="{{ route('app.appointments.index') }}" class="menu-link">
                <i class="icon-base ti tabler-calendar icon-22px me-3"></i>
                <div>Appointments</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/admissions*') ? 'active' : '' }}">
            <a href="{{ route('app.admissions.index') }}" class="menu-link">
                <i class="icon-base ti tabler-bed icon-22px me-3"></i>
                <div>Admissions</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/procedure-orders*') ? 'active' : '' }}">
            <a href="{{ route('app.procedure-orders.index') }}" class="menu-link">
                <i class="icon-base ti tabler-activity icon-22px me-3"></i>
                <div>Procedures</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/antenatal-enrollments*') ? 'active' : '' }}">
            <a href="{{ route('app.antenatal-enrollments.index') }}" class="menu-link">
                <i class="icon-base ti tabler-baby-carriage icon-22px me-3"></i>
                <div>Antenatal</div>
            </a>
        </li>

        @unlessrole('patient')
        @if($settings->show_patients || $settings->show_admission || $settings->show_appointments)
            @if($settings->show_patients)
                @can('read-patients')
                <li class="menu-item {{ request()->is('app/patients*') ? 'active' : '' }}">
                    <a href="{{ route('app.patients.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-users icon-22px me-3"></i>
                        <div>Patients</div>
                    </a>
                </li>
                @endcan 
            @endif
        @endif

        <li class="menu-item {{ request()->is('app/lab-requests*') ? 'active' : '' }}">
            <a href="{{ route('app.lab-requests.index') }}" class="menu-link">
                <i class="icon-base ti tabler-flask icon-22px me-3"></i>
                <div>Laboratory Requests</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/radiology-requests*') ? 'active' : '' }}">
            <a href="{{ route('app.radiology-requests.index') }}" class="menu-link">
                <i class="icon-base ti tabler-radioactive icon-22px me-3"></i>
                <div>Radiology Requests</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/drug-requests*') ? 'active' : '' }}">
            <a href="{{ route('app.drug-requests.index') }}" class="menu-link">
                <i class="icon-base ti tabler-pill icon-22px me-3"></i>
                <div>Pharmacy Requests</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/consumable-requests*') ? 'active' : '' }}">
            <a href="{{ route('app.consumable-requests.index') }}" class="menu-link">
                <i class="icon-base ti tabler-first-aid-kit icon-22px me-3"></i>
                <div>Consumable Requests</div>
            </a>
        </li>
        <li class="menu-item {{ request()->is('app/dialysis*') ? 'active' : '' }}">
            <a href="{{ route('app.dialysis.index') }}" class="menu-link">
                <i class="icon-base ti tabler-droplet icon-22px me-3"></i>
                <div>Dialysis</div>
            </a>
        </li>
        @if($settings->show_ophthalmology)
        <li class="menu-item {{ request()->is('app/ophthalmology*') ? 'active' : '' }}">
            <a href="{{ route('app.ophthalmology.index') }}" class="menu-link">
                <i class="icon-base ti tabler-eye icon-22px me-3"></i>
                <div>Ophthalmology</div>
            </a>
        </li>
        @endif
        @if($settings->show_dental)
        <li class="menu-item {{ request()->is('app/dental*') ? 'active' : '' }}">
            <a href="{{ route('app.dental.index') }}" class="menu-link">
                <i class="icon-base ti tabler-dental icon-22px me-3"></i>
                <div>Dental</div>
            </a>
        </li>
        @endif

        <li class="menu-item {{ request()->is('app/billing*') ? 'active' : '' }}">
            <a href="{{ route('app.billing.index') }}" class="menu-link">
                <i class="icon-base ti tabler-receipt icon-22px me-3"></i>
                <div>Billing</div>
            </a>
        </li>

        <li class="menu-item {{ request()->is('app/online-consultations*') ? 'active' : '' }}">
            <a href="{{ route('app.online-consultations.index') }}" class="menu-link">
                <i class="icon-base ti tabler-video icon-22px me-3"></i>
                <div>Online Consultations</div>
                @php $pendingConsultations = \App\Models\OnlineConsultation::where('status', 'pending')->count(); @endphp
                @if($pendingConsultations > 0)
                    <span class="badge bg-danger rounded-pill ms-auto">{{ $pendingConsultations }}</span>
                @endif
            </a>
        </li>

        <li class="menu-item {{ request()->is('app/reports*') ? 'active' : '' }}">
            <a href="{{ route('app.reports.index') }}" class="menu-link">
                <i class="icon-base ti tabler-chart-bar icon-22px me-3"></i>
                <div>Reports</div>
            </a>
        </li>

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
        @endunlessrole
        @endif {{-- end !$risOnly --}}
    </ul>
</aside>

<div class="menu-mobile-toggler d-xl-none rounded-1">
    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
        <i class="ti tabler-menu icon-base"></i>
        <i class="ti tabler-chevron-right icon-base"></i>
    </a>
</div>
