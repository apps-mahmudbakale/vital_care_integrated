<div class="modal-header">
    <div>
        <h5 class="modal-title mb-1">{{ $plan->name }} — Invoices</h5>
        <div class="small text-muted">{{ $invoices->count() }} invoice(s) &middot; {{ $unbilled->count() }} unbilled bill(s)</div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th width="28"></th>
                            <th>Invoice No</th>
                            <th>Date</th>
                            <th>Period</th>
                            <th>Status</th>
                            <th class="text-end">Amount</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $invoice)
                            @php
                                $badge = match ($invoice->status) {
                                    'issued' => ['primary', 'Issued'],
                                    'paid' => ['success', 'Paid'],
                                    'partially_paid' => ['info', 'Part Paid'],
                                    'cancelled' => ['secondary', 'Cancelled'],
                                    default => ['warning', 'Draft'],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <input class="form-check-input" type="radio" name="invoice_choice"
                                           value="{{ $invoice->id }}" @checked($invoice->id === $selectedInvoiceId)>
                                </td>
                                <td class="fw-medium">{{ $invoice->number }}</td>
                                <td>{{ $invoice->invoice_date?->format('d M Y') }}</td>
                                <td class="small">
                                    {{ $invoice->period_start?->format('d M Y') ?? '—' }}
                                    &rarr;
                                    {{ $invoice->period_end?->format('d M Y') ?? '—' }}
                                </td>
                                <td><span class="badge bg-label-{{ $badge[0] }}">{{ $badge[1] }}</span></td>
                                <td class="text-end">₦{{ number_format($invoice->total, 2) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('app.billing.sponsor-invoice', $invoice) }}" target="_blank" class="btn btn-sm btn-icon btn-label-secondary" title="Print invoice">
                                        <i class="ti tabler-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No invoices yet for this plan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="border rounded p-3 mb-3">
                <h6 class="mb-2">New Invoice</h6>
                <form method="POST" action="{{ route('app.billing.sponsors.invoices.store', $plan) }}" data-modal-form data-reload="1">
                    @csrf
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1" for="new-invoice-from">From</label>
                            <input type="date" name="period_start" id="new-invoice-from" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1" for="new-invoice-to">To</label>
                            <input type="date" name="period_end" id="new-invoice-to" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Note (optional)">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100 mt-2">
                        <i class="ti tabler-file-plus me-1"></i> Create Draft
                    </button>
                </form>
            </div>

            @if($draft)
                <div class="border rounded p-3">
                    <h6 class="mb-1">Add bills to {{ $draft->number }}</h6>
                    <p class="small text-muted mb-2">{{ $draft->lines()->count() }} bill(s) on the draft &middot; ₦{{ number_format($draft->total, 2) }}</p>
                    <a href="{{ route('app.billing.sponsors.invoices', ['plan' => $plan, 'invoice_id' => $draft->id]) }}"
                       class="btn btn-sm btn-outline-primary w-100">
                        <i class="ti tabler-list-plus me-1"></i> Open draft to add bills
                    </a>
                </div>
            @endif
        </div>
    </div>

    <hr>

    <h6 class="mb-2">Unbilled bills <span class="badge bg-label-warning">{{ $unbilled->count() }}</span></h6>
    @if($selectedInvoiceId && ($target = $invoices->firstWhere('id', $selectedInvoiceId)) && $target->isDraft())
        <form method="POST" action="{{ route('app.billing.sponsors.invoices.add', [$plan, $target]) }}" data-modal-form data-reload="1">
            @csrf
            <input type="hidden" name="invoice_id" value="{{ $target->id }}">
            <div class="table-responsive" style="max-height: 260px; overflow: auto;">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th width="28"><input class="form-check-input" type="checkbox" id="add-all-bills"></th>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Service</th>
                            <th class="text-end">Covered</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $lines = $target->lines()->with('billing')->get();
                        @endphp
                        @foreach($lines as $line)
                            <tr class="text-muted">
                                <td><i class="ti tabler-check text-success"></i></td>
                                <td>{{ $line->billing?->created_at?->format('d M Y') }}</td>
                                <td>{{ trim(($line->billing?->patient?->user->firstname ?? '') . ' ' . ($line->billing?->patient?->user->lastname ?? '')) ?: '—' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($line->billing?->service, 40) }}</td>
                                <td class="text-end">₦{{ number_format($line->amount, 2) }}</td>
                            </tr>
                        @endforeach
                        @forelse($unbilled as $bill)
                            <tr>
                                <td><input class="form-check-input add-bill-checkbox" type="checkbox" name="billing_ids[]" value="{{ $bill->id }}"></td>
                                <td>{{ $bill->created_at->format('d M Y') }}</td>
                                <td>{{ trim(($bill->patient?->user->firstname ?? '') . ' ' . ($bill->patient?->user->lastname ?? '')) ?: '—' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($bill->service, 40) }}</td>
                                <td class="text-end">₦{{ number_format($bill->covered_amount, 2) }}</td>
                            </tr>
                        @empty
                            @if($lines->isEmpty())
                                <tr><td colspan="5" class="text-center text-muted py-4">Nothing left to add.</td></tr>
                            @endif
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <small class="text-muted">Bills already on the draft are shown in grey.</small>
                <button type="submit" class="btn btn-sm btn-primary" @disabled($unbilled->isEmpty())>
                    <i class="ti tabler-list-plus me-1"></i> Add to Invoice
                </button>
            </div>
        </form>
    @else
        <p class="small text-muted mb-0">Select a draft invoice above to add bills to it.</p>
    @endif
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    @if($draft)
        <form method="POST" action="{{ route('app.billing.sponsors.invoices.issue', $draft) }}" data-modal-form>
            @csrf
            <button type="submit" class="btn btn-primary">
                <i class="ti tabler-send me-1"></i> Issue {{ $draft->number }}
            </button>
        </form>
    @endif
</div>

@push('scripts')
<script>
    (function () {
        const all = document.getElementById('add-all-bills');
        if (all) all.onchange = function () {
            document.querySelectorAll('.add-bill-checkbox').forEach(b => b.checked = all.checked);
        };
    })();
</script>
@endpush
