<div class="modal-header border-bottom pb-3">
    <h5 class="modal-title fw-bold">
        <i class="ti tabler-file-text me-2"></i> Progress Report Details
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body pt-4">
    <!-- Header Info -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="d-flex align-items-center">
                <div class="avatar avatar-sm bg-label-primary me-3">
                    <span class="avatar-initial rounded-circle fw-bold">
                        <i class="ti tabler-calendar-event"></i>
                    </span>
                </div>
                <div>
                    <label class="form-label text-muted mb-0 small">Date & Time</label>
                    <div class="fw-bold">{{ $progress->created_at->format('d M Y') }}</div>
                    <div class="small text-muted">{{ $progress->created_at->format('H:i A') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="d-flex align-items-center">
                <div class="avatar avatar-sm bg-label-info me-3">
                    <span class="avatar-initial rounded-circle fw-bold">
                        <i class="ti tabler-user"></i>
                    </span>
                </div>
                <div>
                    <label class="form-label text-muted mb-0 small">Created By</label>
                    <div class="fw-bold">{{ $progress->user->FullName() }}</div>
                    <div class="small text-muted">{{ $progress->user->roles->first()?->name ?? 'User' }}</div>
                </div>
            </div>
        </div>
    </div>

    <hr class="my-3">

    <!-- Progress Note Section -->
    <div class="mb-4">
        <div class="d-flex align-items-center mb-3">
            <div class="badge bg-label-primary me-2">
                <i class="ti tabler-notes me-1"></i> Progress Note
            </div>
        </div>
        <div class="p-3 bg-lighter rounded border border-light">
            <div class="text-wrap" style="white-space: pre-wrap; line-height: 1.6;">
                {!! $progress->note !!}
            </div>
        </div>
    </div>

    <!-- Treatment Plan Section -->
    @if($progress->treatment_plan)
    <div class="mb-4">
        <div class="d-flex align-items-center mb-3">
            <div class="badge bg-label-success me-2">
                <i class="ti tabler-stethoscope me-1"></i> Treatment Plan
            </div>
        </div>
        <div class="p-3 bg-lighter rounded border border-light">
            <div class="text-wrap" style="white-space: pre-wrap; line-height: 1.6;">
                {!! $progress->treatment_plan !!}
            </div>
        </div>
    </div>
    @endif

    <!-- Additional Info -->
    <div class="row g-3 mt-2">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center p-2 bg-lighter rounded">
                <small class="text-muted">
                    <i class="ti tabler-info-circle me-1"></i>
                    Last updated: {{ $progress->updated_at->diffForHumans() }}
                </small>
                <small class="text-muted">
                    ID: {{ $progress->id }}
                </small>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer border-top pt-3">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    <button type="button" class="btn btn-primary" onclick="window.print();">
        <i class="ti tabler-printer me-1"></i> Print
    </button>
</div>


