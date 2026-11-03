{{--
  Shared billing filter bar.

  Expects:
    - $filterAction  form action URL (current page)
    - $filterOptions array with keys: categories, payers, payment_methods
                     (see Billing::filterOptions())
    - $filterTotal   total number of records after filtering
    - $filterAjax    (optional) config for AJAX reloading:
                     ['targets' => [...selectors swapped from response...],
                      'cleanup' => [...selectors to hide after a swap...],
                      'selectAll' => '...checkbox to uncheck after a swap...']
                     When omitted (or AJAX is unavailable) the form falls
                     back to a normal page load.
--}}
@php
    $filterAjax = $filterAjax ?? [];
    $activeFilters = collect(['category', 'payer', 'status', 'payment_method'])
        ->filter(fn ($key) => request()->filled($key))
        ->all();
    $hasFilters = count($activeFilters) > 0;
@endphp
<div class="card-body border-bottom py-3">
    <form method="GET" action="{{ $filterAction }}" class="row g-2 align-items-end billing-filter-form"
          data-ajax='{{ json_encode($filterAjax) }}'>
        <div class="col-md-3 col-6">
            <label class="form-label small fw-semibold mb-1">Transaction Type</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">All Types</option>
                <option value="none" @selected(request('payment_method') === 'none')>No Payment Yet</option>
                <option value="wallet" @selected(request('payment_method') === 'wallet')>Wallet</option>
                <option value="credit" @selected(request('payment_method') === 'credit')>Credit</option>
                @foreach($filterOptions['payment_methods'] as $pm)
                    <option value="pm:{{ $pm->id }}" @selected(request('payment_method') === 'pm:' . $pm->id)>{{ $pm->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 col-6">
            <label class="form-label small fw-semibold mb-1">Payer</label>
            <select name="payer" class="form-select form-select-sm">
                <option value="">All Payers</option>
                @foreach($filterOptions['payers'] as $payer)
                    <option value="{{ $payer['id'] }}" @selected(request('payer') === $payer['id'])>{{ $payer['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 col-6">
            <label class="form-label small fw-semibold mb-1">Service Category</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($filterOptions['categories'] as $category)
                    <option value="{{ $category['value'] }}" @selected(request('category') === $category['value'])>{{ $category['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 col-6">
            <label class="form-label small fw-semibold mb-1">Payment Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                <option value="unpaid" @selected(request('status') === 'unpaid')>Unpaid</option>
            </select>
        </div>

        <div class="col-md-4 d-flex align-items-center gap-2 flex-wrap">
            <span id="filter-loader" class="text-primary small d-none align-items-center" role="status">
                <span class="spinner-border spinner-border-sm me-1"></span> Loading…
            </span>
            <noscript>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="ti tabler-filter me-1"></i> Apply Filters
                </button>
            </noscript>
            <a href="{{ $filterAction }}" id="filter-reset" class="btn btn-outline-secondary btn-sm"
               style="{{ $hasFilters ? '' : 'display: none;' }}">
                <i class="ti tabler-x me-1"></i> Reset
            </a>
<!--            <small class="text-muted ms-auto" id="filter-total">{{ number_format($filterTotal) }} record(s)</small>-->
        </div>
    </form>
</div>

@push('scripts')
<script>
    (function () {
        const form = document.querySelector('.billing-filter-form');
        if (!form || form.dataset.wired === '1') return;
        form.dataset.wired = '1';

        let cfg = {};
        try { cfg = JSON.parse(form.dataset.ajax || '{}'); } catch (e) { cfg = {}; }
        const targets = Array.isArray(cfg.targets) ? cfg.targets : [];
        const cleanup = Array.isArray(cfg.cleanup) ? cfg.cleanup : [];
        const selectAll = cfg.selectAll || null;
        const loader = form.querySelector('#filter-loader');
        const resetBtn = form.querySelector('#filter-reset');
        const totalEl = form.querySelector('#filter-total');
        let seq = 0;

        function setLoading(loading) {
            if (loader) loader.classList.toggle('d-none', !loading);
            targets.forEach(sel => document.querySelectorAll(sel).forEach(el => {
                el.style.opacity = loading ? '.4' : '';
            }));
        }

        async function apply(url) {
            const my = ++seq;
            setLoading(true);
            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('Bad response: ' + res.status);

                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                if (my !== seq) return; // a newer selection superseded this request

                targets.forEach(sel => {
                    const from = doc.querySelector(sel);
                    const to = document.querySelector(sel);
                    if (from && to) to.innerHTML = from.innerHTML;
                });

                const newTotal = doc.querySelector('#filter-total');
                if (newTotal && totalEl) totalEl.textContent = newTotal.textContent;

                const newReset = doc.querySelector('#filter-reset');
                if (newReset && resetBtn) resetBtn.style.display = newReset.style.display;

                cleanup.forEach(sel => {
                    const el = document.querySelector(sel);
                    if (el) el.style.display = 'none';
                });
                if (selectAll) {
                    const el = document.querySelector(selectAll);
                    if (el) el.checked = false;
                }

                history.pushState(null, '', url);
            } catch (e) {
                // Graceful fallback: normal full-page load with the filters applied
                if (my === seq) window.location.href = url;
            } finally {
                if (my === seq) setLoading(false);
            }
        }

        // Apply automatically as soon as any filter changes — no Apply click needed
        form.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', function () {
                const qs = new URLSearchParams(new FormData(form)).toString();
                apply(form.action + (qs ? '?' + qs : ''));
            });
        });

        // Keep the back button in sync with filter changes
        window.addEventListener('popstate', function () {
            window.location.reload();
        });
    })();
</script>
@endpush
