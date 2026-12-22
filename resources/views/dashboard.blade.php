@extends('layouts.app')

@section('title', 'Dashboard')

@push('css')
<style>
    .stat-card {
        border-radius: 12px;
        border: none;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.08) !important;
    }
    .stat-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .quick-link-card {
        border-radius: 12px;
        border: 1.5px solid #e9ecef;
        transition: all 0.15s ease;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .quick-link-card:hover {
        border-color: #0d6efd;
        background: #f0f5ff;
        color: inherit;
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
@php $settings = \App\Services\BranchSettingsService::resolve(session('active_branch_id')); @endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Dashboard</h4>
        <small class="text-muted">{{ now()->format('l, d F Y') }}</small>
    </div>
    <div class="text-muted small">
        <i class="ti tabler-user me-1"></i> {{ auth()->user()->firstname }} {{ auth()->user()->lastname }}
    </div>
</div>

{{-- Stats Row --}}
<div class="row g-4 mb-4">

    {{-- Total Patients --}}
    @if($settings->show_patients)
    @can('read-patients')
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-primary">
                    <i class="ti tabler-users text-primary"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['patients_total']) }}</div>
                    <div class="text-muted small">Total Patients</div>
                    @if($stats['patients_today'] > 0)
                    <div class="text-success small">+{{ $stats['patients_today'] }} today</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endcan
    @endif

    {{-- Check-ins Today --}}
    @can('read-patients')
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-info">
                    <i class="ti tabler-clipboard-check text-info"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['checkins_today']) }}</div>
                    <div class="text-muted small">Check-ins Today</div>
                </div>
            </div>
        </div>
    </div>
    @endcan

    {{-- Active Admissions --}}
    @if($settings->show_admission)
    @can('read-admission')
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-warning">
                    <i class="ti tabler-bed text-warning"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['admissions_active']) }}</div>
                    <div class="text-muted small">Active Admissions</div>
                </div>
            </div>
        </div>
    </div>
    @endcan
    @endif

    {{-- Revenue Today --}}
    @if($settings->show_billing)
    @can('read-billing')
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-success">
                    <i class="ti tabler-currency-naira text-success"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">₦{{ number_format($stats['revenue_today'], 0) }}</div>
                    <div class="text-muted small">Revenue Today</div>
                    <div class="text-muted small">₦{{ number_format($stats['revenue_month'], 0) }} this month</div>
                </div>
            </div>
        </div>
    </div>
    @endcan
    @endif

</div>

{{-- Pending Requests Row --}}
<div class="row g-4 mb-4">

    {{-- Lab Pending --}}
    @if($settings->show_laboratory)
    @can('read-laboratory')
    <div class="col-6 col-md-4">
        <a href="{{ route('app.lab-requests.index') }}" class="quick-link-card card shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-danger">
                    <i class="ti tabler-flask text-danger"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold">{{ $stats['lab_pending'] }}</div>
                    <div class="text-muted small">Lab Requests Pending</div>
                </div>
            </div>
        </a>
    </div>
    @endcan
    @endif

    {{-- Radiology Pending --}}
    @if($settings->show_radiology)
    @can('read-radiology')
    <div class="col-6 col-md-4">
        <a href="{{ route('app.radiology-requests.index') }}" class="quick-link-card card shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-secondary">
                    <i class="ti tabler-radioactive text-secondary"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold">{{ $stats['radiology_pending'] }}</div>
                    <div class="text-muted small">Radiology Pending</div>
                </div>
            </div>
        </a>
    </div>
    @endcan
    @endif

    {{-- Pharmacy Pending --}}
    @if($settings->show_pharmacy)
    @can('read-pharmacy')
    <div class="col-6 col-md-4">
        <a href="{{ route('app.drug-requests.index') }}" class="quick-link-card card shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-warning">
                    <i class="ti tabler-pill text-warning"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold">{{ $stats['drug_pending'] }}</div>
                    <div class="text-muted small">Pharmacy Pending</div>
                </div>
            </div>
        </a>
    </div>
    @endcan
    @endif

    {{-- Pharmacy Awaiting Collection --}}
    @if($settings->show_pharmacy)
    @can('read-pharmacy')
    <div class="col-6 col-md-4">
        <a href="{{ route('app.drug-requests.index') }}" class="quick-link-card card shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-secondary">
                    <i class="ti tabler-circle-check text-secondary"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold">{{ $stats['drug_packaged'] }}</div>
                    <div class="text-muted small">Awaiting Collection</div>
                </div>
            </div>
        </a>
    </div>
    @endcan
    @endif

    {{-- Queue Waiting --}}
    @can('view-queue')
    <div class="col-6 col-md-3">
        <livewire:dashboard.queue-summary />
    </div>
    @endcan

