@php
    $plans = $filterOptions['plans'] ?? collect();
    $categories = $filterOptions['categories'] ?? [];
    $hasFilters = collect(['plan_id', 'type', 'category', 'status', 'search', 'start', 'stop'])
        ->contains(fn ($key) => filled($filters[$key] ?? null));
    // Allow callers to override the AJAX swap target(s). Defaults to the main bills results div.
    $filterTargets = $filterTargets ?? ['#bills-results'];
    // Allow callers to give each embedded instance a unique form ID so multiple
    // filter bars on the same page (e.g. billing/index tabs) don't clobber each other.
    $filterFormId = $filterFormId ?? 'insurance-filter-form';
@endphp
<div class="card-body border-bottom py-3">
    <form method="GET" action="{{ $filterAction }}" class="row g-2 align-items-end insurance-filter-form"
          id="{{ $filterFormId }}" data-targets="{{ json_encode($filterTargets) }}" data-mode="{{ $mode }}">
        <input type="hidden" name="mode" value="{{ $mode }}">
        @if(!empty($filters['patient_id']))
            <input type="hidden" name="patient_id" value="{{ $filters['patient_id'] }}">
        @endif
        @if(!empty($filters['admission_id']))
            <input type="hidden" name="admission_id" value="{{ $filters['admission_id'] }}">
        @endif
        <input type="hidden" name="start" value="{{ $filters['start'] ?? '' }}" class="filter-start">
        <input type="hidden" name="stop" value="{{ $filters['stop'] ?? '' }}" class="filter-stop">

        <div class="col-xl-3 col-md-6">
            <label class="form-label small fw-semibold mb-1">Insurance Plan</label>
            <select name="plan_id" class="form-select form-select-sm">
                <option value="">All Plans</option>
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((string) ($filters['plan_id'] ?? '') === (string) $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-xl-2 col-md-6">
            <label class="form-label small fw-semibold mb-1">Transaction Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">All Types</option>
                <option value="insurance" @selected(($filters['type'] ?? '') === 'insurance')>Insurance Credit</option>
                <option value="self_pay" @selected(($filters['type'] ?? '') === 'self_pay')>Self Pay</option>
            </select>
        </div>

        <div class="col-xl-2 col-md-6">
            <label class="form-label small fw-semibold mb-1">Category</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category['value'] }}" @selected(($filters['category'] ?? '') === $category['value'])>{{ $category['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-xl-2 col-md-6">
            <label class="form-label small fw-semibold mb-1">Date Range</label>
            <input type="text" id="{{ $filterFormId }}-date-range" class="form-control form-control-sm bills-date-range"
                   placeholder="Any date" autocomplete="off"
                   value="{{ !empty($filters['start']) && !empty($filters['stop']) ? \Carbon\Carbon::parse($filters['start'])->format('d M Y') . ' – ' . \Carbon\Carbon::parse($filters['stop'])->format('d M Y') : '' }}">
        </div>

        <div class="col-xl-3 col-md-12">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="ti tabler-search"></i></span>
                <input type="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Patient, hospital no, service or ref">
                <a href="{{ $filterAction }}?mode={{ $mode }}"
                   class="btn btn-outline-secondary filter-reset-btn"
                   style="{{ $hasFilters ? '' : 'display: none;' }}" title="Reset filters">
                    <i class="ti tabler-x"></i>
                </a>
                <button type="submit" class="btn btn-primary">
                    <span class="spinner-border spinner-border-sm d-none filter-loader"></span>
                    <i class="ti tabler-filter filter-icon"></i>
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('{{ $filterFormId }}');
        if (!form || form.dataset.wired === '1') return;
        form.dataset.wired = '1';

        const targets = JSON.parse(form.dataset.targets || '[]');
        const isDebtors = form.dataset.mode === 'debtors';
        const loader    = form.querySelector('.filter-loader');
        const icon      = form.querySelector('.filter-icon');
        const rangeInput = form.querySelector('.bills-date-range');
        const startInput = form.querySelector('.filter-start');
        const stopInput  = form.querySelector('.filter-stop');
        let seq = 0;

        function setLoading(on) {
            if (loader) loader.classList.toggle('d-none', !on);
            if (icon)   icon.classList.toggle('d-none', on);
            targets.forEach(sel => document.querySelectorAll(sel).forEach(el => el.style.opacity = on ? '.4' : ''));
        }

        async function apply() {
            const my = ++seq;
            const qs = new URLSearchParams(new FormData(form)).toString();
            const url = form.action + (qs ? '?' + qs : '');
            setLoading(true);
            try {
                const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error('Bad response: ' + res.status);
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                if (my !== seq) return;

                targets.forEach(sel => {
                    const from = doc.querySelector(sel);
                    const to   = document.querySelector(sel);
                    if (from && to) to.innerHTML = from.innerHTML;
                });

                const summary = doc.querySelector('[data-debtors-summary]');
                const currentSummary = document.querySelector('[data-debtors-summary]');
                if (isDebtors && summary && currentSummary) currentSummary.innerHTML = summary.innerHTML;

                const header  = doc.querySelector('[data-bills-summary]');
                const current = document.querySelector('[data-bills-summary]');
                if (header && current) current.innerHTML = header.innerHTML;

                const reset        = doc.querySelector('.filter-reset-btn');
                const currentReset = form.querySelector('.filter-reset-btn');
                if (reset && currentReset) currentReset.style.display = reset.style.display;

                history.pushState(null, '', url);
                if (window.rebindBillsTable)       window.rebindBillsTable();
                if (window.rebindReviewTab)        window.rebindReviewTab();
                if (window.rebindInsuranceBillsTab) window.rebindInsuranceBillsTab();
                document.dispatchEvent(new CustomEvent('bills:filtered'));
            } catch (e) {
                window.location.href = url;
            } finally {
                if (my === seq) setLoading(false);
            }
        }

        form.querySelectorAll('select').forEach(select => select.addEventListener('change', apply));
        form.querySelector('input[name="search"]').addEventListener('search', apply);

        if (rangeInput) {
            $(rangeInput).daterangepicker({
                autoUpdateInput: false,
                autoApply: true,
                opens: 'left',
                drops: 'down',
                showDropdowns: true,
                locale: { format: 'DD MMM YYYY', cancelLabel: 'Clear', separator: ' \u2013 ' }
            });
            $(rangeInput).on('apply.daterangepicker', function (ev, picker) {
                startInput.value = picker.startDate.format('YYYY-MM-DD');
                stopInput.value  = picker.endDate.format('YYYY-MM-DD');
                $(this).val(picker.startDate.format('DD MMM YYYY') + ' \u2013 ' + picker.endDate.format('DD MMM YYYY'));
                apply();
            });
            $(rangeInput).on('cancel.daterangepicker', function () {
                startInput.value = '';
                stopInput.value  = '';
                $(this).val('').attr('placeholder', 'Any date');
                apply();
            });
        }
    })();
</script>
@endpush
