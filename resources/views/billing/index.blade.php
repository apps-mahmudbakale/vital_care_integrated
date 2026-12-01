
@extends('layouts.app')

@section('title', 'Billing & Transactions')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page heading --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h4 class="mb-1">Billing & Transactions</h4>
            <p class="text-muted mb-0">Manage debtors, creditors, insurance bills and payments.</p>
        </div>

        <button type="button"
                class="btn btn-success"
                data-bs-toggle="modal"
                data-bs-target="#global-modal"
                data-url="{{ $newPaymentUrl ?? '' }}">
            <i class="ti tabler-plus me-1"></i> New Payment
        </button>
    </div>

    {{-- Main navigation --}}
    <div class="billing-nav-wrapper mb-4">
        <ul class="nav nav-tabs billing-tabs" id="billingTabs" role="tablist">

            @php
                $tabs = [
                    'debtors' => 'Debtors',
                    'creditors' => 'Creditors',
                    'insurance-debtors' => 'Insurance Debtors',
                    'review' => 'Bills Awaiting Review',
                    'insurance-bills' => 'Insurance Bills',
                    'proforma' => 'Pro Forma Invoices',
                    'refunds' => 'Refunds to Approve',
                ];
            @endphp

            @foreach($tabs as $key => $label)
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link {{ $loop->first ? 'active' : '' }}"
                        id="{{ $key }}-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#{{ $key }}"
                        type="button"
                        role="tab"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        data-remote="{{ $billingTabUrls[$key] ?? '' }}">
                        {{ $label }}
                    </button>
                </li>
            @endforeach

        </ul>
    </div>

    {{-- Tab contents --}}
    <div class="tab-content" id="billingTabContent">

        {{-- DEBTORS --}}
        <div class="tab-pane fade show active" id="debtors" role="tabpanel">

            <div class="card shadow-sm border-0">

                {{-- Filters --}}
                <div class="card-header bg-white border-bottom">
                    <form method="GET" action="" id="debtorFilterForm">
                        <div class="row g-3">

                            <div class="col-md-4">
                                <label for="branch_id" class="form-label">
                                    Filter By Branch
                                </label>

                                <select name="branch_id" id="branch_id"
                                        class="form-select select2-debtor-filter"
                                        data-placeholder="All branches">
                                    <option value="">All Branches</option>
                                    @foreach($branches ?? [] as $branch)
                                        <option value="{{ $branch->id }}"
                                            {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="patient_id" class="form-label">
                                    Filter By Patient
                                </label>

                                <select name="patient_id" id="patient_id"
                                        class="form-select select2-debtor-filter"
                                        data-placeholder="Search patient...">
                                    <option value="">All Patients</option>
                                    @foreach($patients ?? [] as $patient)
                                        <option value="{{ $patient->id }}"
                                            {{ request('patient_id') == $patient->id ? 'selected' : '' }}>
                                            {{ $patient->user->firstname ?? '' }}
                                            {{ $patient->user->lastname ?? '' }}
                                            ({{ $patient->hospital_no ?? '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="plan_id" class="form-label">
                                    Filter By Insurance Plan
                                </label>

                                <select name="plan_id" id="plan_id"
                                        class="form-select select2-debtor-filter"
                                        data-placeholder="All insurance plans">
                                    <option value="">All Insurance Plans</option>
                                    @foreach($plans ?? [] as $plan)
                                        <option value="{{ $plan->id }}"
                                            {{ request('plan_id') == $plan->id ? 'selected' : '' }}>
                                            {{ $plan->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Debtors table --}}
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
                            @forelse($debtors ?? [] as $debtor)

                                @php
                                    $patient = $debtor->patient ?? null;
                                    $user = $patient->user ?? null;

                                    $patientName = trim(
                                        ($user->firstname ?? '') . ' ' .
                                        ($user->lastname ?? '')
                                    );

                                    $outstanding = $debtor->outstanding_amount ?? 0;
                                    $paymentUrl = $debtor->payment_url ?? '';
                                @endphp

                                <tr>
                                    <td>
                                        <div class="fw-semibold">
                                            @if($patient)
                                                <a href="{{ route('app.patients.show', $patient) }}"
                                                   class="text-decoration-none">
                                                    {{ $patientName ?: 'Unknown Patient' }}
                                                </a>
                                            @else
                                                {{ $patientName ?: 'Unknown Patient' }}
                                            @endif
                                        </div>
                                        <small class="text-muted">
                                            {{ $patient->hospital_no ?? 'N/A' }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $debtor->plan->name ?? 'PRIVATE - Self Pay' }}
                                    </td>

                                    <td class="text-end fw-semibold">
                                        ₦{{ number_format((float) $outstanding, 2) }}
                                    </td>

                                    <td class="text-end">
                                        <div class="dropdown">
                                            <button type="button"
                                                    class="btn btn-sm p-0 border-0 bg-transparent shadow-none"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                            </button>

                                            <ul class="dropdown-menu dropdown-menu-end">
                                                @if($paymentUrl)
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#global-modal"
                                                                data-url="{{ $paymentUrl }}">
                                                            <i class="ti tabler-cash me-2"></i>
                                                            Receive Payment
                                                        </button>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5">
                                        <i class="ti tabler-receipt fs-1 text-muted"></i>
                                        <p class="text-muted mb-0 mt-2">
                                            No outstanding debtors found.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if(isset($debtors) && method_exists($debtors, 'links'))
                        <div class="card-footer bg-white">
                            {{ $debtors->appends(request()->query())->links() }}
                        </div>
                    @endif

                </div>
            </div>
        </div>

        {{-- CREDITORS --}}
        <div class="tab-pane fade" id="creditors" role="tabpanel">

            <div class="card shadow-sm border-0">

                {{-- Filters --}}
                <div class="card-header bg-white border-bottom">
                    <form method="GET" action="" id="creditorFilterForm">
                        <div class="row g-3">

                            <div class="col-md-4">
                                <label for="creditor_branch_id" class="form-label">
                                    Filter By Branch
                                </label>

                                <select name="creditor_branch_id" id="creditor_branch_id"
                                        class="form-select select2-creditor-filter"
                                        data-placeholder="All branches">
                                    <option value="">All Branches</option>
                                    @foreach($branches ?? [] as $branch)
                                        <option value="{{ $branch->id }}"
                                            {{ request('creditor_branch_id') == $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="creditor_patient_id" class="form-label">
                                    Filter By Patient
                                </label>

                                <select name="creditor_patient_id" id="creditor_patient_id"
                                        class="form-select select2-creditor-filter"
                                        data-placeholder="Search patient...">
                                    <option value="">All Patients</option>
                                    @foreach($patients ?? [] as $patient)
                                        <option value="{{ $patient->id }}"
                                            {{ request('creditor_patient_id') == $patient->id ? 'selected' : '' }}>
                                            {{ $patient->user->firstname ?? '' }}
                                            {{ $patient->user->lastname ?? '' }}
                                            ({{ $patient->hospital_no ?? '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="creditor_plan_id" class="form-label">
                                    Filter By Insurance Plan
                                </label>

                                <select name="creditor_plan_id" id="creditor_plan_id"
                                        class="form-select select2-creditor-filter"
                                        data-placeholder="All insurance plans">
                                    <option value="">All Insurance Plans</option>
                                    @foreach($plans ?? [] as $plan)
                                        <option value="{{ $plan->id }}"
                                            {{ request('creditor_plan_id') == $plan->id ? 'selected' : '' }}>
                                            {{ $plan->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Creditors table --}}
                <div class="table-responsive" id="creditorsTableContainer">

                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Creditor</th>
                                <th>Plan</th>
                                <th class="text-end">Credit Balance</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($creditors ?? [] as $creditor)
                                @php
                                    $patient = $creditor->patient ?? null;
                                    $user = $patient->user ?? null;
                                    $plan = $creditor->plan ?? null;

                                    $patientName = trim(
                                        ($user->firstname ?? '') . ' ' .
                                        ($user->lastname ?? '')
                                    );

                                    $creditAmount = $creditor->credit_amount ?? 0;
                                    $profileUrl = $creditor->profile_url ?? '';
                                    $statementUrl = $creditor->statement_url ?? '';
                                @endphp

                                <tr>
                                    <td>
                                        @if($creditor->type === 'patient' && $patient)
                                            <div class="fw-semibold">
                                                <a href="{{ $profileUrl }}" class="text-decoration-none">
                                                    {{ $patientName ?: 'Unknown Patient' }}
                                                </a>
                                            </div>
                                            <small class="text-muted">
                                                {{ $patient->hospital_no ?? 'N/A' }}
                                            </small>
                                        @else
                                            <div class="fw-semibold">
                                                <a href="{{ $statementUrl }}" class="text-decoration-none">
                                                    {{ $plan->name ?? 'Unknown Plan' }}
                                                </a>
                                            </div>
                                            <small class="text-muted">Sponsor plan</small>
                                        @endif
                                    </td>

                                    <td>
                                        @if($creditor->type === 'patient')
                                            {{ $plan->name ?? 'PRIVATE - Self Pay' }}
                                        @else
                                            {{ $plan->name ?? 'Unknown Plan' }}
                                        @endif
                                    </td>

                                    <td class="text-end fw-semibold text-success">
                                        ₦{{ number_format((float) $creditAmount, 2) }}
                                    </td>

                                    <td class="text-end">
                                        <div class="dropdown">
                                            <button type="button"
                                                    class="btn btn-sm p-0 border-0 bg-transparent shadow-none"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                            </button>

                                            <ul class="dropdown-menu dropdown-menu-end">
                                                @if($creditor->type === 'patient')
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#global-modal"
                                                                data-url="{{ route('app.billing.creditors.refund.form', $patient) }}">
                                                            <i class="ti tabler-cash me-2"></i>
                                                            Request For Refund
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ $profileUrl }}">
                                                            <i class="ti tabler-user me-2"></i> View patient profile
                                                        </a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#global-modal"
                                                                data-url="{{ route('app.billing.new-payment', ['plan_id' => $plan->id]) }}">
                                                            <i class="ti tabler-cash me-2"></i>
                                                            Fee For Service
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ $statementUrl }}">
                                                            <i class="ti tabler-file-invoice me-2"></i> View sponsor statement
                                                        </a>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5">
                                        <i class="ti tabler-receipt fs-1 text-muted"></i>
                                        <p class="text-muted mb-0 mt-2">
                                            No creditor balances found.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if(isset($creditors) && method_exists($creditors, 'links'))
                        <div class="card-footer bg-white">
                            {{ $creditors->appends(request()->query())->links() }}
                        </div>
                    @endif

                </div>
            </div>
        </div>

        {{-- OTHER TABS: CONTENT LOADED REMOTELY --}}
        @foreach(array_filter(array_keys($tabs), fn ($key) => !in_array($key, ['debtors', 'creditors'], true)) as $key)
            <div class="tab-pane fade"
                 id="{{ $key }}"
                 role="tabpanel">

                <div class="card shadow-sm border-0">
                    <div class="card-body remote-tab-content">
                        <div class="text-center py-5 text-muted">
                            Select this tab to load its content.
                        </div>
                    </div>
                </div>

            </div>
        @endforeach

    </div>
</div>

{{-- Loading and tab styles --}}
<style>
    .billing-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        overflow-y: hidden;
        white-space: nowrap;
        border-bottom: 1px solid #e5e7eb;
        scrollbar-width: thin;
    }

    .billing-tabs .nav-link {
        color: #697a8d;
        border: 0;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        padding: 12px 16px;
        font-weight: 500;
    }

    .billing-tabs .nav-link:hover {
        color: #198754;
    }

    .billing-tabs .nav-link.active {
        color: #198754;
        background: transparent;
        border-bottom: 2px solid #198754;
        font-weight: 600;
    }

    .billing-nav-wrapper {
        overflow: hidden;
    }

    .table thead th {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        color: #697a8d;
        white-space: nowrap;
        padding: 14px 16px;
    }

    .table tbody td {
        padding: 14px 16px;
        font-size: 13px;
    }

    #billingTabContent {
       padding: 0.1rem !important;
    }

    .billing-loading {
        min-height: 200px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 12px;
        color: #697a8d;
    }
</style>

{{-- Remote tab loading --}}
@push('scripts')
<script>
    $(function () {

        // Debtor and creditor filters apply as soon as a select changes.
        $('#debtorFilterForm select.select2-debtor-filter, #creditorFilterForm select.select2-creditor-filter').each(function () {
            const $select = $(this);

            if ($.fn.select2) {
                $select.select2({
                    width: '100%',
                    placeholder: $select.data('placeholder'),
                    allowClear: true,
                });
            }

            $select.on('change', function () {
                this.form.submit();
            });
        });

        /**
         * Keep track of tabs already loaded.
         * This prevents unnecessary requests when switching tabs.
         */
        const loadedTabs = {};

        $('#billingTabs button[data-bs-toggle="tab"]').on('shown.bs.tab', function (event) {

            const tabButton = $(event.target);
            const target = tabButton.attr('data-bs-target');
            const remoteUrl = tabButton.data('remote');

            if (!remoteUrl || remoteUrl === '#') {
                return;
            }

            if (loadedTabs[target]) {
                return;
            }

            const tabPane = $(target);
            const contentContainer = tabPane.find('.remote-tab-content');

            contentContainer.html(`
                <div class="billing-loading">
                    <div class="spinner-border text-success" role="status"></div>
                    <span>Loading content...</span>
                </div>
            `);

            $.ajax({
                url: remoteUrl,
                type: 'GET',
                dataType: 'html',

                success: function (response) {
                    contentContainer.html(response);
                    loadedTabs[target] = true;

                    // Allow any scripts or plugins in the loaded content
                    // to be initialized by the page where necessary.
                },

                error: function (xhr) {
                    contentContainer.html(`
                        <div class="text-center py-5">
                            <i class="ti tabler-alert-circle fs-1 text-danger"></i>
                            <p class="mt-2 mb-2">
                                Unable to load this section.
                            </p>
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary retry-tab">
                                Try Again
                            </button>
                        </div>
                    `);
                }
            });

        });

        // Retry a failed tab request
        $(document).on('click', '.retry-tab', function () {
            const activeTab = $('#billingTabs .nav-link.active');
            const target = activeTab.attr('data-bs-target');

            delete loadedTabs[target];
            activeTab.trigger('shown.bs.tab');
        });

        // After a modal save that asked for a refresh (authorise / transfer a bill),
        // swap the content of the currently active billing tab. This keeps the
        // bills awaiting review / insurance bills lists in sync without a reload.
        $(document).on('global-modal:saved', function (e, payload) {
            const $container = payload && payload.target ? $(payload.target).first() : $();
            const pane = $container.closest('.tab-pane');
            const paneId = pane.attr('id');
            const billingTabIds = ['debtors', 'creditors', 'insurance-debtors', 'review', 'insurance-bills', 'proforma', 'refunds'];
            const isBillingTabPane = billingTabIds.includes(paneId);

            if (isBillingTabPane) {
                const tabButton = $('#billingTabs button[data-bs-target="#' + paneId + '"]');
                const remoteUrl = tabButton.data('remote');

                if (remoteUrl) {
                    $.get(remoteUrl, function (html) {
                        $container.html(html);
                    });
                }
                return;
            }

            // Modals opened outside of a billing tab keep their own refresh behaviour.
            if (payload && payload.form && payload.form.attr && payload.form.attr('id') === 'authorize-transfer-form') {
                window.location.reload();
            }
        });

    });
</script>
@endpush
@endsection
