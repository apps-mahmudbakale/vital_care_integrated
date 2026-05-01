<div class="modal-header border-bottom pb-3">
    <h5 class="modal-title fw-bold">Appointment Details</h5>
    <div class="d-flex align-items-center">
        @if($appointment->status !== 'Completed' && $appointment->status !== 'Cancelled' && $appointment->status !== 'Checked-in')
            <button type="button" class="btn btn-sm btn-outline-primary me-3" onclick="$('#global-modal .modal-content').html('<div class=\'d-flex justify-content-center p-5\'><div class=\'lds-ripple lds-ring dark\'><div></div><div></div><div></div><div></div></div></div>').load('{{ route('app.appointments.edit', $appointment->id) }}');">
                <i class="ti tabler-edit me-1"></i> Edit
            </button>
        @endif
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
</div>
<div class="modal-body pt-3">
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label text-muted mb-1">Patient</label>
            <div class="fw-bold">{{ $appointment->patient->user->firstname ?? '' }} {{ $appointment->patient->user->lastname ?? '' }}</div>
            <div class="small text-muted">{{ $appointment->patient->hospital_no ?? '' }}</div>
        </div>
        <div class="col-md-6">
            <label class="form-label text-muted mb-1">Status</label>
            <div>
                <span class="badge bg-label-primary">{{ $appointment->status }}</span>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label text-muted mb-1">Timing</label>
            <div class="fw-bold">{{ $appointment->start_at ? $appointment->start_at->format('M j, Y h:i A') : 'N/A' }}</div>
            <div class="small text-muted">End: {{ $appointment->end_at ? $appointment->end_at->format('M j, Y h:i A') : 'N/A' }}</div>
        </div>
        <div class="col-md-6">
            <label class="form-label text-muted mb-1">Type & Location</label>
            <div class="fw-bold">{{ $appointment->appointmentType->name ?? 'N/A' }}</div>
            <div class="small text-muted">{{ $appointment->clinic->name ?? 'N/A' }} | {{ $appointment->specialty->name ?? '' }}</div>
        </div>
        @if($appointment->notes)
        <div class="col-12 mt-3">
            <label class="form-label text-muted mb-1">Notes</label>
            <div class="p-3 bg-lighter rounded border">
                {{ $appointment->notes }}
            </div>
        </div>
        @endif
    </div>
</div>
<div class="modal-footer border-top pt-3 d-flex justify-content-between">
    <div>
        @if($appointment->status !== 'Completed' && $appointment->status !== 'Cancelled' && $appointment->status !== 'Checked-in')
            <button type="button" class="btn btn-primary" onclick="document.querySelector('#global-modal .btn-close').click(); Livewire.dispatch('triggerCheckIn', { id: {{ $appointment->id }} });">
                <i class="ti tabler-user-check me-1"></i> Start Visit
            </button>
            <button type="button" class="btn btn-warning text-white" onclick="document.querySelector('#global-modal .btn-close').click(); alert('To reschedule, please drag and drop the appointment block directly on the calendar to your desired date and time.');">
                <i class="ti tabler-calendar-time me-1"></i> Reschedule
            </button>
            <button type="button" class="btn btn-danger" onclick="if(confirm('Are you sure you want to cancel this appointment?')) { document.querySelector('#global-modal .btn-close').click(); Livewire.dispatch('triggerCancel', { id: {{ $appointment->id }} }); }">
                <i class="ti tabler-x me-1"></i> Cancel
            </button>
        @endif
    </div>
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
</div>
