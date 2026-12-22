<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Consumables</h5>
        @can('update-dialysis')
        <span class="text-muted small">Stock and billing are handled by the consumables module.</span>
        @endcan
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-2 mb-4">
            <div class="col-md-5">
                <label class="form-label small mb-0">Stock consumable</label>
                <select wire:model="consumableId" class="form-select form-select-sm @error('consumableId') is-invalid @enderror">
                    <option value="">— Enter free-text item —</option>
                    @foreach($consumables as $consumable)
                    <option value="{{ $consumable->id }}">{{ $consumable->name }} ({{ $consumable->stock_quantity }} in stock)</option>
                    @endforeach
                </select>
                @error('consumableId') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-0">Or item name</label>
                <input type="text" wire:model="item" class="form-control form-control-sm @error('item') is-invalid @enderror"
                    placeholder="Free-text item...">
                @error('item') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0">Qty</label>
                <input type="number" wire:model="quantity" class="form-control form-control-sm @error('quantity') is-invalid @enderror" min="1">
                @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button class="btn btn-sm btn-primary w-100" wire:click="addUse" title="Add consumable">
                    <i class="ti tabler-plus"></i>
                </button>
            </div>
        </div>
        @endcan

        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr><th>Item</th><th>Qty</th><th>Request</th><th>Status</th>@can('update-dialysis')<th style="width: 60px;"></th>@endcan</tr>
                </thead>
                <tbody>
                    @forelse($uses as $use)
                    <tr>
                        <td class="fw-semibold">{{ $use->item }}</td>
                        <td>{{ $use->quantity }}</td>
                        <td>
                            @if($use->consumableRequest)
                            <a href="{{ route('app.consumable-requests.show', $use->consumable_request_id) }}" target="_blank">
                                {{ $use->consumableRequest->bill_ref ?? ('#' . $use->consumable_request_id) }}
                            </a>
                            @else
                            <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $status = $use->consumableRequest?->status ?? $use->status;
                            @endphp
                            <span class="badge bg-label-{{ $status === 'done' || $status === 'dispensed' ? 'success' : ($status === 'packaged' ? 'info' : ($status === 'cancelled' ? 'danger' : 'warning')) }}">
                                {{ ucfirst($status) }}
                            </span>
                        </td>
                        @can('update-dialysis')
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteUse({{ $use->id }})"
                                wire:confirm="Remove this consumable?" title="Remove">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No consumables recorded for this session.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