</div>

{{-- Chart + Quick Actions --}}
<div class="row g-4 mb-4">

    {{-- Revenue Chart --}}
    @if($settings->show_billing)
    @can('read-billing')
    <div class="col-md-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Revenue — Last 6 Months</h6>
            </div>
            <div class="card-body">
                <div id="revenueChart"></div>
            </div>
        </div>
    </div>
    @endcan
    @endif

    {{-- Quick Actions --}}
    <div class="{{ ($settings->show_billing && auth()->user()->can('read-billing')) ? 'col-md-5' : 'col-md-12' }}">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h6 class="mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">

                    @if($settings->show_appointments)
                    @can('read-appointments')
                    <div class="col-6">
                        <a href="{{ route('app.appointments.create') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-calendar-plus fs-3 text-info d-block mb-1"></i>
                            <small>Appointment</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    @if($settings->show_billing)
                    @can('read-billing')
                    <div class="col-6">
                        <a href="{{ route('app.billing.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-receipt fs-3 text-success d-block mb-1"></i>
                            <small>Billing</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    @if($settings->show_admission)
                    @can('read-admission')
                    <div class="col-6">
                        <a href="{{ route('app.admissions.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-bed fs-3 text-warning d-block mb-1"></i>
                            <small>Admissions</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    @if($settings->show_laboratory)
                    @can('read-laboratory')
                    <div class="col-6">
                        <a href="{{ route('app.lab-requests.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-flask fs-3 text-danger d-block mb-1"></i>
                            <small>Laboratory</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    @if($settings->show_reports ?? true)
                    @can('read-report')
                    <div class="col-6">
                        <a href="{{ route('app.reports.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-chart-bar fs-3 text-secondary d-block mb-1"></i>
                            <small>Reports</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    {{-- Patients List --}}
                    @if($settings->show_patients)
                    @can('read-patients')
                    <div class="col-6">
                        <a href="{{ route('app.patients.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-users fs-3 text-primary d-block mb-1"></i>
                            <small>Patients</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    {{-- Create Patient --}}
                    @if($settings->show_patients)
                    @can('create-patients')
                    <div class="col-6">
                        <a href="{{ route('app.patients.create') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-user-plus fs-3 text-success d-block mb-1"></i>
                            <small>Create Patient</small>
                        </a>
                    </div>
                    @endcan
                    @endif

                    {{-- Authentication (Users) --}}
                    @can('read-users')
                    <div class="col-6">
                        <a href="{{ route('app.users.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-lock fs-3 text-danger d-block mb-1"></i>
                            <small>User Management</small>
                        </a>
                    </div>
                    @endcan

                    {{-- Settings --}}
                    @can('read-settings')
                    <div class="col-6">
                        <a href="{{ route('app.settings.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-settings fs-3 text-secondary d-block mb-1"></i>
                            <small>Settings</small>
                        </a>
                    </div>
                    @endcan

                    {{-- License --}}
                    @role('super-admin')
                    <div class="col-6">
                        <a href="{{ route('app.license.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-license fs-3 text-warning d-block mb-1"></i>
                            <small>License</small>
                        </a>
                    </div>
                    @endrole

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Appointments Calendar --}}
@if($settings->show_appointments)
@can('read-appointments')
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Appointments Calendar</h6>
        <a href="{{ route('app.appointments.index') }}" class="btn btn-sm btn-label-primary">View All</a>
    </div>
    <div class="card-body">
        <div id="dashboard-calendar" style="min-height: 500px;"></div>
    </div>
</div>

