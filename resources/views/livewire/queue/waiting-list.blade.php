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
                        <option value="procedure" {{ $serviceType === 'procedure' ? 'selected' : '' }}>Procedures</option>
                        <option value="pathology" {{ $serviceType === 'pathology' ? 'selected' : '' }}>Pathology</option>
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
            <table class="table table-sm table-hover border-top queue-table">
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
                        <th class="text-end">Actions</th>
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
                                        {{ strtoupper(substr($entry->patient->user?->FullName() ?? '?', 0, 1)) }}
                                    </span>
                                </div>
                                <div>
                                    <span class="fw-medium">{{ $entry->patient->user?->FullName() ?? 'Unknown patient' }}</span>
                                    <div class="text-muted small">{{ $entry->patient->hospital_no ?? 'No hospital no' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-label-primary">{{ $entry->queue_number ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-label-info text-capitalize">{{ $entry->service_label }}</span>
                            @if($entry->service_type === 'consultation')
                                <div class="small fw-medium mt-1">
                                    {{ $entry->specialty_name ?? 'General consultation' }}
                                </div>
                                <div class="small mt-1">
                                    @if(isset($chartUrls[$entry->id]))
                                        <span class="badge bg-label-success">Payment confirmed</span>
                                    @else
                                        <span class="badge bg-label-warning">Payment pending</span>
                                    @endif
                                </div>
                            @elseif($entry->service_type === 'nursing')
                                <div class="small text-muted mt-1">Triage / vital signs</div>
                            @endif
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
                            @if($entry->hold_reason)
                                <div class="small text-muted">{{ $entry->hold_reason }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @can('view-queue')
                            <div class="dropdown">
                                <button type="button"
                                        class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                                        data-bs-toggle="dropdown"
                                        aria-haspopup="true"
                                        aria-expanded="false"
                                        title="Queue actions">
                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    @can('chart-patients')
                                    @if(isset($chartUrls[$entry->id]))
                                        <a class="dropdown-item" href="#"
                                           data-bs-toggle="modal"
                                           data-bs-target="#global-modal"
                                           data-url="{{ $chartUrls[$entry->id] }}">
                                            <i class="icon-base ti tabler-stethoscope icon-xs me-2"></i> Chart
                                        </a>
                                    @endif
                                    @endcan

                                    @if(!in_array($entry->status, ['completed', 'cancelled']))
                                        <a class="dropdown-item" href="#"
                                           data-bs-toggle="modal"
                                           data-bs-target="#global-modal"
                                           data-url="{{ route('app.vitals.create', $entry->patient_id) }}">
                                            <i class="icon-base ti tabler-activity icon-xs me-2"></i> Take Vitals
                                        </a>
                                    @endif

                                    @if($entry->status === 'in_service')
                                        <button type="button" class="dropdown-item queue-action"
                                                data-url="{{ route('app.app.queue.complete', $entry->id) }}"
                                                data-method="POST">
                                            <i class="icon-base ti tabler-check icon-xs me-2"></i> Complete
                                        </button>
                                    @elseif($entry->status === 'on_hold')
                                        <button type="button" class="dropdown-item queue-action"
                                                data-url="{{ route('app.app.queue.release', $entry->id) }}"
                                                data-method="POST">
                                            <i class="icon-base ti tabler-player-play icon-xs me-2"></i> Release
                                        </button>
                                    @endif

                                    @if(in_array($entry->status, ['waiting', 'in_service']))
                                        <button type="button" class="dropdown-item queue-action-reason"
                                                data-url="{{ route('app.app.queue.hold', $entry->id) }}"
                                                data-title="Put Patient On Hold">
                                            <i class="icon-base ti tabler-player-pause icon-xs me-2"></i> Hold
                                        </button>
                                    @endif

                                    @if(!in_array($entry->status, ['completed', 'cancelled']))
                                        <button type="button" class="dropdown-item queue-action-reason text-danger"
                                                data-url="{{ route('app.app.queue.cancel', $entry->id) }}"
                                                data-title="Cancel Queue Entry">
                                            <i class="icon-base ti tabler-x icon-xs me-2"></i> Cancel
                                        </button>
                                    @endif
                                </div>
                            </div>
                            @endcan
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($queueEntries, 'hasMorePages') && $queueEntries->hasMorePages())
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

@push('scripts')
<style>
    .queue-table th,
    .queue-table td {
        padding: 0.35rem 0.5rem;
        vertical-align: middle;
        font-size: 0.8125rem;
    }
    .queue-table .avatar-sm {
        width: 1.75rem;
        height: 1.75rem;
    }
    .queue-table .badge { font-size: 0.6875rem; }
    .queue-table .text-muted.small,
    .queue-table div.small { font-size: 0.6875rem; line-height: 1.15; margin-top: 0.1rem; }
</style>
<script>
(function () {
    'use strict';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

    function post(url, payload) {
        return $.ajax({
            url: url,
            method: 'POST',
            data: Object.assign({ _token: CSRF }, payload || {}),
            dataType: 'json',
        });
    }

    function handle(result, reload) {
        if (result && result.success) {
            if (reload) { window.location.reload(); return; }
            Swal.fire({ icon: 'success', title: 'Done', text: result.message, timer: 1500, showConfirmButton: false });
            setTimeout(() => window.location.reload(), 1500);
        }
    }

    function fail(xhr) {
        const msg = xhr.responseJSON?.error || xhr.responseJSON?.message || 'Unable to update the queue.';
        Swal.fire({ icon: 'error', title: 'Error', text: msg, customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
    }

    $(document).on('click', '.queue-action', function () {
        post($(this).data('url')).done(handle).fail(fail);
    });

    $(document).on('click', '.queue-action-reason', function () {
        const url = $(this).data('url');
        const title = $(this).data('title') || 'Provide a reason';
        Swal.fire({
            title: title,
            input: 'textarea',
            inputLabel: 'Reason',
            inputAttributes: { maxlength: 500 },
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            customClass: { confirmButton: 'btn btn-primary me-2', cancelButton: 'btn btn-label-secondary' },
            buttonsStyling: false,
            inputValidator: (v) => (!v || v.trim().length < 3) ? 'Please provide a reason (at least 3 characters).' : undefined,
        }).then((res) => {
            if (!res.isConfirmed) return;
            post(url, { reason: res.value }).done(handle).fail(fail);
        });
    });
})();
</script>
@endpush
