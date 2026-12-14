<div class="modal-header">
    <h5 class="modal-title">
        <i class="ti tabler-plus me-2"></i>
        Add Service — <span class="text-primary">{{ $selectedPlan->name }}</span>
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form method="POST" action="{{ $storeUrl }}" id="addServiceModalForm">
    @csrf

    {{-- hidden fields submitted with the form --}}
    <input type="hidden" name="category"       id="addSvcCategoryHidden">
    <input type="hidden" name="serviceable_id" id="addSvcServiceableHidden">
    <input type="hidden" name="plan_id"        value="{{ $selectedPlan->id }}">
    <input type="hidden" name="is_primary" value="0">

    <div class="modal-body">

        {{-- Step 1: Category --}}
        <div class="mb-3">
            <label class="form-label fw-semibold">
                Category <span class="text-danger">*</span>
            </label>
            <select id="addSvcCategorySelect" class="form-select" required>
                <option value="">— Select category —</option>
                @foreach($categories as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Step 2: Live search within that category --}}
        <div class="mb-3 d-none" id="addSvcSearchWrap">
            <label class="form-label fw-semibold">Search Service</label>
            <div class="input-group">
                <span class="input-group-text"><i class="ti tabler-search"></i></span>
                <input type="text"
                       id="addSvcSearch"
                       class="form-control"
                       placeholder="Type to search…"
                       autocomplete="off">
                <span class="input-group-text d-none" id="addSvcSpinner">
                    <span class="spinner-border spinner-border-sm text-primary"></span>
                </span>
            </div>

            {{-- Results list --}}
            <div id="addSvcResults" class="mt-2" style="max-height:220px; overflow-y:auto;"></div>

            {{-- Selected item badge --}}
            <div id="addSvcSelectedBadge" class="d-none mt-2">
                <span class="badge bg-label-primary fs-6 py-2 px-3">
                    <i class="ti tabler-check me-1"></i>
                    <span id="addSvcSelectedName"></span>
                    <button type="button" class="btn-close btn-close-sm ms-2 align-middle"
                            id="addSvcClearSelection" style="font-size:.6rem;"></button>
                </span>
            </div>
        </div>

        {{-- Step 3: Custom service name (shown when no existing item is picked) --}}
        <div class="mb-3 d-none" id="addSvcDescWrap">
            <label class="form-label fw-semibold">
                New service name <span class="text-danger">*</span>
            </label>
            <input type="text"
                   name="description"
                   id="addSvcDescription"
                   class="form-control"
                   placeholder="e.g. General Consultation">
            <div class="form-text">No existing match — a new service item will be created.</div>
        </div>

        {{-- Default price --}}
        <div class="mb-0 d-none" id="addSvcPriceWrap">
            <label class="form-label fw-semibold">Default Price (₦)</label>
            <div class="input-group">
                <span class="input-group-text">₦</span>
                <input type="number" name="price" class="form-control"
                       value="0" step="0.01" min="0">
            </div>
            <div class="form-text">Sets the self-pay / private plan price.</div>
        </div>

        {{-- Primary / secondary toggle --}}
        <div class="mb-0 d-none" id="addSvcPrimaryWrap">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_primary" id="addSvcIsPrimary" value="1" checked>
                <label class="form-check-label fw-semibold" for="addSvcIsPrimary">Primary service</label>
            </div>
            <div class="form-text">Turn off if this is a secondary service under the plan.</div>
        </div>

    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary d-none" id="addSvcSubmitBtn">
            <i class="ti tabler-plus me-1"></i> Add Service
        </button>
    </div>
</form>

