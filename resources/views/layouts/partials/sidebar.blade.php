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

        {{-- My Staff Profile: visible if HR is enabled and user has a staff profile --}}
        @if(app(App\Settings\SystemSettings::class)->show_hr && auth()->user()->staffProfile)
        <li class="menu-item {{ request()->is('app/hr/my-profile*') ? 'active' : '' }}">
            <a href="{{ route('app.hr.staff.my-profile') }}" class="menu-link">
                <i class="icon-base ti tabler-user-circle icon-22px me-3"></i>
                <div>My Profile</div>
            </a>
        </li>
        @endif

        @php
            $risOnly = $settings->ris_mode_enabled &&
                       !$settings->show_laboratory &&
                       !$settings->show_pharmacy &&
                       !$settings->show_radiology &&
                       !$settings->show_billing &&
                       !$settings->show_admission &&
                       !$settings->show_appointments;
        @endphp

        {{-- RIS Worklist: only when RIS mode is enabled --}}
        @if($settings->ris_mode_enabled)
            @can('read-ris')
            <li class="menu-item {{ request()->is('app/ris*') ? 'active' : '' }}">
                <a href="{{ route('app.ris.orders.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-scan icon-22px me-3"></i>
                    <div>RIS Worklist</div>
                </a>
            </li>
            @endcan
        @endif

        {{-- RIS-only mode: show minimal menu --}}
        @if($risOnly)
            @can('read-radiologists')
            <li class="menu-item {{ request()->is('app/radiologists*') ? 'active' : '' }}">
                <a href="{{ route('app.radiologists.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-stethoscope icon-22px me-3"></i>
                    <div>Radiologists</div>
                </a>
            </li>
            @endcan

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
        @endif

        {{-- Full menu (non-RIS-only) --}}
        @if(!$risOnly)
        @unlessrole('patient')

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

            {{-- Appointments --}}
            @if($settings->show_appointments)
                @can('read-appointments')
                <li class="menu-item {{ request()->is('app/appointments*') ? 'active' : '' }}">
                    <a href="{{ route('app.appointments.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-calendar icon-22px me-3"></i>
                        <div>Appointments</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Waiting List --}}
            @can('view-queue')
            <li class="menu-item {{ request()->is('app/queue/waiting-list*') ? 'active' : '' }}">
                <a href="{{ route('app.waiting-list') }}" class="menu-link">
                    <i class="icon-base ti tabler-clock icon-22px me-3"></i>
                    <div>Waiting List</div>
                </a>
            </li>
            @endcan

            {{-- Admissions --}}
            @if($settings->show_admission)
                @can('read-admission')
                <li class="menu-item {{ request()->is('app/admissions*') ? 'active' : '' }}">
                    <a href="{{ route('app.admissions.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-bed icon-22px me-3"></i>
                        <div>Admissions</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Procedures --}}
            @can('read-procedures')
            <li class="menu-item {{ request()->is('app/procedure-orders*') ? 'active' : '' }}">
                <a href="{{ route('app.procedure-orders.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-activity icon-22px me-3"></i>
                    <div>Procedures</div>
                </a>
            </li>
            @endcan

            {{-- Antenatal --}}
            @if($settings->show_antenatal)
                @can('read-antenatal')
                <li class="menu-item {{ request()->is('app/antenatal-enrollments*') ? 'active' : '' }}">
                    <a href="{{ route('app.antenatal-enrollments.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-baby-carriage icon-22px me-3"></i>
                        <div>Antenatal</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('app/antenatal/reports*') ? 'active' : '' }}">
                    <a href="{{ route('app.antenatal.reports.register') }}" class="menu-link">
                        <i class="icon-base ti tabler-report-medical icon-22px me-3"></i>
                        <div>ANC Register</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Laboratory --}}
            @if($settings->show_laboratory)
                @can('read-laboratory')
                <li class="menu-item {{ request()->is('app/lab-requests*') ? 'active' : '' }}">
                    <a href="{{ route('app.lab-requests.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-flask icon-22px me-3"></i>
                        <div>Laboratory Requests</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Radiology --}}
            @if($settings->show_radiology)
                @can('read-radiology')
                <li class="menu-item {{ request()->is('app/radiology-requests*') ? 'active' : '' }}">
                    <a href="{{ route('app.radiology-requests.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-radioactive icon-22px me-3"></i>
                        <div>Radiology Requests</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Pharmacy --}}
            @if($settings->show_pharmacy)
                @can('read-pharmacy')
                <li class="menu-item {{ request()->is('app/drug-requests*') ? 'active' : '' }}">
                    <a href="{{ route('app.drug-requests.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-pill icon-22px me-3"></i>
                        <div>Pharmacy Requests</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Consumables --}}
            @can('read-consumable-requests')
            <li class="menu-item {{ request()->is('app/consumable-requests*') ? 'active' : '' }}">
                <a href="{{ route('app.consumable-requests.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-first-aid-kit icon-22px me-3"></i>
                    <div>Consumable Requests</div>
                </a>
            </li>
            @endcan

            {{-- Dialysis --}}
            @if($settings->show_dialysis)
                @can('read-dialysis')
                <li class="menu-item {{ request()->is('app/dialysis*') ? 'active' : '' }}">
                    <a href="{{ route('app.dialysis.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-droplet icon-22px me-3"></i>
                        <div>Dialysis</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Medical Reports --}}
            @if($settings->show_medical_reports)
                @can('read-medical-report')
                <li class="menu-item {{ request()->is('app/medical-reports*') ? 'active' : '' }}">
                    <a href="{{ route('app.medical-reports.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-file-text icon-22px me-3"></i>
                        <div>Medical Reports</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Ophthalmology --}}
            @if($settings->show_ophthalmology)
                @can('read-ophthalmology')
                <li class="menu-item {{ request()->is('app/ophthalmology*') ? 'active' : '' }}">
                    <a href="{{ route('app.ophthalmology.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-eye icon-22px me-3"></i>
                        <div>Ophthalmology</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Dental --}}
            @if($settings->show_dental)
                @can('read-dental')
                <li class="menu-item {{ request()->is('app/dental*') ? 'active' : '' }}">
                    <a href="{{ route('app.dental.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-dental icon-22px me-3"></i>
                        <div>Dental</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Billing --}}
            @if($settings->show_billing)
                @can('read-billing')
                <li class="menu-item {{ request()->is('app/billing*') && !request()->is('app/billing/sponsors*') ? 'active' : '' }}">
                    <a href="{{ route('app.billing.index') }}" class="menu-link">
                        <i class="icon-base ti tabler-receipt icon-22px me-3"></i>
                        <div>Billing</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('app/insurance') || request()->is('app/insurance/bills') || request()->is('app/insurance/awaiting-review') ? 'active' : '' }}">
                    <a href="{{ route('app.insurance.bills') }}" class="menu-link">
                        <i class="icon-base ti tabler-file-invoice icon-22px me-3"></i>
                        <div>Insurance Bills</div>
                        @php
                            $reviewQueue = \App\Models\Billing::awaitingReview()->count();
                        @endphp
                        @if($reviewQueue > 0)
                            <span class="badge bg-warning rounded-pill ms-auto">{{ $reviewQueue }}</span>
                        @endif
                    </a>
                </li>
                <li class="menu-item {{ request()->is('app/insurance/debtors') ? 'active' : '' }}">
                    <a href="{{ route('app.insurance.debtors') }}" class="menu-link">
                        <i class="icon-base ti tabler-scale icon-22px me-3"></i>
                        <div>Insurance Debtors</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('app/billing/sponsors*') ? 'active' : '' }}">
                    <a href="{{ route('app.billing.sponsors') }}" class="menu-link">
                        <i class="icon-base ti tabler-building-bank icon-22px me-3"></i>
                        <div>Sponsor Statements</div>
                    </a>
                </li>
                @endcan
            @endif

            {{-- Plan Services --}}
            @can('read-billing')
            <li class="menu-item {{ request()->is('app/settings/plans*') ? 'active' : '' }}">
                <a href="{{ route('app.settings.plans.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-currency-dollar icon-22px me-3"></i>
                    <div>Plan Services</div>
                </a>
            </li>
            @endcan

            {{-- Online Consultations --}}
            @can('read-online-consultations')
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

            {{-- Radiologists --}}
            @can('read-radiologists')
            <li class="menu-item {{ request()->is('app/radiologists*') ? 'active' : '' }}">
                <a href="{{ route('app.radiologists.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-stethoscope icon-22px me-3"></i>
                    <div>Radiologists</div>
                </a>
            </li>
            @endcan

            {{-- HR --}}
            @if(app(App\Settings\SystemSettings::class)->show_hr)
            @can('read-users')
            <li class="menu-item {{ request()->is('app/hr/staff*') ? 'active' : '' }}">
                <a href="{{ route('app.hr.staff.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-users-group icon-22px me-3"></i>
                    <div>HR — Staff</div>
                </a>
            </li>
            <li class="menu-item {{ request()->is('app/hr/leaves') ? 'active' : '' }}">
                <a href="{{ route('app.hr.leaves.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-calendar-off icon-22px me-3"></i>
                    <div>Leave Requests</div>
                </a>
            </li>
            @endcan

            {{-- Line manager pending approvals --}}
            @if(auth()->user()->staffProfile?->subordinates()->exists())
            <li class="menu-item {{ request()->is('app/hr/leaves/pending') ? 'active' : '' }}">
                <a href="{{ route('app.hr.leaves.pending') }}" class="menu-link">
                    <i class="icon-base ti tabler-clock-check icon-22px me-3"></i>
                    <div>Pending Approvals</div>
                </a>
            </li>
            @endif

            @endif

            {{-- Settings --}}
            @can('read-settings')
            <li class="menu-item {{ request()->is('app/settings*') ? 'active' : '' }}">
                <a href="{{ route('app.settings.index') }}" class="menu-link">
                    <i class="icon-base ti tabler-settings icon-22px me-3"></i>
                    <div>Settings</div>
                </a>
            </li>
            @endcan

            {{-- License: super-admin only --}}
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
