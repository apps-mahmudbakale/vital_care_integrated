<div>
    <div class="table-responsive">
        <table class="table table-hover border-top">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Clinic</th>
                    <th>Appt. Type</th>
                    <th>Specialty</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->date)->format('d M Y') }}</td>
                    <td><span class="badge bg-{{ $item->type == 'Visit' ? 'primary' : 'secondary' }}">{{ $item->type }}</span></td>
                    <td>{{ $item->clinic->name ?? '-' }}</td>
                    <td>{{ $item->appointmentType->name ?? '-' }}</td>
                    <td>{{ $item->specialty->name ?? '-' }}</td>
                
                    <td>
                        @if($item->type == 'Visit')
                            <span class="badge bg-label-success">Visit ({{ $item->appointment->status ?? 'Completed' }})</span>
                        @else
                            <span class="badge bg-label-info">Appt: {{ $item->status }}</span>
                        @endif
                    </td>
                    <td>
                        @if($item->type == 'Visit')
                        @php
                            $isCharted   = $item->status === 'completed' && $item->charted_at;
                            $withinWindow = $isCharted && now()->diffInHours($item->charted_at, false) <= 3;
                            $consultPaid = isset($consultPaidIds[$item->appointment_id]);
                        @endphp
                        <div class="d-inline-block">
                            <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                              <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end m-0">
                                @if(!$isCharted)
                                    @if($consultPaid)
                                        <a data-bs-toggle="modal" data-bs-target="#global-modal" data-url="{{ route('app.checkins.complaint', $item->id) }}"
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
                                    <a data-bs-toggle="modal" data-bs-target="#global-modal" data-url="{{ route('app.checkins.complaint', $item->id) }}"
                                        class="dropdown-item">
                                        <i class="ti tabler-edit me-1"></i> Edit Chart
                                    </a>
                                @else
                                    <span class="dropdown-item text-muted disabled">
                                        <i class="ti tabler-lock me-1"></i> Chart Locked
                                    </span>
                                @endif
                                <a data-bs-toggle="modal"
                                   data-bs-target="#global-modal"
                                   data-url="{{ route('app.checkins.view', $item->id) }}"
                                    class="dropdown-item">
                                    <i class="ti tabler-eye me-1"></i> View
                                </a>
                            </div>
                        </div>
                        @else
                           <span class="text-muted small">N/A</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">No history found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
