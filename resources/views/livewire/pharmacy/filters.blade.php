{{-- Shared filter bar for pharmacy request tabs --}}
<div class="px-4 py-3 border-bottom">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" wire:model.live.debounce.400ms="search" class="form-control"
                   placeholder="Patient, drug or ref…">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Location</label>
            <select wire:model.live="branch_id" class="form-select">
                <option value="">All Locations</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">From</label>
            <input type="date" wire:model.live="date_from" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">To</label>
            <input type="date" wire:model.live="date_to" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Per Page</label>
            <select wire:model.live="perPage" class="form-select">
                <option value="10">10</option>
                <option value="15">15</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>
    </div>
    @if($search !== '' || $branch_id !== '' || $date_from !== '' || $date_to !== '')
        <div class="mt-2">
            <button type="button" wire:click="clearFilters" class="btn btn-sm btn-label-secondary">
                <i class="ti tabler-x me-1"></i> Clear Filters
            </button>
        </div>
    @endif
</div>
