@props([
    'action',
    'filter',
    'branches' => null,
    'showBranch' => false,
    'print' => false,
    'fields' => [],
    'tab' => null,
    'showDates' => true,
    'dateName' => 'start_date',
    'showEndDate' => true,
    'export' => null,
    'exportCsv' => null,
    'bare' => false,
    'datePicker' => false,
    'datePickerLabel' => 'Date Range',
    'inline' => false,
])

@if(!$bare)
<div class="card mb-4">
    <div class="card-body">
@endif
        <form method="GET" action="{{ $action }}" class="{{ $inline ? 'd-flex flex-wrap gap-2 align-items-end' : 'row g-3 align-items-end' }} report-filter-form">
            @if($tab)
            <input type="hidden" name="tab" value="{{ $tab }}">
            @endif

            @if($showBranch)
            <div class="{{ $inline ? 'flex-fill' : 'col-md-2' }}" @if($inline) style="min-width: 9rem;" @endif>
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                    <option value="">All branches</option>
                    @foreach($branches ?? [] as $branch)
                    <option value="{{ $branch->id }}" {{ (string) $filter->branchId === (string) $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            @foreach($fields as $field)
            <div class="{{ $field['col'] ?? ($inline ? 'flex-fill' : 'col-md-3') }}" @if($inline && !isset($field['col'])) style="min-width: 9rem;" @endif>
                <label class="form-label">{{ $field['label'] }}</label>
                <select name="{{ $field['name'] }}" class="form-select">
                    <option value="">All</option>
                    @foreach($field['options'] as $value => $label)
                    <option value="{{ $value }}" {{ (string) $filter->get($field['name']) === (string) $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @endforeach

                        @if($datePicker)
            <div class="{{ $inline ? 'flex-fill' : 'col-md-4' }}" @if($inline) style="min-width: 12rem;" @endif>
                <label class="form-label">{{ $datePickerLabel }}</label>
                <input type="text"
                       class="form-control report-daterange"
                       placeholder="Select date range"
                       readonly
                       data-start="{{ $filter->start->toDateString() }}"
                       data-end="{{ $filter->end->toDateString() }}">
                <input type="hidden" name="{{ $dateName }}" class="report-range-start" value="{{ $filter->start->toDateString() }}">
                <input type="hidden" name="end_date" class="report-range-end" value="{{ $filter->end->toDateString() }}">
            </div>
            @elseif($showDates)
            <div class="{{ $inline ? 'flex-fill' : 'col-md-2' }}" @if($inline) style="min-width: 9rem;" @endif>
                <label class="form-label">{{ $dateName === 'date' ? 'Date' : 'Start Date' }}</label>
                <input type="date" name="{{ $dateName }}" class="form-control" value="{{ $filter->start->toDateString() }}">
            </div>
            @if($showEndDate)
            <div class="{{ $inline ? 'flex-fill' : 'col-md-2' }}" @if($inline) style="min-width: 9rem;" @endif>
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="{{ $filter->end->toDateString() }}">
            </div>
            @endif
            @endif

            <div class="{{ $inline ? '' : 'col-md-2' }} d-flex align-items-end gap-2">
                @if($export)
                <a href="{{ $export }}" class="btn btn-success">
                    <i class="ti tabler-file-spreadsheet me-1"></i> Export to file
                </a>
                @endif
                @if($exportCsv)
                <a href="{{ $exportCsv }}" class="btn btn-label-success">
                    <i class="ti tabler-file-text me-1"></i> CSV
                </a>
                @endif
            </div>
        </form>

        @error('date_range')
        <div class="alert alert-danger mb-0 mt-3">{{ $message }}</div>
        @enderror

@if(!$bare)
    </div>
</div>
@endif

@push('scripts')
@once
<script>
    // Filters apply immediately on change — no submit button needed.
    $(document).on('change', '.report-filter-form select, .report-filter-form input[type="date"]', function () {
        this.form.submit();
    });

    // Bootstrap date range picker: writes hidden start_date/end_date then submits.
    function initReportDateRange($input) {
        if ($input.data('daterangepicker')) {
            return;
        }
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
    }

    $(function () {
        $('.report-daterange').each(function () {
            initReportDateRange($(this));
        });
    });
</script>
@endonce
@endpush
