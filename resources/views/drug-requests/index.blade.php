@extends('layouts.app')

@section('title', 'Pharmacy Requests')

@push('css')
<style>
    .empty-state { padding: 60px 20px; text-align: center; }
    .empty-state i { font-size: 3rem; color: #d9dee3; display: block; margin-bottom: 12px; }
    .nav-tabs .nav-link .badge { font-size: 0.7rem; vertical-align: middle; }
</style>
@endpush

@section('content')

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1"><span class="text-muted fw-light">Pharmacy /</span> Requests</h4>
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

<livewire:pharmacy.index />

{{-- ══════════════════════════════════════════════════════════
     New Drug Request Modal (JS/AJAX — posts to store route)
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
    const COUNT_URL    = @json(route('app.drug-requests.count'));
    const STORE_URL    = @json(route('app.drug-requests.store'));
    const GENERICS_URL = @json(route('app.drug-generics.list'));
    const PATIENTS_URL = @json(route('app.patients.search'));

    /* ── Notify Livewire tables + badge counts to refresh ──────────────── */
    function notifyPharmacyChanged() {
        if (window.Livewire) {
            Livewire.dispatch('pharmacy-requests-changed');
        }
    }

    /* ── Badge auto-refresh every 30 s ─────────────────────────────────── */
    function refreshBadges() {
        $.getJSON(COUNT_URL, function (data) {
            $('#badge-pending').text(data.pending);
            $('#badge-packaged').text(data.packaged);
            $('#badge-history').text(data.history);
        });
    }
    setInterval(refreshBadges, 30000);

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
                notifyPharmacyChanged();
                refreshBadges();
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

    /* ── Reload tables after modal/global actions ──────────────────────── */
    $(document).on('submit', '#global-modal form', function () {
        setTimeout(notifyPharmacyChanged, 1200);
    });

    $(document).on('submit', '.collect-form', function () {
        setTimeout(notifyPharmacyChanged, 1200);
    });

    /* ── Cancel / Return: prompt for a reason before submitting ────────── */
    $(document).on('submit', '.reason-form', function (e) {
        const form = this;
        if (form.dataset.reasonConfirmed === '1') {
            setTimeout(notifyPharmacyChanged, 1200);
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
