@extends('layouts.app')

@section('title', 'Pharmacy Requests')

@push('css')
<style>
    .pharmacy-tab-pane { min-height: 300px; }
    .tab-loading { text-align:center; padding: 60px 0; color: #a1acb8; }
    .tab-loading .spinner-border { width: 2rem; height: 2rem; }
    .tab-error { text-align:center; padding: 60px 0; color: #ff4c51; }
    .nav-tabs .nav-link .badge { font-size: 0.7rem; vertical-align: middle; }
    .search-tab-input { max-width: 280px; }
    .empty-state { padding: 60px 20px; text-align: center; }
    .empty-state i { font-size: 3rem; color: #d9dee3; display: block; margin-bottom: 12px; }
</style>
@endpush

@section('content')

{{-- Breadcrumb --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1">Pharmacy Requests</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb breadcrumb-style1 mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ route('app.dashboard') }}"><i class="ti tabler-home icon-xs"></i></a>
                </li>
                <li class="breadcrumb-item active">Pharmacy</li>
            </ol>
        </nav>
    </div>
    <button type="button"
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#newDrugRequestModal">
        <i class="ti tabler-plus me-1"></i> New Request
    </button>
</div>

{{-- Tab Navigation --}}
<div class="card">
    <div class="card-header border-bottom p-0">
        <ul class="nav nav-tabs border-0" id="pharmacyTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-3"
                        id="tab-pending"
                        data-bs-toggle="tab"
                        data-bs-target="#pane-pending"
                        type="button" role="tab"
                        data-tab-url="{{ route('app.drug-requests.tab.pending') }}">
                    <i class="ti tabler-clock me-1"></i>
                    Pending Requests
                    <span class="badge bg-label-warning ms-1" id="badge-pending">{{ $pendingCount }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-3"
                        id="tab-packaged"
                        data-bs-toggle="tab"
                        data-bs-target="#pane-packaged"
                        type="button" role="tab"
                        data-tab-url="{{ route('app.drug-requests.tab.packaged') }}">
                    <i class="ti tabler-package me-1"></i>
                    Awaiting Collection
                    <span class="badge bg-label-secondary ms-1" id="badge-packaged">{{ $packagedCount }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="pharmacyTabContent">

        {{-- ── Tab 1: Pending ── --}}
        <div class="tab-pane fade pharmacy-tab-pane" id="pane-pending" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom flex-wrap gap-2">
                <div class="input-group search-tab-input">
                    <span class="input-group-text"><i class="ti tabler-search icon-xs"></i></span>
                    <input type="text" id="search-pending" class="form-control" placeholder="Search patient, drug, ref…">
                </div>
                <button class="btn btn-sm btn-label-primary" id="refresh-pending">
                    <i class="ti tabler-refresh icon-xs me-1"></i> Refresh
                </button>
            </div>
            <div id="content-pending">
                <div class="tab-loading">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 small">Loading…</p>
                </div>
            </div>
        </div>

        {{-- ── Tab 2: Awaiting Collection ── --}}
        <div class="tab-pane fade pharmacy-tab-pane" id="pane-packaged" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom flex-wrap gap-2">
                <div class="input-group search-tab-input">
                    <span class="input-group-text"><i class="ti tabler-search icon-xs"></i></span>
                    <input type="text" id="search-packaged" class="form-control" placeholder="Search patient, drug, ref…">
                </div>
                <button class="btn btn-sm btn-label-primary" id="refresh-packaged">
                    <i class="ti tabler-refresh icon-xs me-1"></i> Refresh
                </button>
            </div>
            <div id="content-packaged">
                <div class="tab-loading">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 small">Loading…</p>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     New Drug Request Modal (Livewire-backed)
     ══════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="newDrugRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content" id="newDrugRequestModalContent">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-pill me-2"></i>New Pharmacy Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">

                {{-- Patient --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold">Patient <span class="text-danger">*</span></label>
                    <select id="nr-patient" class="form-select" style="width:100%">
                        <option value=""></option>
                    </select>
                    <div id="nr-patient-error" class="text-danger small mt-1 d-none">Please select a patient.</div>
                </div>

                {{-- Medication rows --}}
                <div id="nr-rows"></div>

                <button type="button" class="btn btn-sm btn-label-success mt-1" id="nr-add-row">
                    <i class="ti tabler-plus icon-xs me-1"></i> Add Medication
                </button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="nr-submit">
                    <span id="nr-submit-text"><i class="ti tabler-send me-1"></i> Submit Request</span>
                    <span id="nr-submit-spinner" class="d-none spinner-border spinner-border-sm"></span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Row template (hidden, cloned by JS) --}}
<template id="nr-row-tpl">
    <div class="card mb-3 border border-label-primary nr-row" data-index="__IDX__">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 nr-row-title">Drug #1</h6>
                <button type="button" class="btn btn-sm btn-label-danger nr-remove-row">
                    <i class="ti tabler-trash icon-xs me-1"></i> Remove
                </button>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Drug (Generic) <span class="text-danger">*</span></label>
                    <select class="form-select nr-generic select2-generic" name="rows[__IDX__][generic_id]"
                            data-placeholder="Search drug…" style="width:100%"></select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Qty <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="rows[__IDX__][quantity]" min="1" value="1">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Dosage <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="rows[__IDX__][dosage]" placeholder="e.g. 500mg">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Frequency <span class="text-danger">*</span></label>
                    <select class="form-select" name="rows[__IDX__][frequency]">
                        <option value="">-- Select --</option>
                        <option>Once daily</option>
                        <option>Twice daily</option>
                        <option>Three times daily</option>
                        <option>Four times daily</option>
                        <option>Every 6 hours</option>
                        <option>Every 8 hours</option>
                        <option>Every 12 hours</option>
                        <option>As needed (PRN)</option>
                        <option>At bedtime</option>
                        <option>Stat (immediately)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Duration <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="rows[__IDX__][duration]" min="1" placeholder="7">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Unit</label>
                    <select class="form-select" name="rows[__IDX__][duration_unit]">
                        <option value="days">Days</option>
                        <option value="weeks">Weeks</option>
                        <option value="months">Months</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pharmacy Store</label>
                    <select class="form-select" name="rows[__IDX__][store_id]">
                        <option value="">Any available store</option>
                        @foreach(\App\Models\PharmacyStore::orderBy('name')->get() as $store)
                        <option value="{{ $store->id }}">{{ $store->name }}@if($store->location) ({{ $store->location }})@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Special Instructions</label>
                    <textarea class="form-control" name="rows[__IDX__][notes]" rows="2"
                              placeholder="Take with food, avoid alcohol…"></textarea>
                </div>
            </div>
        </div>
    </div>
</template>

@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    /* ── Constants ─────────────────────────────────────────────────────── */
    const PENDING_URL  = @json(route('app.drug-requests.tab.pending'));
    const PACKAGED_URL = @json(route('app.drug-requests.tab.packaged'));
    const COUNT_URL    = @json(route('app.drug-requests.count'));
    const STORE_URL    = @json(route('app.drug-requests.store'));
    const LS_KEY       = 'pharmacyActiveTab';

    /* ── Tab AJAX loader ────────────────────────────────────────────────── */
    const loaded = { pending: false, packaged: false };
    let searchTimers = {};

    function loadTab(tabId, extraParams) {
        const urls    = { pending: PENDING_URL, packaged: PACKAGED_URL };
        const url     = urls[tabId];
        const $target = $('#content-' + tabId);
        const params  = Object.assign({ search: $('#search-' + tabId).val() || '' }, extraParams || {});

        $target.html('<div class="tab-loading"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 small">Loading…</p></div>');

        $.get(url, params)
            .done(function (html) {
                $target.html(html);
                loaded[tabId] = true;
                // re-attach pagination links inside tab
                $target.off('click', '.pagination a').on('click', '.pagination a', function (e) {
                    e.preventDefault();
                    const pageUrl = $(this).attr('href');
                    const sep = pageUrl.includes('?') ? '&' : '?';
                    $.get(pageUrl + sep + 'search=' + encodeURIComponent(params.search))
                        .done(html2 => $target.html(html2));
                });
            })
            .fail(function () {
                $target.html('<div class="tab-error"><i class="ti tabler-alert-circle" style="font-size:2rem;display:block;margin-bottom:8px;"></i>Failed to load. <button class="btn btn-sm btn-label-primary ms-2" onclick="loadTab(\'' + tabId + '\')">Retry</button></div>');
            });
    }

    /* ── Tab switching & persistence ────────────────────────────────────── */
    function activateTab(tabId) {
        const btn = document.getElementById('tab-' + tabId);
        if (!btn) return;
        bootstrap.Tab.getOrCreateInstance(btn).show();
    }

    document.querySelectorAll('#pharmacyTabs [data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function (e) {
            const tabId = e.target.id.replace('tab-', '');
            localStorage.setItem(LS_KEY, tabId);
            if (!loaded[tabId]) loadTab(tabId);
        });
    });

    /* ── Search with debounce ───────────────────────────────────────────── */
    ['pending', 'packaged'].forEach(function (tabId) {
        document.getElementById('search-' + tabId).addEventListener('input', function () {
            clearTimeout(searchTimers[tabId]);
            searchTimers[tabId] = setTimeout(function () { loadTab(tabId); }, 350);
        });

        document.getElementById('refresh-' + tabId).addEventListener('click', function () {
            loaded[tabId] = false;
            loadTab(tabId);
        });
    });

    /* ── Badge auto-refresh every 30 s ─────────────────────────────────── */
    function refreshBadges() {
        $.getJSON(COUNT_URL, function (data) {
            $('#badge-pending').text(data.pending);
            $('#badge-packaged').text(data.packaged);
        });
    }
    setInterval(refreshBadges, 30000);

    /* ── Reload active tab after modal actions ──────────────────────────── */
    function reloadActiveTab() {
        const active = localStorage.getItem(LS_KEY) || 'pending';
        loaded[active] = false;
        loadTab(active);
        refreshBadges();
    }

    // Listen for fill/collect form success (Swal confirms redirect, we intercept)
    $(document).on('pharmacy:reload', reloadActiveTab);

    /* ── On page load: restore tab ──────────────────────────────────────── */
    $(function () {
        const saved = localStorage.getItem(LS_KEY) || 'pending';
        activateTab(saved);
        // The shown.bs.tab event fires and loads the tab.
        // Also pre-load if shown.bs.tab doesn't fire (already active):
        setTimeout(function () {
            if (!loaded[saved]) loadTab(saved);
        }, 100);
    });

    /* ═══════════════════════════════════════════════════════════════════
       NEW REQUEST MODAL — pure jQuery/AJAX (no Livewire dependency)
       ═══════════════════════════════════════════════════════════════════ */
    let nrRowCount = 0;

    function nrNextIndex() {
        return nrRowCount++;
    }

    function initSelect2Generic($sel) {
        if ($sel.hasClass('select2-hidden-accessible')) return;
        $sel.select2({
            placeholder: 'Search drug…',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#newDrugRequestModal'),
            ajax: {
                url: '{{ route("app.drug-requests.tab.pending") }}', // reused server — override below
                delay: 300,
                data: function (p) { return { search: p.term }; },
                processResults: function () { return { results: [] }; }
            }
        });
        // Replace ajax with static generics loaded inline
        $sel.select2({
            placeholder: 'Search drug…',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#newDrugRequestModal'),
            data: window._nrGenerics || []
        });
    }

    function addNrRow() {
        const idx  = nrNextIndex();
        const tpl  = document.getElementById('nr-row-tpl').innerHTML
            .replace(/__IDX__/g, idx);
        const $row = $(tpl);
        $row.find('.nr-row-title').text('Drug #' + (idx + 1));
        $('#nr-rows').append($row);
        initSelect2Generic($row.find('.select2-generic'));
        updateNrRemoveButtons();
    }

    function updateNrRemoveButtons() {
        const rows = $('#nr-rows .nr-row');
        rows.find('.nr-remove-row').toggle(rows.length > 1);
    }

    // Load generics for Select2
    $.getJSON('{{ route("app.drug-requests.tab.pending") }}?_generics=1', function (data) {
        window._nrGenerics = data;
    }).fail(function () { window._nrGenerics = []; });

    // Fetch generics via dedicated endpoint
    $.ajax({
        url: '/app/drug-generics-list',
        success: function (data) { window._nrGenerics = data; },
        error: function () { window._nrGenerics = []; }
    });

    $('#nr-add-row').on('click', addNrRow);

    $(document).on('click', '.nr-remove-row', function () {
        $(this).closest('.nr-row').remove();
        updateNrRemoveButtons();
        // Re-number titles
        $('#nr-rows .nr-row').each(function (i) {
            $(this).find('.nr-row-title').text('Drug #' + (i + 1));
        });
    });

    // Patient Select2
    const $modal = $('#newDrugRequestModal');

    $modal.on('shown.bs.modal', function () {
        const $pat = $('#nr-patient');
        if (!$pat.hasClass('select2-hidden-accessible')) {
            $pat.select2({
                placeholder: 'Search by name or hospital number…',
                allowClear: true,
                width: '100%',
                dropdownParent: $modal,
                minimumInputLength: 1,
                ajax: {
                    url: '/app/patients/search',
                    dataType: 'json',
                    delay: 300,
                    data: function (p) { return { q: p.term }; },
                    processResults: function (data) {
                        return {
                            results: data.map(function (p) {
                                return { id: p.id, text: p.name + ' (' + p.hospital_no + ')' };
                            })
                        };
                    }
                }
            });
        }

        if ($('#nr-rows .nr-row').length === 0) addNrRow();
    });

    $modal.on('hidden.bs.modal', function () {
        // Reset form
        const $pat = $('#nr-patient');
        if ($pat.hasClass('select2-hidden-accessible')) $pat.val(null).trigger('change');
        $('#nr-rows').empty();
        nrRowCount = 0;
        $('#nr-patient-error').addClass('d-none');
    });

    // Submit
    $('#nr-submit').on('click', function () {
        const patientId = $('#nr-patient').val();
        if (!patientId) {
            $('#nr-patient-error').removeClass('d-none');
            return;
        }
        $('#nr-patient-error').addClass('d-none');

        // Collect row data
        const rows = [];
        let valid = true;
        $('#nr-rows .nr-row').each(function () {
            const genericId = $(this).find('.nr-generic').val();
            const quantity  = $(this).find('[name$="[quantity]"]').val();
            const dosage    = $(this).find('[name$="[dosage]"]').val();
            const frequency = $(this).find('[name$="[frequency]"]').val();
            const duration  = $(this).find('[name$="[duration]"]').val();
            const durationUnit = $(this).find('[name$="[duration_unit]"]').val();
            const storeId   = $(this).find('[name$="[store_id]"]').val();
            const notes     = $(this).find('[name$="[notes]"]').val();

            if (!genericId || !quantity || !dosage || !frequency || !duration) {
                valid = false;
                return false;
            }
            rows.push({ generic_id: genericId, quantity, dosage, frequency,
                        duration, duration_unit: durationUnit, store_id: storeId, notes });
        });

        if (!valid) {
            Swal.fire({ icon: 'warning', title: 'Incomplete', text: 'Please fill in all required fields for every medication row.', customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
            return;
        }

        const $btn = $('#nr-submit');
        $btn.prop('disabled', true);
        $('#nr-submit-text').addClass('d-none');
        $('#nr-submit-spinner').removeClass('d-none');

        $.ajax({
            url: STORE_URL,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                patient_id: patientId,
                rows: rows
            },
            success: function (resp) {
                $modal.modal('hide');
                Swal.fire({ icon: 'success', title: 'Success!', text: 'Drug request submitted.', timer: 2000, showConfirmButton: false });
                reloadActiveTab();
            },
            error: function (xhr) {
                const errors = xhr.responseJSON && xhr.responseJSON.errors
                    ? Object.values(xhr.responseJSON.errors).flat().join('\n')
                    : (xhr.responseJSON && xhr.responseJSON.message) || 'An error occurred.';
                Swal.fire({ icon: 'error', title: 'Error', text: errors, customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
            },
            complete: function () {
                $btn.prop('disabled', false);
                $('#nr-submit-text').removeClass('d-none');
                $('#nr-submit-spinner').addClass('d-none');
            }
        });
    });

    /* ── Intercept fill/collect redirects to reload tabs ───────────────── */
    // After global-modal form submit succeeds (redirect returns flash)
    $(document).on('submit', '#global-modal form', function () {
        setTimeout(reloadActiveTab, 1200);
    });

})();
</script>
@endpush
