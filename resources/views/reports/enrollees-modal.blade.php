<div class="modal-header">
    <h5 class="modal-title">
        <i class="ti tabler-users me-2"></i>{{ $plan->name }} — Enrollees
        @if($plan->hmoGroup)
            <span class="text-muted fw-normal">({{ $plan->hmoGroup->name }})</span>
        @endif
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Hospital No</th>
                    <th>Member No</th>
                    <th>Dependent</th>
                    <th>Valid From</th>
                    <th>Valid To</th>
                    <th>Branch</th>
                </tr>
            </thead>
            <tbody>
                @forelse($enrollees as $enrollee)
                    <tr>
                        <td>
                            @if($enrollee->user_id)
                                <a href="{{ route('app.patients.show', $enrollee->id) }}" target="_blank">{{ trim(($enrollee->firstname ?? '').' '.($enrollee->lastname ?? '')) ?: '—' }}</a>
                            @else
                                {{ trim(($enrollee->firstname ?? '').' '.($enrollee->lastname ?? '')) ?: '—' }}
                            @endif
                        </td>
                        <td>{{ $enrollee->hospital_no ?: '—' }}</td>
                        <td>{{ $enrollee->member_no ?: '—' }}</td>
                        <td>{{ $enrollee->dependent === 'yes' || $enrollee->dependent === 'Yes' ? 'Yes' : 'No' }}</td>
                        <td>{{ $enrollee->plan_valid_from ? \Carbon\Carbon::parse($enrollee->plan_valid_from)->format('Y-m-d') : '—' }}</td>
                        <td>{{ $enrollee->plan_valid_to ? \Carbon\Carbon::parse($enrollee->plan_valid_to)->format('Y-m-d') : '—' }}</td>
                        <td>{{ $enrollee->branch_name ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No enrollees on this plan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($enrollees->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted small">{{ $enrollees->total() }} enrollee(s)</div>
            <div>{{ $enrollees->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
