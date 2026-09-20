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
    .status-badge {
        font-size: 0.72rem;
        padding: 3px 8px;
        border-radius: 20px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
</style>
@endpush

@section('content')
@php $settings = \App\Services\BranchSettingsService::resolve(session('active_branch_id')); @endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">RIS Dashboard</h4>
        <small class="text-muted">{{ now()->format('l, d F Y') }}</small>
    </div>
    <div class="text-muted small">
        <i class="ti tabler-user me-1"></i> {{ auth()->user()->firstname }} {{ auth()->user()->lastname }}
    </div>
</div>

{{-- ── Stats Row 1 (3 cards) ── --}}
<div class="row g-4 mb-4">

    {{-- Total Orders --}}
    @can('read-radiology')
    <div class="col-12 col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-primary">
                    <i class="ti tabler-radioactive text-primary"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['orders_total']) }}</div>
                    <div class="text-muted small">Total RIS Orders</div>
                    @if($stats['orders_today'] > 0)
                    <div class="text-success small">+{{ $stats['orders_today'] }} today</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endcan

    {{-- Pending / Awaiting --}}
    @can('read-radiology')
    <div class="col-12 col-md-4">
        <a href="{{ route('app.radiology-requests.index') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-danger">
                    <i class="ti tabler-clock-hour-3 text-danger"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['pending']) }}</div>
                    <div class="text-muted small">Awaiting Assignment</div>
                </div>
            </div>
        </a>
    </div>
    @endcan

    {{-- Assigned / In Progress --}}
    @can('read-radiology')
    <div class="col-12 col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-warning">
                    <i class="ti tabler-user-check text-warning"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['assigned']) }}</div>
                    <div class="text-muted small">Assigned / In Progress</div>
                </div>
            </div>
        </div>
    </div>
    @endcan

</div>

{{-- ── Stats Row 2 (3 cards) ── --}}
<div class="row g-4 mb-4">

    {{-- Pending Approval --}}
    @can('read-radiology')
    <div class="col-12 col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-info">
                    <i class="ti tabler-file-text text-info"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['reported']) }}</div>
                    <div class="text-muted small">Pending Approval</div>
                </div>
            </div>
        </div>
    </div>
    @endcan

    {{-- Completed Studies --}}
    @can('read-radiology')
    <div class="col-12 col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-success">
                    <i class="ti tabler-circle-check text-success"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['completed']) }}</div>
                    <div class="text-muted small">Completed Studies</div>
                </div>
            </div>
        </div>
    </div>
    @endcan

    {{-- Orders This Month --}}
    @can('read-radiology')
    <div class="col-12 col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-secondary">
                    <i class="ti tabler-calendar-stats text-secondary"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['orders_month']) }}</div>
                    <div class="text-muted small">Orders This Month</div>
                </div>
            </div>
        </div>
    </div>
    @endcan

</div>

{{-- ── Row 3: Charts ── --}}
<div class="row g-4 mb-4">

    {{-- Monthly Order Volume Chart --}}
    @can('read-radiology')
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Order Volume — Last 6 Months</h6>
            </div>
            <div class="card-body">
                <div id="ordersChart"></div>
            </div>
        </div>
    </div>
    @endcan

    {{-- Orders by Modality Donut --}}
    @can('read-radiology')
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h6 class="mb-0">Orders by Modality</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div id="modalityChart" style="width:100%"></div>
            </div>
        </div>
    </div>
    @endcan

</div>

