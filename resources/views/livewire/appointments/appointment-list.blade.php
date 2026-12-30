<div wire:ignore.self>
    <div class="position-relative" wire:loading.class="opacity-50" style="transition:opacity .15s ease">
    <div wire:loading class="position-absolute top-50 start-50 translate-middle" style="z-index:20">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>
    </div>
    <div class="card h-100 shadow-sm border-0">
        <div class="card-header d-flex justify-content-between align-items-md-center flex-column flex-md-row gap-3">
            <h5 class="card-title mb-0 fw-bold">Appointments Management</h5>
            <div class="d-flex align-items-center gap-2">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary btn-sm {{ $view === 'calendar' ? 'active' : '' }}" wire:click="toggleView('calendar')">
                        <i class="ti tabler-calendar me-1"></i> Calendar
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm {{ $view === 'list' ? 'active' : '' }}" wire:click="toggleView('list')">
                        <i class="ti tabler-list me-1"></i> List
                    </button>
                </div>
                <button class="btn btn-primary btn-sm waves-effect waves-light" 
                        data-bs-toggle="modal" 
                        data-bs-target="#global-modal" 
                        data-url="{{ route('app.appointments.create') }}">
                    <i class="ti tabler-plus me-1"></i> New Appointment
                </button>
            </div>
        </div>

        <div class="card-body pt-0">
            <!-- Calendar View - FULL SPACE -->
            @if($view === 'calendar')
                <div wire:ignore id="calendar-container" class="mt-4" style="min-height: 700px;">
                    <div id="calendar"></div>
                </div>

                {{-- Appointment Detail Modal (calendar click) --}}
                <div class="modal fade" id="appointmentDetailModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-md">
                        <div class="modal-content">
                            <div class="modal-header" id="apptModalHeader">
                                <h5 class="modal-title fw-bold" id="apptModalTitle">Appointment Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body px-4 py-3">
                                <div class="d-flex align-items-center mb-3 gap-3">
                                    <div class="avatar avatar-md">
                                        <span class="avatar-initial rounded-circle bg-label-primary fw-bold" id="apptAvatarInitials"></span>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fs-6" id="apptPatientName"></div>
                                        <small class="text-muted" id="apptHospitalNo"></small>
                                    </div>
                                    <span class="badge ms-auto" id="apptStatusBadge"></span>
                                </div>

                                <hr class="my-2">

                                <div class="row g-2 small">
                                    <div class="col-6">
                                        <div class="text-muted mb-1"><i class="ti tabler-clock me-1"></i>Start</div>
                                        <div class="fw-medium" id="apptStart"></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted mb-1"><i class="ti tabler-clock-off me-1"></i>End</div>
                                        <div class="fw-medium" id="apptEnd"></div>
                                    </div>
                                    <div class="col-6 mt-2">
                                        <div class="text-muted mb-1"><i class="ti tabler-stethoscope me-1"></i>Type</div>
                                        <div class="fw-medium" id="apptType"></div>
                                    </div>
                                    <div class="col-6 mt-2">
                                        <div class="text-muted mb-1"><i class="ti tabler-building-hospital me-1"></i>Clinic</div>
                                        <div class="fw-medium" id="apptClinic"></div>
                                    </div>
                                    <div class="col-6 mt-2">
                                        <div class="text-muted mb-1"><i class="ti tabler-microscope me-1"></i>Specialty</div>
                                        <div class="fw-medium" id="apptSpecialty"></div>
                                    </div>
                                    <div class="col-6 mt-2">
                                        <div class="text-muted mb-1"><i class="ti tabler-refresh me-1"></i>Visit Type</div>
                                        <div class="fw-medium" id="apptFollowUp"></div>
                                    </div>
                                    <div class="col-12 mt-2">
                                        <div class="text-muted mb-1"><i class="ti tabler-user me-1"></i>Scheduled By</div>
                                        <div class="fw-medium" id="apptCreator"></div>
                                    </div>
                                    <div class="col-12 mt-2" id="apptConsultFeeRow">
                                        <div class="text-muted mb-1"><i class="ti tabler-receipt me-1"></i>Consultation Fee</div>
                                        <div class="fw-semibold text-primary" id="apptConsultFee"></div>
                                    </div>
                                </div>

                                <div class="mt-3" id="apptNotesRow" style="display:none;">
                                    <div class="text-muted small mb-1"><i class="ti tabler-notes me-1"></i>Notes</div>
                                    <div class="p-2 rounded bg-light small" id="apptNotes"></div>
                                </div>
                            </div>
                            <div class="modal-footer gap-2">
                                <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                {{-- Edit button — shown only if the current user created the appointment --}}
                                <button type="button" id="apptEditBtn" class="btn btn-warning btn-sm d-none">
                                    <i class="ti tabler-edit me-1"></i> Edit
                                </button>
                                {{-- Start Visit — hidden once already checked in --}}
                                <button type="button" id="apptStartVisitBtn" class="btn btn-success btn-sm d-none">
                                    <i class="ti tabler-player-play me-1"></i> Start Visit
                                </button>
                                {{-- Cancel — hidden once charted or already cancelled/completed --}}
                                <button type="button" id="apptCancelBtn" class="btn btn-label-danger btn-sm d-none">
                                    <i class="ti tabler-x me-1"></i> Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- List View - FULL SPACE -->
            @if($view === 'list')
                <div class="row g-3 mb-4 mt-2">
                    <div class="col-md-5">
                        <div class="input-group input-group-merge">
                            <span class="input-group-text"><i class="ti tabler-search"></i></span>
                            <input type="text" class="form-control" wire:model.live.debounce.300ms="search" placeholder="Search by Patient Name or Hospital Number...">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" wire:model.live="status_filter">
                            <option value="">All Statuses</option>
                            <option value="Scheduled">Scheduled</option>
                            <option value="Checked-in">Checked-in</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" wire:model.live="perPage" aria-label="Rows per page">
                            <option value="10">10 / page</option>
                            <option value="25">25 / page</option>
                            <option value="50">50 / page</option>
                            <option value="100">100 / page</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover border-top">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>
                                    <span class="dt-column-title" role="button" wire:click="setSortBy('start_at')" style="cursor:pointer">
                                        Timing
                                        @if($sortBy === 'start_at')
                                            <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                                        @endif
                                    </span>
                                </th>
                                <th>Details</th>
                                <th>
                                    <span class="dt-column-title" role="button" wire:click="setSortBy('status')" style="cursor:pointer">
                                        Status
                                        @if($sortBy === 'status')
                                            <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                                        @endif
                                    </span>
                                </th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($appointments as $appointment)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-sm me-2">
                                                <span class="avatar-initial rounded-circle bg-label-primary">
                                                    {{ substr($appointment->patient?->user?->firstname ?? '', 0, 1) }}{{ substr($appointment->patient?->user?->lastname ?? '', 0, 1) }}
                                                </span>
                                            </div>
                                            <div>
                                                <div class="fw-medium text-heading">{{ trim(($appointment->patient?->user?->firstname ?? '').' '.($appointment->patient?->user?->lastname ?? '')) ?: '—' }}</div>
                                                <small class="text-muted">{{ $appointment->patient?->hospital_no ?? '—' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($appointment->is_all_day)
                                            <span class="badge bg-label-info mb-1">All Day</span><br>
                                        @endif
                                        <div class="small fw-medium">{{ $appointment->start_at->format('M j, Y') }}</div>
                                        <div class="small text-muted">{{ $appointment->start_at->format('h:i A') }} - {{ $appointment->end_at->format('h:i A') }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-medium">{{ $appointment->appointmentType?->name ?? '—' }}</div>
                                        <div class="small text-muted">{{ $appointment->clinic?->name ?? '—' }} | {{ $appointment->specialty?->name ?? '—' }}</div>
                                    </td>
                                    <td>
                                        @php
                                            $statusClass = match($appointment->status) {
                                                'Scheduled' => 'bg-label-primary',
                                                'Checked-in' => 'bg-label-info',
                                                'In Progress' => 'bg-label-warning',
                                                'Completed' => 'bg-label-success',
                                                'Cancelled' => 'bg-label-danger',
                                                default => 'bg-label-secondary'
                                            };
                                        @endphp
                                        <span class="badge {{ $statusClass }}">{{ $appointment->status }}</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown">
                                                <i class="ti tabler-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                @php
                                                    $checkIn = $appointment->checkIn;
                                                    $isCharted = $checkIn?->status === 'completed';
                                                    $canEdit = $isCharted && $checkIn->charted_at && now()->diffInHours($checkIn->charted_at, false) <= 3;
                                                    $hasCheckIn  = !is_null($checkIn);
                                                    $consultPaid = isset($consultPaidIds[$appointment->id]);
                                                @endphp

                                                {{-- Chart / Edit Chart --}}
                                                @can('chart-patients')
                                                @if(!$isCharted && $hasCheckIn)
                                                    @if($consultPaid)
                                                        <li>
                                                            <a data-bs-toggle="modal" data-bs-target="#global-modal" data-url="{{ route('app.checkins.complaint', $checkIn->id) }}" class="dropdown-item"
                                                                <i class="ti tabler-notes-medical me-1"></i> Chart
                                                            </a>
                                                        </li>
                                                    @else
                                                        <li>
                                                            <span class="dropdown-item text-muted" style="cursor:not-allowed;"
                                                                  title="Consultation fee unpaid — clear billing first">
                                                                <i class="ti tabler-lock me-1 text-danger"></i> Chart
                                                                <small class="d-block text-danger" style="font-size:0.7rem;">Fee unpaid</small>
                                                            </span>
                                                        </li>
                                                    @endif
                                                @elseif($isCharted && $canEdit)
                                                    <li>
                                                        <a data-bs-toggle="modal" data-bs-target="#global-modal" data-url="{{ route('app.checkins.complaint', $checkIn->id) }}" class="dropdown-item text-warning">
                                                            <i class="ti tabler-edit me-1"></i> Edit Chart
                                                            <small class="text-muted d-block" style="font-size:0.7rem;">
                                                                Editable for {{ 3 - (int) now()->diffInHours($checkIn->charted_at, false) }}h more
                                                            </small>
                                                        </a>
                                                    </li>
                                                @elseif($isCharted)
                                                    <li>
                                                        <span class="dropdown-item text-muted disabled">
                                                            <i class="ti tabler-lock me-1"></i> Chart Locked
                                                        </span>
                                                    </li>
                                                @endif
                                                @endcan

                                                {{-- View Chart --}}
                                                @if($hasCheckIn)
                                                    <li>
                                                        <a data-bs-toggle="modal" data-bs-target="#global-modal" data-url="{{ route('app.checkins.complaint', $checkIn->id) }}{{ $isCharted && !$canEdit ? '?view=1' : '' }}" class="dropdown-item">
                                                            <i class="ti tabler-eye me-1"></i> View Chart
                                                        </a>
                                                    </li>
                                                @endif

                                                <li><hr class="dropdown-divider"></li>

                                                {{-- Edit — only for the creator --}}
                                                @if($appointment->created_by === auth()->id())
                                                    <li>
                                                        <a class="dropdown-item" href="#"
                                                           data-bs-toggle="modal"
                                                           data-bs-target="#global-modal"
                                                           data-url="{{ route('app.appointments.edit', $appointment->id) }}">
                                                            <i class="ti tabler-edit me-1"></i> Edit Appointment
                                                        </a>
                                                    </li>
                                                @endif

                                                <li><a class="dropdown-item" href="javascript:void(0)" wire:click="checkIn({{ $appointment->id }})">
                                                    <i class="ti tabler-user-check me-1"></i> Check-in
                                                </a></li>
                                                <li><a class="dropdown-item" href="javascript:void(0)" wire:click="updateStatus({{ $appointment->id }}, 'Completed')">
                                                    <i class="ti tabler-check me-1"></i> Mark Completed
                                                </a></li>
                                                @if(!in_array($appointment->status, ['Cancelled', 'Completed']) && !$isCharted)
                                                <li><a class="dropdown-item text-warning" href="javascript:void(0)" data-cancel-appt="{{ $appointment->id }}">
                                                    <i class="ti tabler-x me-1"></i> Cancel
                                                </a></li>
                                                @endif
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="confirm('Are you sure?') || event.stopImmediatePropagation()" wire:click="delete({{ $appointment->id }})">
                                                    <i class="ti tabler-trash me-1"></i> Delete
                                                </a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <div class="mb-3"><i class="ti tabler-calendar-off icon-lg opacity-50"></i></div>
                                        No appointments found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-4">
                    <div class="text-muted small">
                        Showing {{ $appointments->firstItem() ?? 0 }} to {{ $appointments->lastItem() ?? 0 }} of {{ $appointments->total() }} entries
                    </div>
                    {{ $appointments->links() }}
                </div>
            @endif
        </div>
    </div>
    </div>



    @push('css')
        <link rel="stylesheet" href="{{ asset('assets/vendor/libs/fullcalendar/fullcalendar.css') }}" />
        <style>
            .fc .fc-button-primary {
                background-color: #7367f0 !important;
                border-color: #7367f0 !important;
            }
            .fc .fc-button-primary:hover {
                background-color: #6e6b7b !important;
                border-color: #6e6b7b !important;
            }
            .fc .fc-toolbar-title {
                font-size: 1.25rem !important;
                font-weight: 600;
            }
            .fc .fc-event {
                cursor: pointer;
                padding: 2px 5px;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ asset('assets/vendor/libs/fullcalendar/index.global.min.js') }}"></script>

        <script>
            document.addEventListener('livewire:init', () => {
                let calendarEl = document.getElementById('calendar');
                let calendar = null;

                function initCalendar() {
                    if (!calendarEl) return;
                    if (typeof FullCalendar === 'undefined') {
                        console.error('FullCalendar not loaded');
                        return;
                    }

                    if (calendar) {
                        calendar.destroy();
                    }

                    calendar = new FullCalendar.Calendar(calendarEl, {
                        initialView: 'dayGridMonth',
                        headerToolbar: {
                            left: 'prev,next today',
                            center: 'title',
                            right: 'dayGridMonth,timeGridWeek,timeGridDay'
                        },
                        height: 'auto', // Takes full available height
                        editable: true,
                        selectable: true,
                        events: '{{ route("app.appointments.events") }}',
                        eventClick: function(info) {
                            info.jsEvent.preventDefault();

                            const p  = info.event.extendedProps;
                            const id = info.event.id;
                            const currentUserId = @js(auth()->id());
                            const editUrl = '{{ route("app.appointments.edit", ":id") }}'.replace(':id', id);

                            const statusColors = {
                                'Scheduled':  { bg: '#7367f0', text: '#fff' },
                                'Checked-in': { bg: '#00bad1', text: '#fff' },
                                'In Progress':{ bg: '#ff9f43', text: '#fff' },
                                'Completed':  { bg: '#28c76f', text: '#fff' },
                                'Cancelled':  { bg: '#ea5455', text: '#fff' },
                            };
                            const color = statusColors[p.status] || { bg: '#a8aaae', text: '#fff' };

                            // Header accent
                            document.getElementById('apptModalHeader').style.borderBottom = `3px solid ${color.bg}`;

                            // Avatar initials
                            const names   = p.patient_name.split(' ');
                            const initials = names.length >= 2
                                ? names[0][0] + names[names.length - 1][0]
                                : names[0].substring(0, 2);
                            document.getElementById('apptAvatarInitials').textContent = initials.toUpperCase();

                            // Fields
                            document.getElementById('apptPatientName').textContent   = p.patient_name;
                            document.getElementById('apptHospitalNo').textContent    = 'ID: ' + p.hospital_no;
                            document.getElementById('apptStart').textContent         = p.is_all_day ? 'All Day' : p.start_formatted;
                            document.getElementById('apptEnd').textContent           = p.is_all_day ? 'All Day' : p.end_formatted;
                            document.getElementById('apptType').textContent          = p.appointment_type;
                            document.getElementById('apptClinic').textContent        = p.clinic;
                            document.getElementById('apptSpecialty').textContent     = p.specialty;
                            document.getElementById('apptFollowUp').textContent      = p.is_follow_up ? 'Follow-Up' : 'New Visit';
                            document.getElementById('apptCreator').textContent       = p.creator_name;

                            // Status badge
                            const badge = document.getElementById('apptStatusBadge');
                            badge.textContent      = p.status;
                            badge.style.background = color.bg;
                            badge.style.color      = color.text;

                            // Consultation fee
                            const feeRow = document.getElementById('apptConsultFeeRow');
                            const feeEl  = document.getElementById('apptConsultFee');
                            if (p.consult_price && p.consult_price > 0) {
                                feeEl.textContent = '₦' + parseFloat(p.consult_price).toLocaleString('en-NG', { minimumFractionDigits: 2 });
                                feeRow.style.display = '';
                            } else {
                                feeEl.textContent = '₦0.00';
                                feeRow.style.display = '';
                            }

                            // Notes
                            const notesRow = document.getElementById('apptNotesRow');
                            if (p.notes && p.notes.trim() !== '') {
                                document.getElementById('apptNotes').textContent = p.notes;
                                notesRow.style.display = '';
                            } else {
                                notesRow.style.display = 'none';
                            }

                            // Edit button — only visible if current user created this appointment
                            const editBtn = document.getElementById('apptEditBtn');
                            // Clone to remove any stacked old listeners
                            const newEditBtn = editBtn.cloneNode(true);
                            editBtn.parentNode.replaceChild(newEditBtn, editBtn);

                            if (parseInt(p.created_by_id) === parseInt(currentUserId)) {
                                newEditBtn.classList.remove('d-none');
                                newEditBtn.addEventListener('click', function () {
                                    // 1. Close the detail modal
                                    const detailModal = bootstrap.Modal.getInstance(document.getElementById('appointmentDetailModal'));
                                    if (detailModal) detailModal.hide();

                                    // 2. Load edit form into global-modal exactly like the layout's AJAX loader does
                                    const globalModal = $('#global-modal');
                                    globalModal.find('.modal-content').html(
                                        '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"></div></div>'
                                    );
                                    $.get(editUrl, function (html) {
                                        globalModal.find('.modal-content').html(html);
                                    }).fail(function () {
                                        globalModal.find('.modal-content').html(
                                            '<div class="alert alert-danger m-3">Failed to load the edit form.</div>'
                                        );
                                    });

                                    // 3. Show it
                                    globalModal.modal('show');
                                });
                            } else {
                                newEditBtn.classList.add('d-none');
                            }

                            // Start Visit button — only when status is Scheduled and not yet checked in
                            const startBtn = document.getElementById('apptStartVisitBtn');
                            const canStart = (p.status === 'Scheduled' || p.status === 'Checked-in') && !p.has_checkin;
                            if (canStart) {
                                startBtn.classList.remove('d-none');
                                // Remove any old listener to avoid stacking
                                const newBtn = startBtn.cloneNode(true);
                                startBtn.parentNode.replaceChild(newBtn, startBtn);

                                newBtn.addEventListener('click', function() {
                                    const feeText = p.consult_price > 0
                                        ? `<br><br><strong>Consultation fee of ₦${parseFloat(p.consult_price).toLocaleString('en-NG', { minimumFractionDigits: 2 })} will be billed to the patient.</strong>`
                                        : '';

                                    Swal.fire({
                                        title: 'Start Visit?',
                                        html: `Start visit for <strong>${p.patient_name}</strong>?${feeText}`,
                                        icon: 'question',
                                        showCancelButton: true,
                                        confirmButtonText: 'Yes, Start Visit',
                                        customClass: {
                                            confirmButton: 'btn btn-success me-3',
                                            cancelButton:  'btn btn-label-secondary'
                                        },
                                        buttonsStyling: false
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            const detailModal = bootstrap.Modal.getInstance(document.getElementById('appointmentDetailModal'));
                                            if (detailModal) detailModal.hide();
                                            @this.call('checkIn', id);
                                        }
                                    });
                                });
                            } else {
                                startBtn.classList.add('d-none');
                            }

                            // Cancel button — only before the visit is charted
                            const cancelBtn = document.getElementById('apptCancelBtn');
                            const canCancel = !['Cancelled', 'Completed', 'completed'].includes(p.status) && !p.is_charted;
                            if (canCancel) {
                                cancelBtn.classList.remove('d-none');
                                const newCancelBtn = cancelBtn.cloneNode(true);
                                cancelBtn.parentNode.replaceChild(newCancelBtn, cancelBtn);

                                newCancelBtn.addEventListener('click', function() {
                                    Swal.fire({
                                        title: 'Cancel Appointment?',
                                        html: `Cancel the appointment for <strong>${p.patient_name}</strong>? The consultation charge will be voided${p.consult_price > 0 ? ' and any payment refunded' : ''}.`,
                                        input: 'textarea',
                                        inputLabel: 'Reason',
                                        inputPlaceholder: 'Why is this appointment being cancelled?',
                                        inputAttributes: { maxlength: 500 },
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonText: 'Yes, Cancel',
                                        confirmButtonColor: '#d33',
                                        customClass: {
                                            confirmButton: 'btn btn-danger me-3',
                                            cancelButton:  'btn btn-label-secondary'
                                        },
                                        buttonsStyling: false,
                                        inputValidator: (value) => (!value || !value.trim()) ? 'Please provide a reason.' : undefined,
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            const detailModal = bootstrap.Modal.getInstance(document.getElementById('appointmentDetailModal'));
                                            if (detailModal) detailModal.hide();
                                            @this.call('cancel', id, result.value);
                                        }
                                    });
                                });
                            } else {
                                cancelBtn.classList.add('d-none');
                            }

                            const modal = new bootstrap.Modal(document.getElementById('appointmentDetailModal'));
                            modal.show();
                        },
                        eventDrop: function(info) {
                            @this.dispatch('updateAppointment', {
                                id: info.event.id,
                                start: info.event.startStr,
                                end: info.event.endStr || info.event.startStr
                            });
                        },
                        eventResize: function(info) {
                            @this.dispatch('updateAppointment', {
                                id: info.event.id,
                                start: info.event.startStr,
                                end: info.event.endStr
                            });
                        }
                    });

                    calendar.render();
                }

                // Init on page load if calendar is active
                if (@js($view) === 'calendar') {
                    setTimeout(initCalendar, 200);
                }

                // Handle view switching
                Livewire.on('toggle-view', (view) => {
                    if (view === 'calendar') {
                        setTimeout(() => {
                            initCalendar();
                            window.dispatchEvent(new Event('resize'));
                        }, 200);
                    }
                    // No action needed for list view - calendar is hidden by Blade
                });

                Livewire.on('refreshCalendar', () => {
                    if (calendar) {
                        calendar.refetchEvents();
                    } else if (@js($view) === 'calendar') {
                        setTimeout(initCalendar, 300);
                    }
                });

                Livewire.on('hide-appointment-modal', () => {
                    const modalEl = document.getElementById('appointmentModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    if (calendar) calendar.refetchEvents();
                });

                Livewire.on('confirm-checkin', (data) => {
                    Swal.fire({
                        title: 'Start Visit?',
                        text: `Would you like to start the visit for ${data.patient} now?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, Start Visit',
                        customClass: {
                            confirmButton: 'btn btn-primary me-3',
                            cancelButton: 'btn btn-label-secondary'
                        },
                        buttonsStyling: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            @this.call('checkIn', data.id);
                        }
                    });
                });
            });

            // List-view cancel — prompt for a reason, then cancel via Livewire
            $(document).on('click', '[data-cancel-appt]', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const id = $(this).data('cancel-appt');
                Swal.fire({
                    title: 'Cancel Appointment?',
                    text: 'The consultation charge will be voided and any payment refunded.',
                    input: 'textarea',
                    inputLabel: 'Reason',
                    inputPlaceholder: 'Why is this appointment being cancelled?',
                    inputAttributes: { maxlength: 500 },
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Cancel',
                    confirmButtonColor: '#d33',
                    customClass: {
                        confirmButton: 'btn btn-danger me-3',
                        cancelButton:  'btn btn-label-secondary'
                    },
                    buttonsStyling: false,
                    inputValidator: (value) => (!value || !value.trim()) ? 'Please provide a reason.' : undefined,
                }).then((result) => {
                    if (result.isConfirmed) {
                        @this.call('cancel', id, result.value);
                    }
                });
            });
        </script>
    @endpush
</div>