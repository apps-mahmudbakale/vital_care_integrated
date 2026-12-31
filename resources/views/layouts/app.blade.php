<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="layout-navbar-fixed layout-menu-fixed layout-compact"
      dir="ltr"
      data-skin="default"
      data-assets-path="{{ asset('assets') }}/"
      data-template="vertical-menu-template"
      data-bs-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title', 'Dashboard - ' . config('app.name'))</title>
    <meta name="description" content="@yield('description', '')" />

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon/favicon.png') }}" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
          rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/node-waves/node-waves.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/pickr/pickr-themes.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/swiper/swiper.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/flag-icons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/pages/page-profile.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/tagify/tagify.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/typeahead-js/typeahead.css') }}" />
    <link href="{{ asset('libs/summernote/summernote.css') }}" rel="stylesheet">

    <style>
        /* Sortable-column arrows for Livewire DataTable headers.
           Mirrors datatables.bootstrap5.css but without requiring table.dataTable. */
        thead > tr > th.dt-orderable-asc span.dt-column-order:before,
        thead > tr > th.dt-ordering-asc span.dt-column-order:before {
            position: absolute;
            display: block;
            bottom: 50%;
            content: "▲";
            content: "▲"/"";
        }
        thead > tr > th.dt-orderable-desc span.dt-column-order:after,
        thead > tr > th.dt-ordering-desc span.dt-column-order:after {
            position: absolute;
            display: block;
            top: 50%;
            content: "▼";
            content: "▼"/"";
        }
        thead > tr > th.dt-orderable-asc,
        thead > tr > th.dt-orderable-desc,
        thead > tr > th.dt-ordering-asc,
        thead > tr > th.dt-ordering-desc {
            position: relative;
            padding-right: 30px;
        }
        thead > tr > th.dt-orderable-asc span.dt-column-order,
        thead > tr > th.dt-orderable-desc span.dt-column-order,
        thead > tr > th.dt-ordering-asc span.dt-column-order,
        thead > tr > th.dt-ordering-desc span.dt-column-order {
            position: absolute;
            right: 12px;
            top: 0;
            bottom: 0;
            width: 12px;
        }
        thead > tr > th.dt-orderable-asc span.dt-column-order:before,
        thead > tr > th.dt-orderable-asc span.dt-column-order:after,
        thead > tr > th.dt-orderable-desc span.dt-column-order:before,
        thead > tr > th.dt-orderable-desc span.dt-column-order:after,
        thead > tr > th.dt-ordering-asc span.dt-column-order:before,
        thead > tr > th.dt-ordering-asc span.dt-column-order:after,
        thead > tr > th.dt-ordering-desc span.dt-column-order:before,
        thead > tr > th.dt-ordering-desc span.dt-column-order:after {
            font-size: 0.75em;
            color: var(--bs-heading-color, #566a7f);
        }
        thead .dt-column-title[role="button"] {
            cursor: pointer;
        }
    </style>

    <!-- Page CSS -->
    @stack('css')

    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/template-customizer.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
    <script>
        (function () {
            const appBase = @json(rtrim(request()->getBaseUrl(), '/'));
            if (!appBase) return;
            const fix = (el) => {
                if (!el || el.nodeType !== 1 || !el.getAttribute) return;
                const uri = el.getAttribute('data-update-uri');
                if (uri && uri.startsWith('/') && !uri.startsWith(appBase + '/')) {
                    el.setAttribute('data-update-uri', appBase + uri);
                }
            };
            const fixAll = (root) => {
                if (!root) return;
                if (root.nodeType === 1) fix(root);
                if (root.querySelectorAll) root.querySelectorAll('[data-update-uri]').forEach(fix);
            };
            fixAll(document.documentElement);
            new MutationObserver((mutations) => {
                for (const m of mutations) for (const n of m.addedNodes) fixAll(n);
            }).observe(document.documentElement, { childList: true, subtree: true });

            document.addEventListener('livewire:init', () => {
                fixAll(document);
                if (window.livewireScriptConfig && typeof window.livewireScriptConfig.uri === 'string') {
                    const uri = window.livewireScriptConfig.uri;
                    if (uri.startsWith('/') && !uri.startsWith(appBase + '/')) {
                        window.livewireScriptConfig.uri = appBase + uri;
                    }
                }
                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('request', ({ options }) => {
                        if (options && typeof options.uri === 'string') {
                            if (options.uri.startsWith('/') && !options.uri.startsWith(appBase + '/')) {
                                options.uri = appBase + options.uri;
                            }
                        }
                    });
                }
            });
        })();
    </script>