{{-- ── Row 4: Recent Orders + Quick Actions ── --}}
<div class="row g-4 mb-4">

    {{-- Recent RIS Orders --}}
    @can('read-radiology')
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Recent RIS Orders</h6>
                <a href="{{ route('app.ris.orders.index') }}" class="btn btn-sm btn-label-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ref</th>
                            <th>Patient</th>
                            <th>Study</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                        <tr>
                            <td><span class="badge bg-label-secondary font-monospace">{{ $order->order_ref }}</span></td>
                            <td class="fw-medium">
                                @if($order->patient)
                                    {{ $order->patient->user->firstname ?? '' }} {{ $order->patient->user->lastname ?? '' }}
                                @else
                                    {{ $order->subject_name ?? '—' }}
                                @endif
                            </td>
                            <td class="text-muted small">{{ $order->test->name ?? '—' }}</td>
                            <td>
                                @php
                                    $priorityColor = match(strtolower($order->priority ?? '')) {
                                        'urgent', 'stat' => 'danger',
                                        'high'           => 'warning',
                                        default          => 'secondary',
                                    };
                                @endphp
                                <span class="badge bg-label-{{ $priorityColor }}">{{ $order->priority ?? 'Routine' }}</span>
                            </td>
                            <td>
                                @php
                                    $statusColor = match($order->status) {
                                        'Completed' => 'success',
                                        'Reported'  => 'info',
                                        'Assigned'  => 'warning',
                                        default     => 'secondary',
                                    };
                                @endphp
                                <span class="status-badge bg-label-{{ $statusColor }}">{{ $order->status }}</span>
                            </td>
                            <td class="text-muted small">{{ $order->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No orders yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endcan

    {{-- Quick Actions --}}
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h6 class="mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">

                    @can('read-radiology')
                    <div class="col-6">
                        <a href="{{ route('app.ris.orders.create') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-plus fs-3 text-primary d-block mb-1"></i>
                            <small>New Order</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('app.ris.orders.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-radioactive fs-3 text-info d-block mb-1"></i>
                            <small>RIS Worklist</small>
                        </a>
                    </div>
                    @endcan

                    @if($settings->show_radiology)
                    @can('read-radiology')
                    <div class="col-6">
                        <a href="{{ route('app.radiology-requests.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-clock-hour-3 fs-3 text-danger d-block mb-1"></i>
                            <small>Pending Requests</small>
                        </a>
                    </div>
                    @endcan
                    @endif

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

                    @can('read-settings')
                    <div class="col-6">
                        <a href="{{ route('app.settings.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-settings fs-3 text-secondary d-block mb-1"></i>
                            <small>Settings</small>
                        </a>
                    </div>
                    @endcan

                    @can('read-users')
                    <div class="col-6">
                        <a href="{{ route('app.users.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-lock fs-3 text-danger d-block mb-1"></i>
                            <small>Users</small>
                        </a>
                    </div>
                    @endcan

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

@endsection

@push('scripts')
@can('read-radiology')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Order Volume (area chart) ──────────────────────────────
    new ApexCharts(document.querySelector('#ordersChart'), {
        series: [{ name: 'RIS Orders', data: @json($monthlyOrders) }],
        chart: { type: 'area', height: 220, toolbar: { show: false } },
        stroke: { curve: 'smooth', width: 2 },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 }
        },
        colors: ['#0d6efd'],
        xaxis: { categories: @json($monthLabels) },
        yaxis: { labels: { formatter: val => Math.round(val) } },
        dataLabels: { enabled: false },
        grid: { borderColor: '#f1f1f1' },
        tooltip: { y: { formatter: val => val + ' orders' } }
    }).render();

    // ── Orders by Modality (donut chart) ──────────────────────
    @php
        $modalityLabels = $ordersByCategory->pluck('name')->toArray();
        $modalityCounts = $ordersByCategory->pluck('count')->toArray();
    @endphp
    new ApexCharts(document.querySelector('#modalityChart'), {
        series: @json($modalityCounts),
        labels: @json($modalityLabels),
        chart: { type: 'donut', height: 220 },
        legend: { position: 'bottom', fontSize: '12px' },
        dataLabels: { enabled: false },
        colors: ['#0d6efd','#0dcaf0','#198754','#ffc107','#dc3545'],
        plotOptions: {
            pie: { donut: { size: '60%', labels: {
                show: true,
                total: { show: true, label: 'Total', formatter: w => w.globals.seriesTotals.reduce((a,b) => a+b, 0) }
            }}}
        },
        tooltip: { y: { formatter: val => val + ' orders' } }
    }).render();

});
</script>
@endcan
@endpush
