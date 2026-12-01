
@extends('layouts.app')

@section('title', 'Insurance Debtors')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page Header --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h5 class="mb-1">Insurance Debtors</h5>
                <p class="text-muted mb-0 small">
                    Outstanding balances owed by insurance sponsors.
                </p>
            </div>
        </div>

        @include('insurance.partials.tabs', ['current' => 'debtors'])
    </div>

    {{-- Debtors Table --}}
    <div class="card shadow-sm">

        {{-- Filter Header --}}
        <form method="GET" action="{{ route('app.insurance.debtors') }}"
              class="filterForm" id="debtorsFilterForm">

            <div class="card-header d-flex justify-content-between align-items-end gap-3 flex-wrap">

                <div class="form-group flex-fill" style="max-width: 450px;">
                    <label for="plan_id" class="form-label">
                        Filter By Insurance Plan
                    </label>

                    <select name="plan_id"
                            id="plan_id"
                            class="form-select select2"
                            data-placeholder="Filter by Insurance Plan">
                        <option value="">All Insurance Plans</option>

                        @if(request('plan_id') && isset($selectedPlan))
                            <option value="{{ $selectedPlan->id }}" selected>
                                {{ $selectedPlan->name }}
                            </option>
                        @endif
                    </select>
                </div>

                <div class="d-flex gap-2">
                    @if(request('plan_id'))
                        <a href="{{ route('app.insurance.debtors') }}"
                           class="btn btn-label-secondary">
                            <i class="ti tabler-x me-1"></i>
                            Clear Filter
                        </a>
                    @endif
                </div>

            </div>
        </form>

        {{-- Table --}}
        <div class="table-responsive">

            <table class="table table-striped align-middle mb-0">

                <thead>
                    <tr>
                        <th>Insurance Plan</th>
                        <th class="text-end">Credit Amount</th>
                        <th class="text-end" style="width: 70px;">*</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($debtorSummary as $row)

                        {{-- Only display sponsors with outstanding balances --}}
                        @if($row['balance'] > 0)

                            <tr>
                                <td class="align-middle fw-medium">
                                    {{ $row['plan']?->name ?? 'Unknown plan' }}
                                </td>

                                <td class="text-end align-middle fw-semibold">
                                    ₦{{ number_format($row['balance'], 2) }}
                                </td>

                                <td class="align-middle text-end">

                                    <div class="dropdown">

                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-label-secondary"
                                                data-bs-toggle="dropdown"
                                                data-bs-boundary="viewport"
                                                aria-expanded="false"
                                                aria-label="Sponsor actions">

                                            <i class="ti tabler-dots-vertical"></i>

                                        </button>

                                        <div class="dropdown-menu dropdown-menu-end">

                                            <a class="dropdown-item"
                                               href="{{ route('app.insurance.bills') }}?mode=insurance&plan_id={{ $row['plan_id'] }}">

                                                <i class="ti tabler-list me-2"></i>
                                                View Bills
                                            </a>

                                            <a class="dropdown-item"
                                               href="{{ route('app.billing.sponsors') }}#plan-{{ $row['plan_id'] }}">

                                                <i class="ti tabler-file-invoice me-2"></i>
                                                Sponsor Statement
                                            </a>

                                            <a class="dropdown-item"
                                               href="#"
                                               data-bs-toggle="modal"
                                               data-bs-target="#global-modal"
                                               data-size="xl"
                                               data-url="{{ route('app.billing.sponsors.invoices', $row['plan_id']) }}">

                                                <i class="ti tabler-receipt me-2"></i>
                                                Invoices
                                            </a>

                                            <div class="dropdown-divider"></div>

                                            <a class="dropdown-item"
                                               href="#"
                                               data-bs-toggle="modal"
                                               data-bs-target="#global-modal"
                                               data-size="lg"
                                               data-url="{{ route('app.billing.new-payment', ['plan_id' => $row['plan_id']]) }}">

                                                <i class="ti tabler-cash me-2"></i>
                                                Fee For Service
                                            </a>

                                        </div>

                                    </div>

                                </td>
                            </tr>

                        @endif

                    @empty

                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">
                                <i class="ti tabler-file-search fs-1 d-block mb-2"></i>
                                No insurance debtors found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>
    </div>

    {{-- Detailed Bills --}}
    <div class="card mt-4">
        @include('insurance.partials.filter-bar', ['mode' => 'debtors'])
        @include('insurance.partials.bills-body', ['mode' => 'debtors'])
    </div>

</div>
@endsection

@push('scripts')
<script>
    $(function () {

        // Insurance Plan Search
        $('#plan_id').select2({
            width: '100%',
            allowClear: true,
            placeholder: 'Filter by Insurance Plan',
            minimumInputLength: 3,

            ajax: {
                url: '/api/v1/hmoplan/',
                dataType: 'json',
                delay: 600,

                data: function (params) {
                    return {
                        name__icontains: params.term,
                        page: params.page || 1
                    };
                },

                processResults: function (data, params) {
                    params.page = params.page || 1;

                    return {
                        results: (data.objects || []).map(function (plan) {
                            return {
                                id: plan.id,
                                text: plan.name
                            };
                        }),

                        pagination: {
                            more: params.page * 10 < data.meta.total_count
                        }
                    };
                },

                cache: true
            }
        });

        // Automatically filter when a plan is selected
        $('#plan_id').on('change', function () {
            $('#debtorsFilterForm').submit();
        });

    });
</script>
@endpush