{{-- Appointment Detail Modal --}}
<div class="modal fade" id="dashboardApptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header" id="dashApptModalHeader">
                <h5 class="modal-title fw-bold">Appointment Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="d-flex align-items-center mb-3 gap-3">
                    <div class="avatar avatar-md">
                        <span class="avatar-initial rounded-circle bg-label-primary fw-bold" id="dashApptAvatar"></span>
                    </div>
                    <div>
                        <div class="fw-semibold fs-6" id="dashApptPatientName"></div>
                        <small class="text-muted" id="dashApptHospitalNo"></small>
                    </div>
                    <span class="badge ms-auto" id="dashApptStatusBadge"></span>
                </div>
                <hr class="my-2">
                <div class="row g-2 small">
                    <div class="col-6">
                        <div class="text-muted mb-1"><i class="ti tabler-clock me-1"></i>Start</div>
                        <div class="fw-medium" id="dashApptStart"></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted mb-1"><i class="ti tabler-clock-off me-1"></i>End</div>
                        <div class="fw-medium" id="dashApptEnd"></div>
                    </div>
                    <div class="col-6 mt-2">
                        <div class="text-muted mb-1"><i class="ti tabler-stethoscope me-1"></i>Type</div>
                        <div class="fw-medium" id="dashApptType"></div>
                    </div>
                    <div class="col-6 mt-2">
                        <div class="text-muted mb-1"><i class="ti tabler-building-hospital me-1"></i>Clinic</div>
                        <div class="fw-medium" id="dashApptClinic"></div>
                    </div>
                    <div class="col-6 mt-2">
                        <div class="text-muted mb-1"><i class="ti tabler-microscope me-1"></i>Specialty</div>
                        <div class="fw-medium" id="dashApptSpecialty"></div>
                    </div>
                    <div class="col-6 mt-2">
                        <div class="text-muted mb-1"><i class="ti tabler-refresh me-1"></i>Visit Type</div>
                        <div class="fw-medium" id="dashApptFollowUp"></div>
                    </div>
                    <div class="col-12 mt-2">
                        <div class="text-muted mb-1"><i class="ti tabler-user me-1"></i>Scheduled By</div>
                        <div class="fw-medium" id="dashApptCreator"></div>
                    </div>
                    <div class="col-12 mt-2" id="dashApptFeeRow">
                        <div class="text-muted mb-1"><i class="ti tabler-receipt me-1"></i>Consultation Fee</div>
                        <div class="fw-semibold text-primary" id="dashApptFee"></div>
                    </div>
                </div>
                <div class="mt-3" id="dashApptNotesRow" style="display:none;">
                    <div class="text-muted small mb-1"><i class="ti tabler-notes me-1"></i>Notes</div>
                    <div class="p-2 rounded bg-light small" id="dashApptNotes"></div>
                </div>
            </div>
            <div class="modal-footer gap-2">
                <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" id="dashApptEditBtn" class="btn btn-warning btn-sm d-none">
                    <i class="ti tabler-edit me-1"></i> Edit
                </button>
                <a href="{{ route('app.appointments.index') }}" class="btn btn-primary btn-sm">
                    <i class="ti tabler-calendar me-1"></i> Open Appointments
                </a>
            </div>
        </div>
    </div>
</div>
@endcan
@endif

{{-- Recent Check-ins --}}
@can('read-patients')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Recent Check-ins</h6>
        <a href="{{ route('app.patients.index') }}" class="btn btn-sm btn-label-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Patient</th>
                    <th>Hospital No.</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentCheckins as $checkin)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar avatar-sm">
                                <div class="avatar-initial rounded-circle bg-label-primary">
                                    {{ strtoupper(substr($checkin->patient?->user?->firstname ?? 'P', 0, 1)) }}
                                </div>
                            </div>
                            <span class="fw-medium">{{ $checkin->patient?->user?->FullName() ?? 'Unknown patient' }}</span>
                        </div>
                    </td>
                    <td><span class="badge bg-label-secondary">{{ $checkin->patient?->hospital_no ?? '—' }}</span></td>
                    <td class="text-muted small">{{ $checkin->created_at->format('d M Y, H:i') }}</td>
                    <td>
                        <a href="{{ route('app.patients.show', $checkin->patient_id) }}" class="btn btn-sm btn-icon btn-label-primary">
                            <i class="ti tabler-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">No check-ins today.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endcan

@endsection

