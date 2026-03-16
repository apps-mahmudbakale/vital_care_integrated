@extends('layouts.app')

@section('title', 'Procedures')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">Total Procedures</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ App\Models\ProcedureOrder::count() }}</h4>
                            </div>
                            <small class="mb-0 text-body">Historical</small>
                        </div>
                        <span class="badge bg-label-primary rounded p-2">
                            <i class="icon-base ti tabler-activity icon-lg"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">Active Procedures</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ App\Models\ProcedureOrder::where('status', 'in_progress')->count() }}</h4>
                            </div>
                            <small class="mb-0 text-body">In Progress</small>
                        </div>
                        <span class="badge bg-label-warning rounded p-2">
                            <i class="icon-base ti tabler-activity icon-lg"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Procedures List Table -->
    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Procedure Orders</h5>
            </div>
            
            <!-- Tabs -->
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'pending' ? 'active' : '' }}" 
                       href="{{ route('app.procedure-orders.index', array_merge(request()->query(), ['status' => 'pending'])) }}">
                        <i class="ti tabler-clock me-1"></i> Pending
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'in_progress' ? 'active' : '' }}" 
                       href="{{ route('app.procedure-orders.index', array_merge(request()->query(), ['status' => 'in_progress'])) }}">
                        <i class="ti tabler-player-play me-1"></i> In Progress
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'completed' ? 'active' : '' }}" 
                       href="{{ route('app.procedure-orders.index', array_merge(request()->query(), ['status' => 'completed'])) }}">
                        <i class="ti tabler-check me-1"></i> Completed
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'cancelled' ? 'active' : '' }}" 
                       href="{{ route('app.procedure-orders.index', array_merge(request()->query(), ['status' => 'cancelled'])) }}">
                        <i class="ti tabler-x me-1"></i> Cancelled
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <!-- Filters -->
            <form method="GET" action="{{ route('app.procedure-orders.index') }}" class="mb-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by patient name or hospital no..." 
                               value="{{ $search }}">
                    </div>
                    <div class="col-md-3">
                        <select name="procedure_id" class="form-select">
                            <option value="">All Procedures</option>
                            @foreach($procedures as $procedure)
                                <option value="{{ $procedure->id }}" {{ $procedure_id == $procedure->id ? 'selected' : '' }}>
                                    {{ $procedure->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="col-md-5">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="ti tabler-search me-1"></i> Filter
                        </button>
                        <a href="{{ route('app.procedure-orders.index') }}" class="btn btn-label-secondary">
                            <i class="ti tabler-x me-1"></i> Clear
                        </a>
                    </div>
                </div>
            </form>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-hover border-top">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Procedure</th>
                            <th>Ordering Dr.</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($procedureOrders as $order)
                            <tr>
                                <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                                <td>
                                    <div class="d-flex justify-content-start align-items-center user-name">
                                        <div class="avatar-wrapper">
                                            <div class="avatar avatar-sm me-4">
                                                <span class="avatar-initial rounded-circle bg-label-primary">
                                                    {{ substr($order->patient->user->firstname, 0, 1) }}{{ substr($order->patient->user->lastname, 0, 1) }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column">
                                            <a href="{{ route('app.patients.show', $order->patient_id) }}" class="text-heading text-truncate">
                                                <span class="fw-medium">{{ $order->patient->user->FullName() }}</span>
                                            </a>
                                            <small>{{ app(App\Settings\SystemSettings::class)->hospital_number_prefix }}{{ $order->patient->hospital_no }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-medium">{{ $order->procedure->name }}</span>
                                </td>
                                <td>{{ $order->user->firstname }} {{ $order->user->lastname }}</td>
                                <td>
                                    <a href="{{ route('app.procedure-orders.show', $order->id) }}" class="btn btn-sm btn-primary">
                                        <i class="icon-base ti tabler-eye icon-xs me-1"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    No {{ $status }} procedures found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($procedureOrders->hasPages())
            <div class="mt-4">
                {{ $procedureOrders->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