<script>
(function () {
    const PLAN_ID    = {{ $selectedPlan->id }};
    const AJAX_URL   = '{{ $ajaxUrl }}';
    const CSRF       = document.querySelector('meta[name="csrf-token"]').content;

    // elements
    const form            = document.getElementById('addServiceModalForm');
    const catSelect       = document.getElementById('addSvcCategorySelect');
    const catHidden       = document.getElementById('addSvcCategoryHidden');
    const svcHidden       = document.getElementById('addSvcServiceableHidden');
    const searchWrap      = document.getElementById('addSvcSearchWrap');
    const searchInput     = document.getElementById('addSvcSearch');
    const spinner         = document.getElementById('addSvcSpinner');
    const results         = document.getElementById('addSvcResults');
    const selectedBadge   = document.getElementById('addSvcSelectedBadge');
    const selectedName    = document.getElementById('addSvcSelectedName');
    const clearBtn        = document.getElementById('addSvcClearSelection');
    const descWrap        = document.getElementById('addSvcDescWrap');
    const descInput       = document.getElementById('addSvcDescription');
    const priceWrap       = document.getElementById('addSvcPriceWrap');
    const primaryWrap     = document.getElementById('addSvcPrimaryWrap');
    const submitBtn       = document.getElementById('addSvcSubmitBtn');

    let debounceTimer = null;
    let currentCategory = '';

    // ── helpers ────────────────────────────────────────────────────────────
    function resetSearch() {
        searchInput.value = '';
        results.innerHTML = '';
        svcHidden.value   = '';
        descWrap.classList.add('d-none');
        descInput.value   = '';
        descInput.required = false;
        priceWrap.classList.add('d-none');
        primaryWrap.classList.add('d-none');
        submitBtn.classList.add('d-none');
        selectedBadge.classList.add('d-none');
    }

    function showSelected(id, name, defaultPrice) {
        svcHidden.value = id || '';
        selectedName.textContent = name;
        selectedBadge.classList.remove('d-none');
        results.innerHTML = '';
        searchInput.value = name;

        // existing item selected — no need for custom name
        descWrap.classList.add('d-none');
        descInput.required = false;
        descInput.value    = '';

        // Auto-fill price with the service's default price
        const priceInput = form.querySelector('[name="price"]');
        if (priceInput && defaultPrice !== undefined && defaultPrice !== null) {
            priceInput.value = defaultPrice;
        }

        priceWrap.classList.remove('d-none');
        primaryWrap.classList.remove('d-none');
        submitBtn.classList.remove('d-none');
    }

    function showCustom(name) {
        svcHidden.value = '';
        selectedBadge.classList.add('d-none');

        descWrap.classList.remove('d-none');
        descInput.required = true;
        descInput.value    = name;   // pre-fill with what they typed

        // Reset price to 0 for new custom service
        const priceInput = form.querySelector('[name="price"]');
        if (priceInput) priceInput.value = 0;

        priceWrap.classList.remove('d-none');
        primaryWrap.classList.remove('d-none');
        submitBtn.classList.remove('d-none');
    }

    function renderResults(items, q) {
        if (!items.length && !q) {
            results.innerHTML = '<p class="text-muted small px-1 mb-0">No services found in this category.</p>';
            return;
        }

        const esc = s => s.replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
        const hl  = (text, term) => {
            if (!term) return esc(text);
            const idx = text.toLowerCase().indexOf(term.toLowerCase());
            if (idx === -1) return esc(text);
            return esc(text.slice(0, idx))
                 + '<mark class="p-0">' + esc(text.slice(idx, idx + term.length)) + '</mark>'
                 + esc(text.slice(idx + term.length));
        };

        let html = '<div class="list-group list-group-flush border rounded">';

        items.forEach(item => {
            if (item.on_plan) {
                // Already on this plan — show greyed out, not clickable
                html += `<div class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 text-muted" style="cursor:default;">
                    <span>${hl(item.name, q)}</span>
                    <span class="badge bg-label-success ms-2 text-nowrap">
                        <i class="ti tabler-check me-1"></i>Already added
                    </span>
                </div>`;
            } else {
                const priceLabel = item.default_price > 0
                    ? `<small class="text-muted ms-2">₦${Number(item.default_price).toLocaleString('en-NG', {minimumFractionDigits:2})}</small>`
                    : '';
                html += `<button type="button"
                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 add-svc-pick"
                            data-id="${esc(String(item.id))}"
                            data-name="${esc(item.name)}"
                            data-price="${esc(String(item.default_price ?? 0))}">
                    <span>${hl(item.name, q)}${priceLabel}</span>
                    <i class="ti tabler-chevron-right text-muted ms-2"></i>
                </button>`;
            }
        });

        // "Create new" option when there's a query
        if (q) {
            html += `<button type="button"
                        class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2 text-primary"
                        id="addSvcCreateNew">
                <i class="ti tabler-plus"></i>
                Create "<strong>${esc(q)}</strong>" as a new service
            </button>`;
        }

        html += '</div>';
        results.innerHTML = html;

        // wire pick buttons
        results.querySelectorAll('.add-svc-pick').forEach(btn => {
            btn.addEventListener('click', () => showSelected(btn.dataset.id, btn.dataset.name, btn.dataset.price));
        });

        const createBtn = document.getElementById('addSvcCreateNew');
        if (createBtn) {
            createBtn.addEventListener('click', () => {
                results.innerHTML = '';
                showCustom(searchInput.value.trim());
            });
        }
    }

    function fetchServices(q) {
        spinner.classList.remove('d-none');
        results.innerHTML = '';

        const url = AJAX_URL
            + '?category=' + encodeURIComponent(currentCategory)
            + '&plan_id='  + PLAN_ID
            + (q ? '&q=' + encodeURIComponent(q) : '');

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(items => { spinner.classList.add('d-none'); renderResults(items, q); })
            .catch(() => { spinner.classList.add('d-none'); });
    }

    // ── category change ────────────────────────────────────────────────────
    catSelect.addEventListener('change', function () {
        currentCategory = this.value;
        catHidden.value = this.value;
        resetSearch();

        if (!this.value) {
            searchWrap.classList.add('d-none');
            return;
        }

        searchWrap.classList.remove('d-none');
        searchInput.focus();
        fetchServices('');   // load all for this category immediately
    });

    // ── live search ────────────────────────────────────────────────────────
    searchInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        const q = this.value.trim();

        // If user edits after a selection, clear it
        svcHidden.value = '';
        selectedBadge.classList.add('d-none');
        descWrap.classList.add('d-none');
        descInput.required = false;
        priceWrap.classList.add('d-none');
        primaryWrap.classList.add('d-none');
        submitBtn.classList.add('d-none');

        debounceTimer = setTimeout(() => fetchServices(q), 280);
    });

    // ── clear selection ────────────────────────────────────────────────────
    clearBtn.addEventListener('click', () => {
        resetSearch();
        searchInput.value = '';
        searchInput.focus();
        fetchServices('');
    });

    // ── form submit ────────────────────────────────────────────────────────
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        // Validate: must have either serviceable_id or description
        if (!svcHidden.value && !descInput.value.trim()) {
            descInput.focus();
            descInput.classList.add('is-invalid');
            return;
        }
        descInput.classList.remove('is-invalid');

        const orig = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

        fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(form),
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok) {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'success', message: data.message || 'Service added.' });
                }
                $('#global-modal').modal('hide');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const msg = (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                          || data.message || 'Could not save the service.';
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'error', message: msg });
                }
                submitBtn.disabled = false;
                submitBtn.innerHTML = orig;
            }
        })
        .catch(() => { submitBtn.disabled = false; submitBtn.innerHTML = orig; });
    });
}());
</script>