</head>

<body>
<!-- Global page loader -->
<div id="app-loader" style="position:fixed;inset:0;background:rgba(255,255,255,.85);z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;transition:opacity .25s ease;">
    <div class="spinner-border text-primary" style="width:3rem;height:3rem;" role="status">
        <span class="visually-hidden">Loading…</span>
    </div>
    <div class="mt-3 text-muted small">Loading…</div>
</div>
<script>
(function () {
    var loader = document.getElementById('app-loader');
    function hideLoader() {
        if (!loader) return;
        loader.style.opacity = '0';
        setTimeout(function () { loader.remove(); }, 300);
    }
    if (document.readyState === 'complete') {
        hideLoader();
    } else {
        window.addEventListener('load', hideLoader);
        setTimeout(hideLoader, 10000);
    }
})();
</script>
<!-- Layout wrapper -->
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">

        <!-- Menu / Sidebar -->
        @include('layouts.partials.sidebar')
        <!-- / Menu -->

        <!-- Layout container -->
        <div class="layout-page">

            <!-- Navbar -->
            @include('layouts.partials.navbar')
            <!-- / Navbar -->

            <!-- Content wrapper -->
            <div class="content-wrapper">

                <!-- Content -->
                <div class="container-xxl flex-grow-1 container-p-y">
                    @yield('content')
                </div>
                <!-- / Content -->

                <!-- Footer -->
                @include('layouts.partials.footer')
                <!-- / Footer -->

                <div class="content-backdrop fade"></div>
            </div>
            <!-- Content wrapper -->
        </div>
        <!-- / Layout page -->
    </div>

    <!-- Overlay -->
    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
</div>
<!-- / Layout wrapper -->
@include('layouts.partials.global-modal')
<!-- Core JS -->
<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script>
    window.jQuery = window.$ = jQuery;
</script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/node-waves/node-waves.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/i18n/i18n.js') }}"></script>
<script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

<!-- Vendors JS -->
<script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/swiper/swiper.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>

<script src="{{ asset('libs/summernote/summernote.js') }}"></script>



