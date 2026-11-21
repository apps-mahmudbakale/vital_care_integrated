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
])

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ $action }}" class="row g-3 align-items-end">
            @if($tab)
            <input type="hidden" name="tab" value="{{ $tab }}">
            @endif

            @if($showDates)
            <div class="col-md-2">
                <label class="form-label">{{ $dateName === 'date' ? 'Date' : 'Start Date' }}</label>
                <input type="date" name="{{ $dateName }}" class="form-control" value="{{ $filter->start->toDateString() }}">
            </div>
            @if($showEndDate)
            <div class="col-md-2">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="{{ $filter->end->toDateString() }}">
            </div>
            @endif
            @endif

            @if($showBranch)
            <div class="col-md-2">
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
            <div class="col-md-2">
                <label class="form-label">{{ $field['label'] }}</label>
                <select name="{{ $field['name'] }}" class="form-select">
                    <option value="">All</option>
                    @foreach($field['options'] as $value => $label)
                    <option value="{{ $value }}" {{ (string) $filter->get($field['name']) === (string) $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @endforeach

            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="ti tabler-filter me-1"></i> Filter
                </button>
                @if($print)
                <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                    <i class="ti tabler-printer me-1"></i> Print
                </button>
                @endif
                @if($export)
                <a href="{{ $export }}" class="btn btn-success">
                    <i class="ti tabler-file-spreadsheet me-1"></i> Excel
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
    </div>
</div>
