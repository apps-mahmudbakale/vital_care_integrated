<div class="modal-header border-bottom-0 pb-0">
    <ul class="nav nav-tabs" id="newPaymentTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'patient' ? 'active' : '' }}"
                    id="new-payment-patient-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#new-payment-patient"
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab === 'patient' ? 'true' : 'false' }}">
                <i class="ti tabler-user me-1"></i> Patient's Payment
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'plan' ? 'active' : '' }}"
                    id="new-payment-plan-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#new-payment-plan"
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab === 'plan' ? 'true' : 'false' }}">
                <i class="ti tabler-building-bank me-1"></i> Fee For Service
            </button>
        </li>
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body pt-3">
    <div class="tab-content" id="newPaymentTabContent">
        {{-- PATIENT'S PAYMENT --}}
        <div class="tab-pane fade {{ $activeTab === 'patient' ? 'show active' : '' }}"
             id="new-payment-patient"
             role="tabpanel">

            <form method="POST"
                  action="{{ route('app.billing.new-payment.store') }}"
                  data-modal-form
                  data-reload="1">
                @csrf

                <div class="alert alert-warning py-2 small d-none" id="patient-payment-balance-alert">
                    Outstanding balance:
                    <strong>₦<span id="patient-payment-balance"
                                     data-balance-target>{{ number_format((float) ($patientBalances[$selectedPatientId] ?? 0), 2) }}</span></strong>
                    &nbsp;·&nbsp; Wallet balance:
                    <strong>₦<span id="patient-payment-wallet"
                                     data-wallet-target>{{ number_format((float) ($walletBalances[$selectedPatientId] ?? 0), 2) }}</span></strong>
                    <div class="text-muted mt-1 mb-0">
                        Any amount paid above the outstanding balance is credited to the patient's wallet.
                    </div>
                </div>

                <div class="mb-3">
                    <label for="new-payment-patient-id" class="form-label">Patient <span class="text-danger">*</span></label>
                    <select id="new-payment-patient-id"
                            name="patient_id"
                            class="form-select select2-new-payment"
                            data-placeholder="Search patient..."
                            data-balance-target-selector="#patient-payment-balance"
                            data-wallet-target-selector="#patient-payment-wallet"
                            data-alert-target-selector="#patient-payment-balance-alert"
                            required>
                        <option value="">Select Patient</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}"
                                    data-balance="{{ (float) ($patientBalances[$patient->id] ?? 0) }}"
                                    data-wallet="{{ (float) ($walletBalances[$patient->id] ?? 0) }}"
                                    @selected((string) $patient->id === (string) ($selectedPatientId ?? ''))>
                                {{ trim(($patient->user->firstname ?? '') . ' ' . ($patient->user->lastname ?? '')) ?: 'Unknown Patient' }}
                                ({{ $patient->hospital_no ?? 'N/A' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="new-payment-patient-cashpoint" class="form-label">Cash Point <span class="text-danger">*</span></label>
                        <select id="new-payment-patient-cashpoint"
                                name="cashpoint_id"
                                class="form-select select2-new-payment"
                                data-placeholder="Select cash point"
                                required>
                            <option value="">Choose...</option>
                            @foreach($cashpoints as $cashpoint)
                                <option value="{{ $cashpoint->id }}">{{ $cashpoint->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="new-payment-patient-method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select id="new-payment-patient-method"
                                name="payment_method_id"
                                class="form-select select2-new-payment"
                                data-placeholder="Select payment method"
                                required>
                            <option value="">Choose...</option>
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method->id }}">{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="new-payment-patient-amount" class="form-label">Amount (₦) <span class="text-danger">*</span></label>
                        <input type="number"
                               id="new-payment-patient-amount"
                               name="amount"
                               class="form-control form-control-lg text-end"
                               min="0.01"
                               step="0.01"
                               autocomplete="off"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="new-payment-patient-reference" class="form-label">Reference</label>
                        <input type="text"
                               id="new-payment-patient-reference"
                               name="reference"
                               class="form-control form-control-lg"
                               autocomplete="off"
                               placeholder="Receipt / transfer reference">
                    </div>
                </div>

                <div class="modal-footer mt-4 px-0 pb-0">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">
                        <i class="ti tabler-cash me-1"></i> Deposit
                    </button>
                </div>
            </form>
        </div>

        {{-- FEE FOR SERVICE --}}
        <div class="tab-pane fade {{ $activeTab === 'plan' ? 'show active' : '' }}"
             id="new-payment-plan"
             role="tabpanel">

            <form method="POST"
                  action="{{ route('app.billing.new-payment.store') }}"
                  data-modal-form>
                @csrf

                <div class="alert alert-warning py-2 small d-none" id="plan-payment-balance-alert">
                    Sponsor wallet balance:
                    <strong>₦<span id="plan-payment-balance"
                                     data-balance-target>{{ number_format((float) ($planBalances[$selectedPlanId] ?? 0), 2) }}</span></strong>
                    <span class="text-muted">(negative means the sponsor is in credit)</span>
                </div>

                <div class="mb-3">
                    <label for="new-payment-plan-id" class="form-label">Insurance Plan <span class="text-danger">*</span></label>
                    <select id="new-payment-plan-id"
                            name="plan_id"
                            class="form-select select2-new-payment"
                            data-placeholder="Search insurance plan..."
                            data-balance-target-selector="#plan-payment-balance"
                            data-alert-target-selector="#plan-payment-balance-alert"
                            required>
                        <option value="">Select Insurance Plan</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}"
                                    data-balance="{{ (float) ($planBalances[$plan->id] ?? 0) }}"
                                    @selected((string) $plan->id === (string) ($selectedPlanId ?? ''))>
                                {{ $plan->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="new-payment-plan-cashpoint" class="form-label">Cash Point <span class="text-danger">*</span></label>
                        <select id="new-payment-plan-cashpoint"
                                name="cashpoint_id"
                                class="form-select select2-new-payment"
                                data-placeholder="Select cash point"
                                required>
                            <option value="">Choose...</option>
                            @foreach($cashpoints as $cashpoint)
                                <option value="{{ $cashpoint->id }}">{{ $cashpoint->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="new-payment-plan-method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select id="new-payment-plan-method"
                                name="payment_method_id"
                                class="form-select select2-new-payment"
                                data-placeholder="Select payment method"
                                required>
                            <option value="">Choose...</option>
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method->id }}">{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="new-payment-plan-amount" class="form-label">Amount (₦) <span class="text-danger">*</span></label>
                        <input type="number"
                               id="new-payment-plan-amount"
                               name="amount"
                               class="form-control form-control-lg text-end"
                               min="0.01"
                               step="0.01"
                               autocomplete="off"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="new-payment-plan-reference" class="form-label">Reference</label>
                        <input type="text"
                               id="new-payment-plan-reference"
                               name="reference"
                               class="form-control form-control-lg"
                               autocomplete="off"
                               placeholder="Cheque / transfer reference">
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="is_capitation"
                                   value="1"
                                   id="new-payment-plan-capitation">
                            <label class="form-check-label" for="new-payment-plan-capitation">
                                Payment for Capitation
                            </label>
                        </div>
                        <div class="form-text">
                            Capitation funds the sponsor wallet and reconciles the balance, but is not matched to individual bills.
                        </div>
                    </div>
                </div>

                <div class="modal-footer mt-4 px-0 pb-0">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">
                        <i class="ti tabler-cash me-1"></i> Receive Fee For Service
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        function boot() {
        const $modal = $('#global-modal');
        const activeTab = @json($activeTab);

        function showNewPaymentTab(target) {
            const tab = document.querySelector(target);
            if (!tab) {
                return;
            }

            if (window.bootstrap && window.bootstrap.Tab) {
                try {
                    window.bootstrap.Tab.getOrCreateInstance(tab).show();
                    return;
                } catch (e) {
                    // Fall through to jQuery below.
                }
            }

            if (window.jQuery && $(tab).tab) {
                $(tab).tab('show');
            }
        }

        showNewPaymentTab(activeTab === 'plan' ? '#new-payment-plan-tab' : '#new-payment-patient-tab');

        if (window.jQuery && $.fn.select2) {
            $modal.find('select.select2-new-payment').each(function () {
                $(this).select2({
                    dropdownParent: $modal,
                    width: '100%',
                    placeholder: $(this).data('placeholder') || undefined,
                    allowClear: $(this).find('option:first').val() === ''
                });
            });
        }

        $modal.find('select[data-balance-target-selector]').off('change.new-payment').on('change.new-payment', function () {
            const option = this.selectedOptions && this.selectedOptions[0];
            const balance = option ? parseFloat(option.getAttribute('data-balance') || '0') : 0;
            const wallet = option ? parseFloat(option.getAttribute('data-wallet') || '0') : 0;
            const fmt = { minimumFractionDigits: 2, maximumFractionDigits: 2 };

            $($(this).data('balance-target-selector')).text(balance.toLocaleString('en-US', fmt));

            const walletTarget = $(this).data('wallet-target-selector');
            if (walletTarget) {
                $(walletTarget).text(wallet.toLocaleString('en-US', fmt));
            }

            $($(this).data('alert-target-selector')).removeClass('d-none');
        });

        $modal.find('select[data-balance-target-selector]').each(function () {
            if (this.value) {
                $(this).trigger('change.new-payment');
            }
        });
        }

        // jQuery loads in the layout footer; this fragment can be injected via
        // AJAX before/without it, so poll briefly until it's available.
        if (window.jQuery) {
            boot();
        } else {
            var tries = 0;
            var timer = setInterval(function () {
                if (window.jQuery) {
                    clearInterval(timer);
                    boot();
                } else if (++tries > 200) {
                    clearInterval(timer);
                }
            }, 50);
        }
    })();
</script>
