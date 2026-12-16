@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">General Report</h4>
            <p class="text-muted mb-0">Hospital-wide analytics and activity</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    {{-- Tabs styled like the billing page --}}
    <div class="report-tabs-wrapper mb-4">
        <ul class="nav nav-tabs report-tabs" role="tablist">
            @foreach($tabs as $key => $label)
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                       href="{{ request()->fullUrlWithQuery(['tab' => $key, 'page' => 1]) }}"
                       role="tab">
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">{{ $tabs[$tab] }}</h5>
                <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
            </div>
            <x-reports.filter-bar
                bare
                :action="route('app.reports.general')"
                :filter="$filter"
                :branches="$branches"
                :show-branch="$is_super_admin"
                :fields="$filterFields"
                :tab="$tab"
                :date-picker="in_array($tab, ['visits', 'registrations', 'diagnoses', 'consultations', 'admissions'])"
                :date-picker-label="$tab === 'registrations' ? 'Registration Date' : ($tab === 'diagnoses' ? 'Diagnosis Date' : ($tab === 'consultations' ? 'Consultation Date' : ($tab === 'admissions' ? 'Admission Date' : 'Visit Date')))"
                :print="true"
                :export="route('app.reports.export', array_merge(['report' => 'general.'.$tab], request()->query()))"
            />
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>

<style>
    .report-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        overflow-y: hidden;
        white-space: nowrap;
        border-bottom: 1px solid #e5e7eb;
        scrollbar-width: thin;
    }

    .report-tabs .nav-link {
        color: #697a8d;
        border: 0;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        padding: 12px 16px;
        font-weight: 500;
    }

    .report-tabs .nav-link:hover {
        color: #198754;
    }

    .report-tabs .nav-link.active {
        color: #198754;
        background: transparent;
        border-bottom: 2px solid #198754;
        font-weight: 600;
    }

    .report-tabs-wrapper {
        overflow: hidden;
    }
</style>

@push('scripts')
<script>
    $(function () {
        $('.report-daterange').each(function () {
            const $input = $(this);
            const $form = $input.closest('form');

            $input.daterangepicker({
                autoUpdateInput: false,
                autoApply: true,
                opens: 'left',
                startDate: moment($input.data('start'), 'YYYY-MM-DD'),
                endDate: moment($input.data('end'), 'YYYY-MM-DD'),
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
            }, function (start, end) {
                $input.val(start.format('DD MMM YYYY') + ' – ' + end.format('DD MMM YYYY'));
            });

            const picker = $input.data('daterangepicker');
            if (picker && picker.startDate && picker.endDate) {
                $input.val(picker.startDate.format('DD MMM YYYY') + ' – ' + picker.endDate.format('DD MMM YYYY'));
            }

            $input.on('apply.daterangepicker', function (ev, p) {
                $form.find('.report-range-start').val(p.startDate.format('YYYY-MM-DD'));
                $form.find('.report-range-end').val(p.endDate.format('YYYY-MM-DD'));
                $form.submit();
            }).on('cancel.daterangepicker', function () {
                $input.val('');
                const p = $(this).data('daterangepicker');
                if (p) {
                    p.startDate = null;
                    p.endDate = null;
                }
                $form.find('.report-range-start, .report-range-end').val('');
                $form.submit();
            });
        });
    });
</script>
@endpush
@endsection
