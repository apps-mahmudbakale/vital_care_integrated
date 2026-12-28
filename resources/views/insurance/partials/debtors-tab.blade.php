<div data-debtors-summary>

    <div class="card shadow-sm">

        {{-- Filter Header --}}
        <form method="GET"
              action="{{ url()->current() }}"
              class="filterForm"
              id="debtorsSummaryFilter">

            <div class="card-header d-flex justify-content-between align-items-end flex-wrap gap-3">

                <div class="flex-fill" style="max-width: 100%;">
                    <label for="debtor_plan_id" class="form-label">
                        Filter By Insurance Plan
                    </label>

                    <select name="plan_id"
                            id="debtor_plan_id"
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

                @if(request('plan_id'))
                    <div>
                        <a href="{{ url()->current() }}"
                           class="btn btn-label-secondary">
                            <i class="ti tabler-x me-1"></i>
                            Clear Filter
                        </a>
                    </div>
                @endif

            </div>
        </form>

        {{-- Debtors Table --}}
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

                    @php
                        $outstandingDebtors = collect($debtorSummary)
                            ->filter(fn ($row) => $row['balance'] > 0);
                    @endphp

                    @forelse($outstandingDebtors as $row)

                        <tr>

                            {{-- Insurance Plan --}}
                            <td class="align-middle fw-medium">
                                {{ $row['plan']?->name ?? 'Unknown plan' }}
                            </td>

                            {{-- Outstanding Balance --}}
                            <td class="text-end align-middle fw-semibold">
                                ₦{{ number_format($row['balance'], 2) }}
                            </td>

                            {{-- Actions --}}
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

                    @empty

                        <tr>
                            <td colspan="3" class="text-center py-5">

                                <div class="d-flex flex-column align-items-center">

                                    <i class="ti tabler-file-search fs-1 text-muted mb-2"></i>

                                    <span class="fw-medium">
                                        No insurance debtors found
                                    </span>

                                    <small class="text-muted">
                                        There are currently no outstanding insurance balances.
                                    </small>

                                </div>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>



@push('scripts')
<script>
    (function () {
        function boot() {

        const $planFilter = $('#debtor_plan_id');

        if ($planFilter.length) {

            $planFilter.select2({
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

            $planFilter.on('change', function () {

                const planId = $(this).val();

                const url = new URL(window.location.href);

                if (planId) {
                    url.searchParams.set('plan_id', planId);
                } else {
                    url.searchParams.delete('plan_id');
                }

                window.location.href = url.toString();

            });

        }

        }

        // jQuery loads in the layout footer; wait for it on first render,
        // run immediately when this fragment is injected via AJAX.
        if (window.jQuery) {
            boot();
        } else {
            document.addEventListener('DOMContentLoaded', boot);
        }
    })();
</script>
@endpush

@stack('scripts')
