@extends('layouts.app')

@section('title', 'Admissions')

@section('content')

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">

        {{-- Header --}}
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Admissions</h5>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="nav-align-top nav-tabs-shadow">

            <ul class="nav nav-tabs nav-fill" id="admissionsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $initialTab === 'inbound' ? 'active' : '' }}"
                            role="tab"
                            data-bs-toggle="tab"
                            data-bs-target="#admission-inbound"
                            data-tab="inbound"
                            aria-controls="admission-inbound"
                            aria-selected="{{ $initialTab === 'inbound' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-inbox icon-sm me-1_5"></i>
                            Inbound
                            @if($requests->isNotEmpty())
                                <span class="badge rounded-pill badge-center h-px-20 w-px-20 bg-label-danger ms-1_5">
                                    {{ $requests->count() }}
                                </span>
                            @endif
                        </span>
                        <i class="icon-base ti tabler-inbox icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $initialTab === 'active' ? 'active' : '' }}"
                            role="tab"
                            data-bs-toggle="tab"
                            data-bs-target="#admission-active"
                            data-tab="active"
                            aria-controls="admission-active"
                            aria-selected="{{ $initialTab === 'active' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-user-check icon-sm me-1_5"></i>
                            Active Admissions
                        </span>
                        <i class="icon-base ti tabler-user-check icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $initialTab === 'discharged' ? 'active' : '' }}"
                            role="tab"
                            data-bs-toggle="tab"
                            data-bs-target="#admission-discharged"
                            data-tab="discharged"
                            aria-controls="admission-discharged"
                            aria-selected="{{ $initialTab === 'discharged' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-user-x icon-sm me-1_5"></i>
                            Discharged
                        </span>
                        <i class="icon-base ti tabler-user-x icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $initialTab === 'beds' ? 'active' : '' }}"
                            role="tab"
                            data-bs-toggle="tab"
                            data-bs-target="#admission-beds"
                            data-tab="beds"
                            aria-controls="admission-beds"
                            aria-selected="{{ $initialTab === 'beds' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-bed icon-sm me-1_5"></i>
                            Bed Status
                        </span>
                        <i class="icon-base ti tabler-bed icon-sm d-sm-none"></i>
                    </button>
                </li>
            </ul>

            {{-- Tab Content --}}
            <div class="tab-content">

                <div class="tab-pane fade {{ $initialTab === 'inbound' ? 'show active' : '' }}"
                     id="admission-inbound"
                     role="tabpanel"
                     data-loaded="{{ $initialTab === 'inbound' ? 'true' : 'false' }}"
                     data-tab-content="inbound">
                    @if($initialTab === 'inbound')
                        @include('admissions.tabs.inbound')
                    @endif
                </div>

                <div class="tab-pane fade {{ $initialTab === 'active' ? 'show active' : '' }}"
                     id="admission-active"
                     role="tabpanel"
                     data-loaded="{{ $initialTab === 'active' ? 'true' : 'false' }}"
                     data-tab-content="active">
                    @if($initialTab === 'active')
                        @include('admissions.tabs.active')
                    @endif
                </div>

                <div class="tab-pane fade {{ $initialTab === 'discharged' ? 'show active' : '' }}"
                     id="admission-discharged"
                     role="tabpanel"
                     data-loaded="{{ $initialTab === 'discharged' ? 'true' : 'false' }}"
                     data-tab-content="discharged">
                    @if($initialTab === 'discharged')
                        @include('admissions.tabs.discharged')
                    @endif
                </div>

                <div class="tab-pane fade {{ $initialTab === 'beds' ? 'show active' : '' }}"
                     id="admission-beds"
                     role="tabpanel"
                     data-loaded="{{ $initialTab === 'beds' ? 'true' : 'false' }}"
                     data-tab-content="beds">
                    @if($initialTab === 'beds')
                        @include('admissions.tabs.beds')
                    @endif
                </div>

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Tab selection is persisted via URL hash + history, like patient profile.
    const initialAdmissionTab = @json($initialTab);

    function getAdmissionTabFromUrl() {
        return window.location.hash.replace('#', '');
    }

    function activateAdmissionTab(tab) {
        const button = document.querySelector('#admissionsTabs button[data-tab="' + tab + '"]');

        if (!button) return;

        const tabApi = (window.bootstrap && window.bootstrap.Tab)
            ? window.bootstrap.Tab
            : window.Tab;

        if (tabApi && typeof tabApi.getOrCreateInstance === 'function') {
            tabApi.getOrCreateInstance(button).show();
        } else {
            button.click();
        }
    }

    history.replaceState(
        { admissionTab: initialAdmissionTab },
        '',
        window.location.href
    );

    document.querySelectorAll('#admissionsTabs button[data-tab]').forEach(function (button) {
        button.addEventListener('click', function () {
            const tab = button.dataset.tab;

            if (window.location.hash !== '#' + tab) {
                history.pushState({ admissionTab: tab }, '', '#' + tab);
            }
        });
    });

    const initialTabFromUrl = getAdmissionTabFromUrl();
    if (initialTabFromUrl) {
        activateAdmissionTab(initialTabFromUrl);
    }

    window.addEventListener('popstate', function (event) {
        const tab = (event.state && event.state.admissionTab)
            || getAdmissionTabFromUrl()
            || initialAdmissionTab;

        activateAdmissionTab(tab);
    });

    function showLoader(container) {
        container.innerHTML = `
            <div class="d-flex flex-column align-items-center justify-content-center py-5">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <span class="text-muted">Loading content, please wait...</span>
            </div>
        `;
    }

    function showError(container, message) {
        const tab = container.dataset.tabContent;
        container.innerHTML = `
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="ti tabler-alert-circle me-2"></i>
                <div>
                    ${message}
                    <button type="button"
                            class="btn btn-sm btn-outline-danger ms-2"
                            onclick="loadAdmissionTab('${tab}', true)">
                        Try Again
                    </button>
                </div>
            </div>
        `;
    }

    function initAdmissionSelect2(root) {
        if (!window.jQuery || !window.jQuery.fn.select2) return;

        root.querySelectorAll('select.select2-admission-filter').forEach(function (select) {
            const $select = window.jQuery(select);

            if ($select.hasClass('select2-hidden-accessible')) return;

            $select.select2({
                placeholder: select.dataset.placeholder || 'Search...',
                allowClear: true,
                width: '100%'
            });
        });
    }

    function initAdmissionDateRange(root) {
        if (!window.jQuery || !window.jQuery.fn.daterangepicker || !window.moment) return;

        root.querySelectorAll('input.admission-date-range').forEach(function (input) {
            if (input.dataset.rangeReady === '1') return;

            const form = input.closest('form[data-admission-tab-filter]');

            if (!form) return;

            const fromInput = form.querySelector('input[name="discharged_from"]');
            const toInput = form.querySelector('input[name="discharged_to"]');

            const options = {
                autoUpdateInput: false,
                autoApply: true,
                opens: 'left',
                showDropdowns: true,
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                },
                locale: {
                    format: 'DD MMM YYYY',
                    cancelLabel: 'Clear',
                    separator: ' – ',
                },
            };

            if (fromInput && toInput && fromInput.value && toInput.value) {
                options.startDate = moment(fromInput.value, 'YYYY-MM-DD');
                options.endDate = moment(toInput.value, 'YYYY-MM-DD');
            }

            window.jQuery(input).daterangepicker(options);

            input.dataset.rangeReady = '1';

            window.jQuery(input)
                .on('apply.daterangepicker', function (event, picker) {
                    fromInput.value = picker.startDate.format('YYYY-MM-DD');
                    toInput.value = picker.endDate.format('YYYY-MM-DD');
                    input.value = picker.startDate.format('DD MMM YYYY') + ' – ' + picker.endDate.format('DD MMM YYYY');
                    form.requestSubmit();
                })
                .on('cancel.daterangepicker', function () {
                    fromInput.value = '';
                    toInput.value = '';
                    input.value = '';
                    form.requestSubmit();
                });
        });
    }

    window.loadAdmissionTab = async function (tab, forceReload = false, params = {}) {
        const container = document.querySelector(`[data-tab-content="${tab}"]`);

        if (!container) return;

        if (container.dataset.loaded === 'true' && !forceReload) {
            return;
        }

        const query = new URLSearchParams(params).toString();
        let url = "{{ route('app.admissions.tabs.load', ['tab' => '__tab__']) }}"
            .replace('__tab__', encodeURIComponent(tab));

        if (query) {
            url += (url.includes('?') ? '&' : '?') + query;
        }

        showLoader(container);

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            });

            if (!response.ok) {
                throw new Error(`Unable to load tab content (HTTP ${response.status}). Please try again.`);
            }

            container.innerHTML = await response.text();
            initAdmissionSelect2(container);
            initAdmissionDateRange(container);
            container.dataset.loaded = 'true';
        } catch (error) {
            container.dataset.loaded = 'false';
            showError(container, error.message);
            console.error('Admission tab error:', error);
        }
    };

    document.querySelectorAll('#admissionsTabs button[data-bs-toggle="tab"]').forEach(function (button) {
        button.addEventListener('shown.bs.tab', function (event) {
            const tab = event.target.dataset.tab;

            if (tab) {
                loadAdmissionTab(tab);
            }
        });
    });

    // Filters inside AJAX-loaded tabs reload only that tab.
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-admission-tab-filter]');

        if (!form) return;

        event.preventDefault();

        const params = Object.fromEntries(new FormData(form).entries());
        loadAdmissionTab(form.dataset.admissionTabFilter, true, params);
    });

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-clear-admission-filter]');

        if (!button) return;

        const form = button.closest('form[data-admission-tab-filter]');

        if (!form) return;

        form.reset();

        if (window.jQuery && window.jQuery.fn.select2) {
            window.jQuery(form).find('select').val('').trigger('change.select2');
        }

        loadAdmissionTab(form.dataset.admissionTabFilter, true, {});
    });

    document.addEventListener('input', function (event) {
        const form = event.target.closest('form[data-admission-tab-filter]');

        if (!form || event.target.tagName !== 'INPUT') return;
        if (event.target.classList.contains('select2-search__field')) return;
        if (event.target.type === 'date') return;

        clearTimeout(form._filterTimer);
        form._filterTimer = setTimeout(function () {
            form.requestSubmit();
        }, 400);
    });

    document.addEventListener('change', function (event) {
        const form = event.target.closest('form[data-admission-tab-filter]');

        if (form && (event.target.tagName === 'SELECT' || event.target.type === 'date')) {
            form.requestSubmit();
        }

        if (event.target.id === 'beds-available-only') {
            const onlyFree = event.target.checked;

            document.querySelectorAll('[data-bed-tile]').forEach(function (tile) {
                tile.classList.toggle('d-none', onlyFree && tile.dataset.occupied === '1');
            });

            document.querySelectorAll('[data-ward-card]').forEach(function (card) {
                const anyVisible = Array.from(card.querySelectorAll('[data-bed-tile]'))
                    .some(function (tile) {
                        return !tile.classList.contains('d-none');
                    });

                card.classList.toggle('d-none', !anyVisible);
            });
        }
    });

    // The initially selected pane is server-rendered, so only load the rest on demand.
    document.querySelectorAll('.tab-pane[data-tab-content]').forEach(function (pane) {
        if (pane.dataset.loaded !== 'true') {
            pane.addEventListener('shown.bs.tab', function () {
                loadAdmissionTab(pane.dataset.tabContent);
            });
        }
    });

    initAdmissionSelect2(document);
    initAdmissionDateRange(document);
});
</script>
@endpush
