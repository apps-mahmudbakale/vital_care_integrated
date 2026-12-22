<div class="modal-header">
    <h5 class="modal-title" id="modalTitle">
        <i class="ti tabler-file-invoice me-2"></i>Invoices — {{ $patient->user->FullName() }}
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body p-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Invoice Ref</th>
                    <th>Services</th>
                    <th class="text-end">Items</th>
                    <th class="text-end">Total (₦)</th>
                    <th class="text-end" width="90"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($invoice['date'])->format('d M Y') }}</td>
                        <td><code>{{ $invoice['bill_ref'] ?: '—' }}</code></td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($invoice['services'], 60) }}</td>
                        <td class="text-end">{{ $invoice['items'] }}</td>
                        <td class="text-end fw-semibold">{{ number_format($invoice['total'], 2) }}</td>
                        <td class="text-end">
                            @if($invoice['bill_ref'])
                                <a href="{{ route('app.billing.invoice', $invoice['bill_ref']) }}" target="_blank"
                                   class="btn btn-sm btn-label-primary" data-no-modal-nav>
                                    <i class="ti tabler-printer me-1"></i> Print
                                </a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">No invoices for this patient yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    <a href="{{ route('app.billing.index') }}" target="_blank" class="btn btn-label-primary">
        <i class="ti tabler-arrow-right me-1"></i> Open Billing
    </a>
</div>
