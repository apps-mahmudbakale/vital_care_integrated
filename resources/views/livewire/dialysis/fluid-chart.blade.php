<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Fluid Chart</h5>
        <span class="badge bg-label-info">{{ number_format($totalVolume, 1) }} ml total</span>
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-2 mb-4">
            <div class="col-md-3">
                <label class="form-label small mb-0">Route</label>
                <select wire:model="route" class="form-select form-select-sm @error('route') is-invalid @enderror">
                    @foreach(\App\Models\DialysisFluidEntry::ROUTES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('route') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">Volume (ml)</label>
                <input type="number" step="0.01" wire:model="volume" class="form-control form-control-sm @error('volume') is-invalid @enderror">
                @error('volume') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">Administered At</label>
                <input type="datetime-local" wire:model="administeredAt" class="form-control form-control-sm @error('administeredAt') is-invalid @enderror">
                @error('administeredAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">Notes</label>
                <div class="input-group input-group-sm">
                    <input type="text" wire:model="notes" class="form-control" placeholder="Optional">
                    <button class="btn btn-primary" wire:click="addEntry" title="Add entry">
                        <i class="ti tabler-plus"></i>
                    </button>
                </div>
            </div>
        </div>
        @endcan

        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr><th>Time</th><th>Route</th><th class="text-end">Volume (ml)</th><th>Notes</th><th>Recorded By</th>@can('update-dialysis')<th style="width: 60px;"></th>@endcan</tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                    <tr>
                        <td>{{ $entry->administered_at?->format('d M Y H:i') }}</td>
                        <td>{{ \App\Models\DialysisFluidEntry::ROUTES[$entry->route] ?? ucfirst($entry->route) }}</td>
                        <td class="text-end fw-semibold">{{ number_format($entry->volume, 2) }}</td>
                        <td>{{ $entry->notes ?? '—' }}</td>
                        <td>{{ $entry->user?->FullName() ?? 'System' }}</td>
                        @can('update-dialysis')
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteEntry({{ $entry->id }})"
                                wire:confirm="Delete this fluid entry?" title="Delete">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No fluid entries recorded.</td></tr>
                    @endforelse
                </tbody>
                @if($entries->isNotEmpty())
                <tfoot>
                    <tr class="fw-semibold">
                        <td colspan="2">Total</td>
                        <td class="text-end">{{ number_format($totalVolume, 2) }} ml</td>
                        <td colspan="{{ auth()->user()?->can('update-dialysis') ? 3 : 2 }}"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
