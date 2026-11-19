@props([
    'action',
    'filter',
    'branches' => null,
    'showBranch' => false,
    'print' => false,
])

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ $action }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="{{ $filter->start->toDateString() }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="{{ $filter->end->toDateString() }}">
            </div>
            @if($showBranch)
            <div class="col-md-3">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                    <option value="">All branches</option>
                    @foreach($branches ?? [] as $branch)
                    <option value="{{ $branch->id }}" {{ (string) $filter->branchId === (string) $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="ti tabler-filter me-1"></i> Filter
                </button>
                @if($print)
                <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                    <i class="ti tabler-printer me-1"></i> Print
                </button>
                @endif
            </div>
        </form>

        @error('date_range')
        <div class="alert alert-danger mb-0 mt-3">{{ $message }}</div>
        @enderror
    </div>
</div>
