@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Cancelled Bills</h4>
            <p class="text-muted mb-0">Voided bills with their cancellation reason and written-off amount</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.financial-tabs active="billing.cancelled" />

    <x-reports.filter-bar
        :action="route('app.reports.billing.cancelled')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'billing.cancelled'], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Cancelled Bills" :value="number_format($total_cancelled)" icon="tabler-ban" color="danger" col="col-md-4" />
        <x-reports.summary-card label="Cancelled Value" :value="number_format($total_amount, 2)" prefix="₦" icon="tabler-receipt" color="warning" col="col-md-4" />
        <x-reports.summary-card label="Written Off" :value="number_format($total_written_off, 2)" prefix="₦" icon="tabler-file-x" color="secondary" col="col-md-4" />
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Cancelled by Service</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Service</th><th class="text-end">Count</th><th class="text-end">Value</th></tr></thead>
                    <tbody>
                        @forelse($cancelled_by_service as $row)
                        <tr>
                            <td>{{ $row->service ?: 'Unspecified' }}</td>
                            <td class="text-end">{{ $row->count }}</td>
                            <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No cancelled bills for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Cancelled Bills</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        @foreach($columns as $column)
                        <th class="{{ ($column['align'] ?? null) === 'right' ? 'text-end' : '' }}">{{ $column['label'] }}</th>
                        @endforeach
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                    <tr>
                        @foreach($columns as $column)
                            @php
                                $key = $column['key'] ?? null;
                                $value = $key ? data_get($row, $key) : null;
                            @endphp
                            <td class="{{ ($column['align'] ?? null) === 'right' ? 'text-end' : '' }}">
                                @switch($column['format'] ?? 'text')
                                    @case('name')
                                        {{ trim((data_get($row, $column['first'] ?? 'firstname') ?? '').' '.(data_get($row, $column['last'] ?? 'lastname') ?? '')) ?: '—' }}
                                        @break
                                    @case('datetime')
                                        {{ $value ? \Carbon\Carbon::parse($value)->format('Y-m-d H:i') : '—' }}
                                        @break
                                    @case('date')
                                        {{ $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : '—' }}
                                        @break
                                    @case('currency')
                                        ₦{{ number_format((float) ($value ?? 0), 2) }}
                                        @break
                                    @case('badge')
                                        <span class="badge bg-label-secondary">{{ $value ?: '—' }}</span>
                                        @break
                                    @default
                                        {{ $value ?: '—' }}
                                @endswitch
                            </td>
                        @endforeach
                        <td class="text-end text-nowrap">
                            <button type="button"
                                class="btn btn-sm btn-label-primary cancel-details"
                                data-url="{{ route('app.reports.billing.cancelled.details', $row->id) }}"
                                data-print="{{ route('app.reports.billing.cancelled.print', $row->id) }}">
                                <i class="ti tabler-eye me-1"></i> View
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="{{ count($columns) + 1 }}" class="text-center text-muted py-4">No cancelled bills found for the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->total() > 0)
        <div class="card-footer d-flex justify-content-between align-items-center">
            <small class="text-muted">{{ $rows->total() }} record{{ $rows->total() === 1 ? '' : 's' }}</small>
            {{ $rows->links() }}
        </div>
        @endif
    </div>
</div>

<div class="modal fade" id="cancelDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cancelled Bill Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="cancelDetailsBody">
                <p class="text-muted mb-0">Loading…</p>
            </div>
            <div class="modal-footer">
                <a href="#" id="cancelPrintLink" class="btn btn-primary" target="_blank" rel="noopener">
                    <i class="ti tabler-printer me-1"></i> Print
                </a>
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('cancelDetailsModal');
    if (!modalEl || !window.bootstrap) return;

    const modal = new bootstrap.Modal(modalEl);
    const body = document.getElementById('cancelDetailsBody');
    const printLink = document.getElementById('cancelPrintLink');

    document.querySelectorAll('.cancel-details').forEach(function (button) {
        button.addEventListener('click', function () {
            body.innerHTML = '<p class="text-muted mb-0">Loading…</p>';
            printLink.href = button.dataset.print;
            modal.show();

            fetch(button.dataset.url, { headers: { 'Accept': 'application/json' } })
                .then(function (response) {
                    if (!response.ok) throw new Error('Unable to load this bill.');
                    return response.json();
                })
                .then(function (bill) {
                    const payments = (bill.payments || []).map(function (payment) {
                        return '<tr><td>' + (payment.date || '—') + '</td><td>' + (payment.method || '—') +
                            '</td><td>' + (payment.cash_point || '—') + '</td><td class="text-end">₦' +
                            Number(payment.amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) + '</td></tr>';
                    }).join('');

                    body.innerHTML = `
                        <dl class="row mb-3">
                            <dt class="col-sm-3">Bill Ref</dt><dd class="col-sm-9">${bill.bill_ref || '—'}</dd>
                            <dt class="col-sm-3">Patient</dt><dd class="col-sm-9">${bill.patient_name || '—'} ${bill.hospital_no ? '(' + bill.hospital_no + ')' : ''}</dd>
                            <dt class="col-sm-3">Service</dt><dd class="col-sm-9">${bill.service || '—'}</dd>
                            <dt class="col-sm-3">Plan</dt><dd class="col-sm-9">${bill.plan || 'Self pay'}</dd>
                            <dt class="col-sm-3">Created</dt><dd class="col-sm-9">${bill.created_at || '—'}</dd>
                            <dt class="col-sm-3">Cancelled</dt><dd class="col-sm-9">${bill.cancelled_at || '—'}</dd>
                            <dt class="col-sm-3">Amount</dt><dd class="col-sm-9">₦${Number(bill.amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</dd>
                            <dt class="col-sm-3">Payable</dt><dd class="col-sm-9">₦${Number(bill.payable_amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</dd>
                            <dt class="col-sm-3">Written Off</dt><dd class="col-sm-9">₦${Number(bill.written_off_amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</dd>
                            <dt class="col-sm-3">Reason</dt><dd class="col-sm-9">${bill.cancelled_reason || '—'}</dd>
                        </dl>
                        <h6>Payments</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Date</th><th>Method</th><th>Cash Point</th><th class="text-end">Amount</th></tr></thead>
                                <tbody>${payments || '<tr><td colspan="4" class="text-center text-muted">No payments recorded.</td></tr>'}</tbody>
                            </table>
                        </div>`;
                })
                .catch(function (error) {
                    body.innerHTML = '<div class="alert alert-danger mb-0">' + error.message + '</div>';
                });
        });
    });
});
</script>
@endpush