<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Global summernote for standalone #presenting_complaint fields (non-component usage)
        if ($('#presenting_complaint').length && !$('#presenting_complaint').hasClass('note-editable')) {
            $('#presenting_complaint').summernote({
                placeholder: 'Type here...',
                tabsize: 2,
                height: 200,
            });
        }
        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: "{{ session('success') }}",
                customClass: {
                    confirmButton: 'btn btn-primary'
                },
                buttonsStyling: false
            });
        @endif

        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: "{{ session('error') }}",
                customClass: {
                    confirmButton: 'btn btn-primary'
                },
                buttonsStyling: false
            });
        @endif

        @if(session('warning'))
            Swal.fire({
                icon: 'warning',
                title: 'Warning!',
                text: "{{ session('warning') }}",
                customClass: {
                    confirmButton: 'btn btn-primary'
                },
                buttonsStyling: false
            });
        @endif

        @if(session('info'))
            Swal.fire({
                icon: 'info',
                title: 'Info!',
                text: "{{ session('info') }}",
                customClass: {
                    confirmButton: 'btn btn-primary'
                },
                buttonsStyling: false
            });
        @endif
        // Livewire Notification Listener
        document.addEventListener('livewire:init', () => {
            Livewire.on('notify', (event) => {
                // Check if event is array or object (Livewire 3 sometimes wraps args)
                const data = Array.isArray(event) ? event[0] : event;
                Swal.fire({
                    icon: data.type || 'success',
                    title: data.type === 'error' ? 'Error!' : 'Success!',
                    text: data.message,
                    customClass: {
                        confirmButton: 'btn btn-primary'
                    },
                    buttonsStyling: false
                });
            });

            Livewire.on('close-modal', () => {
                $('#global-modal').modal('hide');
            });
        });
        // Global Modal AJAX Loader
        const GLOBAL_MODAL_SIZES = ['modal-sm', 'modal-lg', 'modal-xl', 'modal-fullscreen'];

        window.setGlobalModalSize = function(size) {
            let modalDialog = $('#global-modal-dialog');
            modalDialog.removeClass(GLOBAL_MODAL_SIZES.join(' '));
            if (size && size !== 'md') {
                modalDialog.addClass('modal-' + (size === 'fullscreen' ? 'fullscreen' : size));
            }
        };

        window.notifyFromPayload = function notifyFromPayload(payload) {
            if (!payload || !payload.message) return;
            Swal.fire({
                icon: payload.type || 'success',
                title: payload.type === 'error' ? 'Error!' : 'Success!',
                text: payload.message,
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
        };
        window.globalModalNotify = window.notifyFromPayload;
        const notifyFromPayload = window.notifyFromPayload;

        $(document).on('show.bs.modal', '#global-modal', function() {
            setGlobalModalSize($(this).data('requested-size'));
        });

        $(document).on('click', '[data-bs-target="#global-modal"]', function() {
            let url = $(this).data('url');
            let modal = $('#global-modal');
            let size = $(this).data('size');

            if (!url) return;

            // Default size; findings/views are wide documents
            if (!size && (url.includes('findings') || url.includes('checkins/view') || url.includes('checkins/complaint'))) {
                size = 'xl';
            }
            size = size || 'lg';
            modal.data('requested-size', size);
            setGlobalModalSize(size);

            modal.find('.modal-content').html('<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"></div></div>');

            $.get(url, function(data) {
                modal.find('.modal-content').html(data);
                $(document).trigger('global-modal:loaded');
            }).fail(function(xhr) {
                modal.find('.modal-content').html('<div class="modal-body"><div class="alert alert-danger mb-0">Unable to load form' + (xhr.status ? ' (' + xhr.status + ')' : '') + '.</div></div>');
            });
        });

        // Remember which submit button was clicked so a form can post to two different actions.
        $(document).on('click', '#global-modal form[data-modal-form] [type="submit"][formaction]', function(e) {
            $(this).closest('form').data('submit-action', this.getAttribute('formaction'));
        });

        // Intercept ALL link clicks inside #global-modal and reload the modal
        // content via AJAX instead of doing a full page navigation.
        // This keeps pagination, "retry" links etc. working without leaving the modal.
        $(document).on('click', '#global-modal a[href]', function(e) {
            const href = $(this).attr('href');

            // Let plain anchors (#), mailto:, external links, and explicit [data-bs-dismiss] through
            if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('http') ||
                $(this).is('[data-bs-dismiss]') || $(this).is('[target]') || $(this).closest('[data-no-modal-nav]').length) {
                return;
            }

            e.preventDefault();

            const modal   = $('#global-modal');
            const content = modal.find('.modal-content');

            content.css('opacity', 0.5);

            $.get(href, function(data) {
                content.html(data).css('opacity', 1);
                $(document).trigger('global-modal:loaded');
            }).fail(function(xhr) {
                content.html(
                    '<div class="modal-body"><div class="alert alert-danger mb-0">Could not load page' +
                    (xhr.status ? ' (' + xhr.status + ')' : '') + '.</div></div>'
                ).css('opacity', 1);
            });
        });

        // Modal form submit: <form data-modal-form data-refresh="#selector"|data-reload="1">
        $(document).on('submit', '#global-modal form[data-modal-form]', function(e) {
            e.preventDefault();
            let form = $(this);
            let modal = $('#global-modal');
            let submitBtn = form.find('[type="submit"]').first();
            let originalHtml = submitBtn.html();
            let submitter = e.originalEvent && e.originalEvent.submitter;
            let method = ((submitter && submitter.getAttribute('formmethod')) || form.attr('method') || 'POST').toUpperCase();
            let url = (submitter && submitter.getAttribute('formaction')) || form.data('submit-action') || form.attr('action');

            form.find('.is-invalid').removeClass('is-invalid');
            form.find('.invalid-feedback.dynamic').remove();

            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + (submitBtn.data('loading-text') || 'Saving...'));

            $.ajax({
                url: url,
                method: method === 'GET' ? 'GET' : 'POST',
                data: form.serialize() + (method === 'GET' ? '' : (method !== 'POST' ? '&_method=' + method : '')),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                success: function(res) {
                    notifyFromPayload(res && res.notify);
                    if (res && res.receipt_url) {
                        const receiptWindow = window.open(res.receipt_url, '_blank');
                        if (!receiptWindow) {
                            window.location.href = res.receipt_url;
                            return;
                        }
                    }
                    if (res && res.redirect) {
                        modal.modal('hide');
                        window.location.href = res.redirect;
                        return;
                    }
                    modal.modal('hide');
                    if (form.data('refreshes')) {
                        $(form.data('refreshes')).each(function() {
                            $(this).load(window.location.href + ' ' + this);
                        });
                    }
                    if (form.data('reload')) {
                        window.location.reload();
                    } else if (form.data('refresh')) {
                        $(document).trigger('global-modal:saved', [{ form: form, target: form.data('refresh'), response: res }]);
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).html(originalHtml);
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        $.each(xhr.responseJSON.errors, function(name, messages) {
                            let input = form.find('[name="' + name + '"]').first();

                            // Laravel reports nested fields as notes.0.note,
                            // while the inputs are named notes[0][note].
                            if (!input.length && name.indexOf('.') !== -1) {
                                const parts = name.split('.');
                                const bracketName = parts.shift() + parts.map(function (part) {
                                    return '[' + part + ']';
                                }).join('');
                                input = form.find('[name="' + bracketName + '"]').first();
                            }

                            input.addClass('is-invalid');
                            if (!input.closest('.mb-3, .form-group, .col-md-6, .col-12').find('.dynamic.invalid-feedback').length) {
                                input.after('<div class="invalid-feedback dynamic">' + messages[0] + '</div>');
                            }
                        });
                        return;
                    }
                    let msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.notify?.message)) || 'Something went wrong. Please try again.';
                    notifyFromPayload({ type: 'error', message: msg });
                }
            });
        });
    });
</script>
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/tagify/tagify.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/bloodhound/bloodhound.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/moment/moment.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/jquery-timepicker/jquery-timepicker.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/pickr/pickr.js') }}"></script>
<!-- Main JS -->
<script src="{{ asset('assets/js/main.js') }}"></script>
<script src="{{ asset('assets/js/forms-selects.js') }}"></script>
<script src="{{ asset('assets/js/forms-tagify.js') }}"></script>



<!-- Page JS -->
@stack('scripts')

@auth
@php $reverbConn = config('broadcasting.connections.reverb'); @endphp
@if($reverbConn['key'] ?? null)
<script>
window.__reverb = {
    key: @json($reverbConn['key']),
    host: @json($reverbConn['options']['host'] ?? 'localhost'),
    port: @json((int) ($reverbConn['options']['port'] ?? 8080)),
    scheme: @json($reverbConn['options']['scheme'] ?? 'http'),
    userId: @json(auth()->id()),
    csrf: document.querySelector('meta[name="csrf-token"]').content,
    authEndpoint: @json(url('/broadcasting/auth')),
    latestUrl: @json(route('app.notifications.latest')),
};
</script>
@vite('resources/js/reverb.js')
@endif
@endauth
</body>

</html>
