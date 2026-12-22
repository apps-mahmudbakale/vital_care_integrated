<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Procedure Consumables</h5>
        </div>
        <div class="card-body">
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="addRequest" class="row g-3 mb-4">
                <div class="col-md-5 position-relative">
                    <label class="form-label" for="consumable_search">Search Consumable</label>
                    <input type="text" id="consumable_search" class="form-control @error('selectedConsumableId') is-invalid @enderror" placeholder="Search item..." wire:model.live="search" autocomplete="off">
                    @if(!empty($consumables))
                        <ul class="list-group position-absolute w-100 z-idx-1 shadow" style="z-index: 1000;">
                            @foreach($consumables as $consumable)
                                <li class="list-group-item list-group-item-action cursor-pointer" wire:click="selectConsumable({{ $consumable->id }}, '{{ $consumable->name }}')">
                                    {{ $consumable->name }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @error('selectedConsumableId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="quantity">Quantity</label>
                    <input type="number" id="quantity" class="form-control @error('quantity') is-invalid @enderror" wire:model="quantity">
                    @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="store">Store</label>
                    <select id="store" class="form-control @error('selectedStoreId') is-invalid @enderror" wire:model="selectedStoreId">
                        <option value="">Select Store</option>
                        @foreach($stores as $store)
                            <option value="{{ $store->id }}">{{ $store->name }}</option>
                        @endforeach
                    </select>
                    @error('selectedStoreId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="ti tabler-plus me-1"></i> Request
                    </button>
                </div>
                <div class="col-12 mt-2">
                    <label class="form-label" for="notes">Notes (Optional)</label>
                    <input type="text" id="notes" class="form-control" wire:model="notes" placeholder="Additional instructions...">
                </div>
            </form>

            <hr>

            @if($requests->count() > 0)
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Quantity</th>
                                <th>Store</th>
                                <th>Status</th>
                                <th>Requested By</th>
                                <th>Date</th>
                                <th width="50">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="table-border-bottom-0">
                            @foreach($requests as $request)
                                <tr>
                                    <td><strong>{{ $request->consumable->name }}</strong></td>
                                    <td>{{ $request->quantity }}</td>
                                    <td>{{ $request->store->name }}</td>
                                    <td>
                                        @if($request->status == 'pending')
                                            <span class="badge bg-label-warning">Pending</span>
                                        @elseif($request->status == 'packaged')
                                            <span class="badge bg-label-info">Packaged</span>
                                        @elseif($request->status == 'done')
                                            <span class="badge bg-label-success">Done</span>
                                        @elseif($request->status == 'cancelled')
                                            <span class="badge bg-label-danger">Cancelled</span>
                                        @else
                                            <span class="badge bg-label-secondary">{{ ucfirst($request->status) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $request->user->name }}</td>
                                    <td><small>{{ $request->created_at->format('d M, H:i') }}</small></td>
                                    <td>
                                        @if($request->status == 'pending')
                                            <button class="btn btn-sm btn-icon btn-text-danger rounded-pill" wire:click="deleteRequest({{ $request->id }})" title="Delete Request" onclick="return confirm('Delete this request?')">
                                                <i class="ti tabler-trash icon-sm"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center text-muted my-4">
                    <i class="ti tabler-first-aid-kit icon-xl mb-2"></i>
                    <p>No consumable requests for this procedure yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>
