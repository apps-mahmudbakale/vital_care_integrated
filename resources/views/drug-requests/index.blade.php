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
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-3"
                        id="tab-history"
                        data-bs-toggle="tab"
                        data-bs-target="#pane-history"
                        type="button" role="tab"
                        data-tab-url="{{ route('app.drug-requests.tab.history') }}">
                    <i class="ti tabler-history me-1"></i>
                    History
                    <span class="badge bg-label-secondary ms-1" id="badge-history">{{ $historyCount }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="pharmacyTabContent">

        {{-- ── Tab 1: Pending ── --}}
        <div class="tab-pane fade pharmacy-tab-pane" id="pane-pending" role="tabpanel">
            <div class="px-4 py-3 border-bottom">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti tabler-search icon-xs"></i></span>
                            <input type="text" id="search-pending" class="form-control" placeholder="Search patient, drug, ref…">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Location</label>
                        <select id="branch-pending" class="form-select">
                            <option value="">All Locations</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Prescription Date</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti tabler-calendar icon-xs"></i></span>
                            <input type="text" id="daterange-pending" class="form-control date-range-picker"
                                   placeholder="Any date" readonly autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-sm btn-label-primary" id="refresh-pending" title="Refresh">
                            <i class="ti tabler-refresh icon-xs me-1"></i> Refresh
                        </button>
                        <button class="btn btn-sm btn-label-secondary" id="clear-pending" title="Clear filters">
                            <i class="ti tabler-filter-off icon-xs"></i>
                        </button>
                    </div>
                </div>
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
            <div class="px-4 py-3 border-bottom">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti tabler-search icon-xs"></i></span>
                            <input type="text" id="search-packaged" class="form-control" placeholder="Search patient, drug, ref…">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Location</label>
                        <select id="branch-packaged" class="form-select">
                            <option value="">All Locations</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Prescription Date</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti tabler-calendar icon-xs"></i></span>
                            <input type="text" id="daterange-packaged" class="form-control date-range-picker"
                                   placeholder="Any date" readonly autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-sm btn-label-primary" id="refresh-packaged" title="Refresh">
                            <i class="ti tabler-refresh icon-xs me-1"></i> Refresh
                        </button>
                        <button class="btn btn-sm btn-label-secondary" id="clear-packaged" title="Clear filters">
                            <i class="ti tabler-filter-off icon-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div id="content-packaged">
                <div class="tab-loading">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 small">Loading…</p>
                </div>
            </div>
        </div>

        {{-- ── Tab 3: History (completed / cancelled) ── --}}
        <div class="tab-pane fade pharmacy-tab-pane" id="pane-history" role="tabpanel">
            <div class="px-4 py-3 border-bottom">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti tabler-search icon-xs"></i></span>
                            <input type="text" id="search-history" class="form-control" placeholder="Search patient, drug, ref…">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Location</label>
                        <select id="branch-history" class="form-select">
                            <option value="">All Locations</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Prescription Date</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti tabler-calendar icon-xs"></i></span>
                            <input type="text" id="daterange-history" class="form-control date-range-picker"
                                   placeholder="Any date" readonly autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-sm btn-label-primary" id="refresh-history" title="Refresh">
                            <i class="ti tabler-refresh icon-xs me-1"></i> Refresh
                        </button>
                        <button class="btn btn-sm btn-label-secondary" id="clear-history" title="Clear filters">
                            <i class="ti tabler-filter-off icon-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div id="content-history">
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
    const HISTORY_URL  = @json(route('app.drug-requests.tab.history'));
    const COUNT_URL    = @json(route('app.drug-requests.count'));
    const STORE_URL    = @json(route('app.drug-requests.store'));
    const GENERICS_URL = @json(route('app.drug-generics.list'));
    const PATIENTS_URL = @json(route('app.patients.search'));
    const LS_KEY       = 'pharmacyActiveTab';

    /* ── Tab AJAX loader ────────────────────────────────────────────────── */
    const loaded = { pending: false, packaged: false, history: false };
    let searchTimers = {};

    // Bind pagination links inside a loaded tab (re-bound after every replace)
    function bindPagination($target, tabId, params) {
        $target.off('click', '.pagination a').on('click', '.pagination a', function (e) {
            e.preventDefault();
            // withQueryString() already carries search + filters on the page links
            const nextUrl = $(this).attr('href');

            $.get(nextUrl).done(function (html) {
                $target.html(html);
                bindPagination($target, tabId, params);
            });
        });
    }

    function loadTab(tabId, extraParams) {
        const urls    = { pending: PENDING_URL, packaged: PACKAGED_URL, history: HISTORY_URL };
        const url     = urls[tabId];
        if (!url) return;
        const $target = $('#content-' + tabId);
        const params  = Object.assign(readFilters(tabId), extraParams || {});

        $target.html('<div class="tab-loading"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 small">Loading…</p></div>');

        $.get(url, params)
            .done(function (html) {
                $target.html(html);
                loaded[tabId] = true;
                bindPagination($target, tabId, params);
            })
            .fail(function () {
                $target.html('<div class="tab-error"><i class="ti tabler-alert-circle" style="font-size:2rem;display:block;margin-bottom:8px;"></i>Failed to load. <button type="button" class="btn btn-sm btn-label-primary ms-2" data-retry-tab="' + tabId + '">Retry</button></div>');
            });
    }

    // Expose on window so inline handlers / other scripts can reach it
    window.loadTab = loadTab;

    // Delegated retry handler (works for dynamically injected markup)
    $(document).on('click', '[data-retry-tab]', function () {
        const tabId = $(this).data('retry-tab');
        loadTab(tabId);
    });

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

    /* ── Search & filters ───────────────────────────────────────────────── */
    function readFilters(tabId) {
        const pickerApi = $('#daterange-' + tabId).data('daterangepicker');
        // Only send a range when the user has actually picked one — the picker
        // defaults startDate/endDate to today even before any selection.
        const hasRange = $('#daterange-' + tabId).val() && pickerApi && pickerApi.startDate && pickerApi.endDate;
        const range = hasRange
            ? {
                from: pickerApi.startDate.format('YYYY-MM-DD'),
                to:   pickerApi.endDate.format('YYYY-MM-DD'),
              }
            : { from: '', to: '' };

        return {
            search:    $('#search-' + tabId).val() || '',
            branch_id: $('#branch-' + tabId).val() || '',
            from:      range.from,
            to:        range.to,
        };
    }

    ['pending', 'packaged', 'history'].forEach(function (tabId) {
        $('#daterange-' + tabId).daterangepicker({
            autoUpdateInput: false,
            autoApply: true,
            opens: 'left',
            startDate: moment().startOf('month'),
            endDate: moment(),
            ranges: {
                'Today':        [moment(), moment()],
                'Yesterday':    [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days':  [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month':   [moment().startOf('month'), moment().endOf('month')],
                'Last Month':   [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
            },
            locale: {
                format: 'DD MMM YYYY',
                cancelLabel: 'Clear',
            },
        });

        $('#daterange-' + tabId)
            .on('apply.daterangepicker', function (ev, picker) {
                $(this).val(picker.startDate.format('DD MMM YYYY') + ' – ' + picker.endDate.format('DD MMM YYYY'));
                loadTab(tabId);
            })
            .on('cancel.daterangepicker', function () {
                $(this).val('');
                const picker = $(this).data('daterangepicker');
                if (picker) {
                    picker.startDate = null;
                    picker.endDate = null;
                }
                loadTab(tabId);
            });

        document.getElementById('search-' + tabId).addEventListener('input', function () {
            clearTimeout(searchTimers[tabId]);
            searchTimers[tabId] = setTimeout(function () { loadTab(tabId); }, 350);
        });

        ['branch'].forEach(function (field) {
            const el = document.getElementById(field + '-' + tabId);
            if (el) el.addEventListener('change', function () { loadTab(tabId); });
        });

        document.getElementById('clear-' + tabId).addEventListener('click', function () {
            $('#search-' + tabId).val('');
            $('#branch-' + tabId).val('');
            const $dr = $('#daterange-' + tabId);
            $dr.val('');
            const picker = $dr.data('daterangepicker');
            if (picker) {
                picker.startDate = null;
                picker.endDate = null;
            }
            loadTab(tabId);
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
            $('#badge-history').text(data.history);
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
                url: GENERICS_URL,
                dataType: 'json',
                delay: 300,
                data: function (p) { return { q: p.term || '' }; },
                processResults: function (data) {
                    return { results: data };
                }
            },
            templateResult: function (item) {
                return item.text || item.name || '';
            },
            templateSelection: function (item) {
                return item.text || item.name || '';
            }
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
                    url: PATIENTS_URL,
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

    /* ── Collect: plain submit, then refresh the tab ───────────────────── */
    $(document).on('submit', '.collect-form', function () {
        setTimeout(reloadActiveTab, 1200);
    });

    /* ── Cancel / Return: prompt for a reason before submitting ────────── */
    $(document).on('submit', '.reason-form', function (e) {
        const form = this;
        if (form.dataset.reasonConfirmed === '1') {
            setTimeout(reloadActiveTab, 1200);
            return;
        }
        e.preventDefault();
        const action = $(form).find('button[type=submit]').text().trim();
        Swal.fire({
            title: action,
            input: 'textarea',
            inputLabel: 'Reason',
            inputPlaceholder: 'Why is this prescription being cancelled or returned?',
            inputAttributes: { maxlength: 500 },
            showCancelButton: true,
            confirmButtonText: action,
            customClass: { confirmButton: 'btn btn-primary me-2', cancelButton: 'btn btn-label-secondary' },
            buttonsStyling: false,
            inputValidator: (value) => (!value || !value.trim()) ? 'Please provide a reason.' : undefined,
        }).then((result) => {
            if (!result.isConfirmed) return;
            let input = form.querySelector('input[name="reason"]');
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'reason';
                form.appendChild(input);
            }
            input.value = result.value;
            form.dataset.reasonConfirmed = '1';
            form.submit();
        });
    });

})();
</script>
@endpush
