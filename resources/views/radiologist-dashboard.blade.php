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

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Dashboard</h4>
        <small class="text-muted">{{ now()->format('l, d F Y') }}</small>
    </div>
    <div class="text-muted small">
        <i class="ti tabler-user me-1"></i> {{ auth()->user()->firstname }} {{ auth()->user()->lastname }}
    </div>
</div>

{{-- Stat Cards --}}
<div class="row g-4 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-primary">
                    <i class="ti tabler-clipboard-list text-primary"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ $risStats['assigned'] }}</div>
                    <div class="text-muted small">Total Assigned</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-warning">
                    <i class="ti tabler-hourglass text-warning"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ $risStats['pending'] }}</div>
                    <div class="text-muted small">Pending Reports</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-info">
                    <i class="ti tabler-file-text text-info"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ $risStats['reported'] }}</div>
                    <div class="text-muted small">Reports Made</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-label-success">
                    <i class="ti tabler-circle-check text-success"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold">{{ $risStats['completed'] }}</div>
                    <div class="text-muted small">Completed</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Quick Actions + Assigned Orders --}}
<div class="row g-4">
    {{-- Quick Actions --}}
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h6 class="mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <a href="{{ route('app.ris.orders.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-clipboard-list fs-3 text-primary d-block mb-1"></i>
                            <small>My Orders</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('app.ris.orders.create') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-plus fs-3 text-success d-block mb-1"></i>
                            <small>New Order</small>
                        </a>
                    </div>
                    @if($radiologistProfile)
                    <div class="col-6">
                        <a href="{{ route('app.radiologists.show', $radiologistProfile) }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-wallet fs-3 text-warning d-block mb-1"></i>
                            <small>My Earnings</small>
                        </a>
                    </div>
                    @endif
                    <div class="col-6">
                        <a href="{{ route('app.radiology-requests.index') }}" class="quick-link-card p-3 text-center">
                            <i class="ti tabler-radioactive fs-3 text-secondary d-block mb-1"></i>
                            <small>Radiology Requests</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Assigned Orders --}}
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">My Assigned Orders</h6>
                <a href="{{ route('app.ris.orders.index') }}" class="btn btn-sm btn-label-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ref</th>
                            <th>Patient / Subject</th>
                            <th>Test</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignedOrders as $order)
                        <tr>
                            <td><small class="text-muted">{{ $order->order_ref }}</small></td>
                            <td>
                                @if($order->patient)
                                    {{ $order->patient->user->FullName() }}
                                @else
                                    {{ $order->subject_name ?? 'N/A' }}
                                @endif
                            </td>
                            <td>{{ $order->test?->name ?? 'N/A' }}</td>
                            <td>
                                <span class="badge bg-label-{{ $order->priority == 'Emergency' ? 'danger' : ($order->priority == 'Urgent' ? 'warning' : 'primary') }}">
                                    {{ $order->priority }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $order->status == 'Completed' ? 'success' : ($order->status == 'Reported' ? 'info' : ($order->status == 'Assigned' ? 'warning' : 'secondary')) }}">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('app.ris.orders.show', $order) }}" class="btn btn-sm btn-icon btn-label-primary">
                                    <i class="ti tabler-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No orders assigned yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
