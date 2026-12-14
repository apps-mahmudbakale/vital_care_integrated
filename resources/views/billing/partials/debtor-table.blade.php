<div class="table-responsive" id="debtorsTableContainer">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Patient</th>
                <th>Primary Insurance Plan</th>
                <th class="text-end">Outstanding Amount</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>

        <tbody>
            @forelse($debtors as $debtor)
                <tr>
                    <td>
                        <div class="fw-semibold">
                            <a href="{{ route('app.patients.show', $debtor->patient) }}" class="text-decoration-none">
                                {{ trim(($debtor->patient->user->firstname ?? '') . ' ' . ($debtor->patient->user->lastname ?? '')) ?: 'Unknown Patient' }}
                            </a>
                        </div>
                        <small class="text-muted">{{ $debtor->patient->hospital_no ?? 'N/A' }}</small>
                    </td>

                    <td>{{ $debtor->plan->name ?? 'PRIVATE - Self Pay' }}</td>

                    <td class="text-end fw-semibold">
                        ₦{{ number_format((float) $debtor->outstanding_amount, 2) }}
                    </td>

                    <td class="text-end">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm p-0 border-0 bg-transparent shadow-none"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <button type="button" class="dropdown-item"
                                            data-bs-toggle="modal" data-bs-target="#global-modal"
                                            data-url="{{ $debtor->payment_url }}">
                                        <i class="ti tabler-cash me-2"></i> Receive Payment
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center py-5">
                        <i class="ti tabler-receipt fs-1 text-muted"></i>
                        <p class="text-muted mb-0 mt-2">No outstanding debtors found.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(method_exists($debtors, 'links'))
        <div class="card-footer bg-white">
            {{ $debtors->appends(request()->query())->links() }}
        </div>
    @endif
</div>
