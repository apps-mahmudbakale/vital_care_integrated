<div>
    <div class="table-responsive">
        <table class="table table-hover border-top">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Clinic</th>
                    <th>Type</th>
                    <th>Specialty</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->check_in_date)->format('d M Y') }}</td>
                    <td>{{ $item->clinic->name ?? '-' }}</td>
                    <td>{{ $item->appointmentType->name ?? '-' }}</td>
                    <td>{{ $item->specialty->name ?? '-' }}</td>
                    <td>
                        @if($item->status === 'completed')
                            <span class="badge bg-label-success"><i class="ti tabler-circle-check me-1"></i>Concluded</span>
                        @elseif($item->status === 'cancelled')
                            <span class="badge bg-label-danger"><i class="ti tabler-x me-1"></i>Cancelled</span>
                        @else
                            <span class="badge bg-label-warning"><i class="ti tabler-clock me-1"></i>In Progress</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $isCharted    = $item->status === 'completed' && $item->charted_at;
                            $isCancelled  = $item->status === 'cancelled';
                            $withinWindow = $isCharted && now()->diffInHours($item->charted_at, false) <= 3;
                            $consultPaid  = isset($consultPaidIds[$item->appointment_id]);
                        @endphp
                        <div class="d-inline-block">
                            <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end m-0">
                                @can('chart-patients')
                                @if($isCancelled)
                                @elseif(!$isCharted)
                                    @if($consultPaid)
                                        <a data-bs-toggle="modal" data-bs-target="#global-modal"
                                            data-url="{{ route('app.checkins.complaint', $item->id) }}"
                                            class="dropdown-item">
                                            <i class="ti tabler-clipboard-text me-1"></i> Chart
                                        </a>
                                    @else
                                        <span class="dropdown-item text-muted" style="cursor:not-allowed;"
                                              title="Consultation fee unpaid — clear billing first">
                                            <i class="ti tabler-lock me-1 text-danger"></i> Chart
                                            <small class="d-block text-danger" style="font-size:0.7rem;">Fee unpaid</small>
                                        </span>
                                    @endif
                                @elseif($withinWindow)
                                    <a data-bs-toggle="modal" data-bs-target="#global-modal"
                                        data-url="{{ route('app.checkins.complaint', $item->id) }}"
                                        class="dropdown-item">
                                        <i class="ti tabler-edit me-1"></i> Edit Chart
                                    </a>
                                @else
                                    <span class="dropdown-item text-muted disabled">
                                        <i class="ti tabler-lock me-1"></i> Chart Locked
                                    </span>
                                @endif
                                @endcan

                                <a data-bs-toggle="modal"
                                   data-bs-target="#global-modal"
                                   data-url="{{ route('app.checkins.view', $item->id) }}"
                                   class="dropdown-item">
                                    View
                                </a>

                                @if($isCharted && !$isCancelled)
                                <a href="{{ route('app.checkins.print', $item->id) }}"
                                   target="_blank"
                                   class="dropdown-item">
                                 Print
                                </a>
                                @endif

                                @if(!$isCharted && !in_array($item->status, ['cancelled', 'concluded']))
                                <a href="javascript:void(0)"
                                   class="dropdown-item text-warning cancel-visit-btn"
                                   data-id="{{ $item->id }}"
                                   data-patient="{{ $item->patient?->user?->FullName() ?? 'Patient' }}">
                                    Cancel
                                </a>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">No visits found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.cancel-visit-btn');
            if (!btn) return;

            e.preventDefault();
            const id = btn.dataset.id;
            const patient = btn.dataset.patient;

            Swal.fire({
                title: 'Cancel Visit?',
                html: `Cancel the visit for <strong>${patient}</strong>? The consultation charge will be voided and any payment refunded.`,
                input: 'textarea',
                inputLabel: 'Reason',
                inputPlaceholder: 'Why is this visit being cancelled?',
                inputAttributes: { maxlength: 500 },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Cancel Visit',
                confirmButtonColor: '#d33',
                customClass: {
                    confirmButton: 'btn btn-danger me-3',
                    cancelButton:  'btn btn-label-secondary'
                },
                buttonsStyling: false,
                inputValidator: (value) => (!value || !value.trim()) ? 'Please provide a reason.' : undefined,
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.call('cancelVisit', id, result.value);
                }
            });
        });
    </script>
</div>
