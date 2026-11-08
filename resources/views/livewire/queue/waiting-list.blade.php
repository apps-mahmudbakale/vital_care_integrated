@extends('layouts.app')

@section('title', 'Waiting List')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Queue /</span> Waiting List
        </h4>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('app.waiting-list') }}" id="queue-filter-form" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Service Type</label>
                    <select name="service_type" class="form-select"
                            onchange="document.getElementById('queue-filter-form').submit()">
                        <option value="all" {{ $serviceType === 'all' ? 'selected' : '' }}>All Services</option>
                        <option value="consultation" {{ $serviceType === 'consultation' ? 'selected' : '' }}>Consultation</option>
                        <option value="nursing" {{ $serviceType === 'nursing' ? 'selected' : '' }}>Nursing</option>
                        <option value="billing" {{ $serviceType === 'billing' ? 'selected' : '' }}>Billing</option>
                        <option value="laboratory" {{ $serviceType === 'laboratory' ? 'selected' : '' }}>Laboratory</option>
                        <option value="pharmacy" {{ $serviceType === 'pharmacy' ? 'selected' : '' }}>Pharmacy</option>
                        <option value="radiology" {{ $serviceType === 'radiology' ? 'selected' : '' }}>Radiology</option>
                        <option value="consumables" {{ $serviceType === 'consumables' ? 'selected' : '' }}>Consumables</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select"
                            onchange="document.getElementById('queue-filter-form').submit()">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                        <option value="waiting" {{ $status === 'waiting' ? 'selected' : '' }}>Waiting</option>
                        <option value="in_service" {{ $status === 'in_service' ? 'selected' : '' }}>In Service</option>
                        <option value="on_hold" {{ $status === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select"
                            onchange="document.getElementById('queue-filter-form').submit()">
                        <option value="">All Priorities</option>
                        <option value="emergency" {{ $priority === 'emergency' ? 'selected' : '' }}>Emergency</option>
                        <option value="high" {{ $priority === 'high' ? 'selected' : '' }}>High</option>
                        <option value="normal" {{ $priority === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="low" {{ $priority === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select"
                            onchange="document.getElementById('queue-filter-form').submit()">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ $departmentId == $department->id ? 'selected' : '' }}>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="Patient or queue no..."
                           value="{{ request('search', '') }}"
                           oninput="clearTimeout(this._t); this._t=setTimeout(()=>document.getElementById('queue-filter-form').submit(),400)">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <a href="{{ route('app.waiting-list') }}" class="btn btn-label-secondary w-100" title="Clear filters">
                        <i class="ti tabler-x"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Queue entries table -->
    @if($queueEntries->isNotEmpty())
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Queue Entries</h5>
            <span class="badge bg-label-primary">{{ $queueEntries->count() }} patient(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Queue No.</th>
                        <th>Service</th>
                        <th>Priority</th>
                        <th>Check-in</th>
                        <th>Waiting</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($queueEntries as $index => $entry)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar avatar-sm">
                                    <span class="avatar-initial rounded-circle bg-label-primary">
                                        {{ strtoupper(substr($entry->patient->FullName() ?? '?', 0, 1)) }}
                                    </span>
                                </div>
                                <div>
                                    <span class="fw-medium">{{ $entry->patient->FullName() }}</span>
                                    <div class="text-muted small">{{ $entry->patient->hospital_no ?? 'No hospital no' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-label-primary">{{ $entry->queue_number ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-label-info text-capitalize">{{ ucfirst($entry->service_type) }}</span>
                        </td>
                        <td>
                            @php
                                $priorityColors = [
                                    'emergency' => 'danger',
                                    'high'     => 'warning',
                                    'normal'   => 'primary',
                                    'low'      => 'secondary',
                                ];
                                $pColor = $priorityColors[$entry->priority] ?? 'secondary';
                            @endphp
                            <span class="badge bg-label-{{ $pColor }} text-capitalize">{{ ucfirst($entry->priority) }}</span>
                        </td>
                        <td>
                            @if($entry->check_in_time)
                                {{ \Carbon\Carbon::parse($entry->check_in_time)->format('H:i') }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if($entry->queue_entry_time)
                                {{ \Carbon\Carbon::parse($entry->queue_entry_time)->diffForHumans() }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $statusColors = [
                                    'waiting'    => 'warning',
                                    'in_service' => 'info',
                                    'on_hold'    => 'secondary',
                                    'completed'  => 'success',
                                    'cancelled'  => 'danger',
                                ];
                                $sColor = $statusColors[$entry->status] ?? 'secondary';
                            @endphp
                            <span class="badge bg-label-{{ $sColor }} text-capitalize">
                                {{ ucfirst(str_replace('_', ' ', $entry->status)) }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($queueEntries->hasMorePages())
        <div class="card-footer px-3 py-2">
            {{ $queueEntries->links() }}
        </div>
        @endif
    </div>
    @else
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="ti tabler-armchair fs-1 text-muted mb-3 d-block"></i>
            <p class="text-muted mb-0">No patients currently waiting in the queue.</p>
        </div>
    </div>
    @endif
</div>
@endsection