@if($settings->show_appointments && auth()->user()->can('read-appointments'))
@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/main.min.css" />
<style>
    #dashboard-calendar .fc .fc-button-primary {
        background-color: #7367f0 !important;
        border-color: #7367f0 !important;
    }
    #dashboard-calendar .fc .fc-button-primary:hover {
        background-color: #6e6b7b !important;
        border-color: #6e6b7b !important;
    }
    #dashboard-calendar .fc .fc-toolbar-title {
        font-size: 1.25rem !important;
        font-weight: 600;
    }
    #dashboard-calendar .fc .fc-event {
        cursor: pointer;
        padding: 2px 5px;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('dashboard-calendar');
    if (!el || typeof FullCalendar === 'undefined') return;

    const calendar = new FullCalendar.Calendar(el, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        height: 'auto',
        events: '{{ route("app.appointments.events") }}',
        eventClick: function (info) {
            info.jsEvent.preventDefault();

            const p  = info.event.extendedProps;
            const id = info.event.id;

            const statusColors = {
                'Scheduled':   { bg: '#7367f0', text: '#fff' },
                'Checked-in':  { bg: '#00bad1', text: '#fff' },
                'In Progress': { bg: '#ff9f43', text: '#fff' },
                'Completed':   { bg: '#28c76f', text: '#fff' },
                'Cancelled':   { bg: '#ea5455', text: '#fff' },
            };
            const color = statusColors[p.status] || { bg: '#a8aaae', text: '#fff' };

            document.getElementById('dashApptModalHeader').style.borderBottom = '3px solid ' + color.bg;

            const names = (p.patient_name || '').split(' ');
            const initials = names.length >= 2
                ? names[0][0] + names[names.length - 1][0]
                : (names[0] || 'P').substring(0, 2);
            document.getElementById('dashApptAvatar').textContent = initials.toUpperCase();

            document.getElementById('dashApptPatientName').textContent = p.patient_name;
            document.getElementById('dashApptHospitalNo').textContent  = 'ID: ' + (p.hospital_no || '—');
            document.getElementById('dashApptStart').textContent       = p.is_all_day ? 'All Day' : p.start_formatted;
            document.getElementById('dashApptEnd').textContent         = p.is_all_day ? 'All Day' : p.end_formatted;
            document.getElementById('dashApptType').textContent        = p.appointment_type;
            document.getElementById('dashApptClinic').textContent      = p.clinic;
            document.getElementById('dashApptSpecialty').textContent   = p.specialty;
            document.getElementById('dashApptFollowUp').textContent    = p.is_follow_up ? 'Follow-Up' : 'New Visit';
            document.getElementById('dashApptCreator').textContent     = p.creator_name;

            const badge = document.getElementById('dashApptStatusBadge');
            badge.textContent      = p.status;
            badge.style.background = color.bg;
            badge.style.color      = color.text;

            document.getElementById('dashApptFee').textContent = '₦' + parseFloat(p.consult_price || 0).toLocaleString('en-NG', { minimumFractionDigits: 2 });

            const notesRow = document.getElementById('dashApptNotesRow');
            if (p.notes && p.notes.trim() !== '') {
                document.getElementById('dashApptNotes').textContent = p.notes;
                notesRow.style.display = '';
            } else {
                notesRow.style.display = 'none';
            }

            // Edit — only for the user who created the appointment
            const editBtn = document.getElementById('dashApptEditBtn');
            const newEditBtn = editBtn.cloneNode(true);
            editBtn.parentNode.replaceChild(newEditBtn, editBtn);

            if (parseInt(p.created_by_id) === {{ auth()->id() }}) {
                newEditBtn.classList.remove('d-none');
                newEditBtn.addEventListener('click', function () {
                    const detailModal = bootstrap.Modal.getInstance(document.getElementById('dashboardApptModal'));
                    if (detailModal) detailModal.hide();

                    const editUrl = '{{ url("app/appointments") }}/' + id + '/edit';
                    const globalModal = document.getElementById('global-modal');
                    if (globalModal) {
                        const content = globalModal.querySelector('.modal-content');
                        if (content) {
                            content.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"></div></div>';
                            bootstrap.Modal.getOrCreateInstance(globalModal).show();
                        }
                        fetch(editUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(r => r.text())
                            .then(html => { if (content) content.innerHTML = html; })
                            .catch(() => { if (content) content.innerHTML = '<div class="alert alert-danger m-3">Failed to load the edit form.</div>'; });
                    }
                });
            } else {
                newEditBtn.classList.add('d-none');
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('dashboardApptModal')).show();
        }
    });
    calendar.render();
});
</script>
@endpush
@endif

@push('scripts')
@if($settings->show_billing && auth()->user()->can('read-billing'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = @json($monthLabels);
    const data   = @json($monthlyRevenue);

    const options = {
        series: [{ name: 'Revenue (₦)', data: data }],
        chart: {
            type: 'area',
            height: 220,
            toolbar: { show: false },
            sparkline: { enabled: false }
        },
        stroke: { curve: 'smooth', width: 2 },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 }
        },
        colors: ['#0d6efd'],
        xaxis: { categories: labels },
        yaxis: {
            labels: {
                formatter: val => '₦' + Number(val).toLocaleString()
            }
        },
        tooltip: {
            y: { formatter: val => '₦' + Number(val).toLocaleString() }
        },
        dataLabels: { enabled: false },
        grid: { borderColor: '#f1f1f1' }
    };

    new ApexCharts(document.querySelector('#revenueChart'), options).render();
});
</script>
@endif
@endpush
