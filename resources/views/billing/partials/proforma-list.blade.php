<div data-proformas>

    <div class="card shadow-sm">

        {{-- Quotation header --}}
        <div class="card-header d-flex justify-content-between align-items-end flex-wrap gap-3">
            <div>
                <h5 class="mb-0">Pro Forma Invoices</h5>
                <p class="text-muted mb-0 small">
                    Quotation requests raised against sponsors with outstanding balances.
                </p>
            </div>
            <span class="badge bg-label-warning">{{ $proformas->count() }} outstanding</span>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="proformasTable">
                    <thead class="table-light">
                        <tr>
                            <th>Proforma No</th>
                            <th>Sponsor (Plan)</th>
                            <th class="text-end">Covered</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Outstanding</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($proformas as $proforma)
                            <tr>
                                <td class="fw-semibold">{{ $proforma['quote_no'] }}</td>
                                <td>{{ $proforma['plan_name'] }}</td>
                                <td class="text-end">₦{{ number_format($proforma['covered'], 2) }}</td>
                                <td class="text-end">₦{{ number_format($proforma['paid'], 2) }}</td>
                                <td class="text-end fw-semibold">₦{{ number_format($proforma['balance'], 2) }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('app.billing.new-payment', ['plan_id' => $proforma['plan_id']]) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="ti tabler-cash me-1"></i> Fee For Service
                                        </a>
                                        <a href="{{ route('app.insurance.bills', ['mode' => 'insurance', 'plan_id' => $proforma['plan_id']]) }}"
                                           class="btn btn-sm btn-outline-secondary">
                                            <i class="ti tabler-list me-1"></i> View Bills
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="ti tabler-file-invoice fs-1 text-muted"></i>
                                    <p class="text-muted mb-0 mt-2">No pro forma invoices yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
