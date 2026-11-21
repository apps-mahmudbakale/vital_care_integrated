<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Checklist</h5>
        @can('update-dialysis')
        <span class="badge bg-label-secondary">
            {{ $items->where('is_done', true)->count() }}/{{ $items->count() }} done
        </span>
        @endcan
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-2 mb-4">
            <div class="col-md-10">
                <input type="text" wire:model="description" class="form-control @error('description') is-invalid @enderror"
                    placeholder="Add a checklist item..." wire:keydown.enter="addItem">
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" wire:click="addItem">
                    <i class="ti tabler-plus me-1"></i> Add
                </button>
            </div>
        </div>
        @endcan

        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr><th style="width: 50px;"></th><th>Item</th><th>Completed</th>@can('update-dialysis')<th style="width: 60px;"></th>@endcan</tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr>
                        <td>
                            @can('update-dialysis')
                            <input class="form-check-input" type="checkbox" wire:click="toggleItem({{ $item->id }})"
                                {{ $item->is_done ? 'checked' : '' }} id="check-{{ $item->id }}">
                            @else
                            <i class="ti {{ $item->is_done ? 'tabler-circle-check text-success' : 'tabler-circle' }}"></i>
                            @endcan
                        </td>
                        <td class="{{ $item->is_done ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ $item->description }}
                        </td>
                        <td>
                            @if($item->is_done)
                            <small class="text-muted">{{ $item->doneBy?->name ?? 'System' }} · {{ $item->done_at?->format('d M Y H:i') }}</small>
                            @else
                            <span class="badge bg-label-warning">Pending</span>
                            @endif
                        </td>
                        @can('update-dialysis')
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteItem({{ $item->id }})"
                                wire:confirm="Delete this checklist item?" title="Delete">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No checklist items yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
