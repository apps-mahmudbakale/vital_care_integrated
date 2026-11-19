<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="mb-0">Covered Services</h6>
            <small class="text-muted">Limit = maximum covered uses. Blank means unlimited.</small>
        </div>
        <button type="button" class="btn btn-sm btn-label-secondary" wire:click="syncTariffs">
            <i class="ti tabler-refresh me-1"></i> Sync tariffs
        </button>
    </div>

    <div class="row g-3">
        <!-- Add / Edit Item Form -->
        <div class="col-md-4">
            <div class="border rounded p-3 bg-light">
                <h6 class="mb-3">{{ $editingItemId ? 'Edit Service' : 'Add Service to Package' }}</h6>
                <form wire:submit.prevent="saveItem">
                    <div class="mb-3">
                        <label class="form-label">Service Type</label>
                        <select wire:model.live="service_type" class="form-select">
                            <option value="lab_test">Laboratory Test</option>
                            <option value="radiology_test">Radiology Scan</option>
                            <option value="procedure">Medical Procedure</option>
                            <option value="drug">Pharmacy (Drug)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Service</label>
                        <select wire:model="service_id" class="form-select">
                            <option value="">Select Service</option>
                            @foreach($this->availableServices as $service)
                                <option value="{{ $service->id }}">{{ $service->name }}</option>
                            @endforeach
                        </select>
                        @error('service_id') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Covered Uses (Optional)</label>
                        <input wire:model="limit" type="number" min="1" class="form-control" placeholder="Leave empty for unlimited">
                        <div class="form-text">Maximum number of times this service is covered in one episode.</div>
                        @error('limit') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            {{ $editingItemId ? 'Update Service' : 'Add Service' }}
                        </button>
                        @if($editingItemId)
                            <button type="button" class="btn btn-label-secondary" wire:click="$set('editingItemId', null)">Cancel edit</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Items List -->
        <div class="col-md-8">
            <div class="table-responsive border rounded">
                <table class="table table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Type</th>
                            <th>Service Name</th>
                            <th>Covered Uses</th>
                            <th>Tariff</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php $tariff = $this->tariffStatus($item); @endphp
                            <tr>
                                <td>
                                    @if($item->itemable_type === 'App\Models\LabTest')
                                        <span class="badge bg-label-info">Lab</span>
                                    @elseif($item->itemable_type === 'App\Models\RadiologyTest')
                                        <span class="badge bg-label-warning">Rad</span>
                                    @elseif($item->itemable_type === 'App\Models\Procedure')
                                        <span class="badge bg-label-success">Proc</span>
                                    @elseif($item->itemable_type === 'App\Models\Drug')
                                        <span class="badge bg-label-primary">Drug</span>
                                    @else
                                        <span class="badge bg-label-secondary">Other</span>
                                    @endif
                                </td>
                                <td>{{ $item->itemable->name ?? 'Unknown Service' }}</td>
                                <td>
                                    @if($item->limit)
                                        <span class="badge bg-label-primary">{{ $item->limit }}x max</span>
                                    @else
                                        <span class="badge bg-label-success">Unlimited</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $tariff['synced'] ? 'bg-label-success' : 'bg-label-warning' }}" title="{{ $tariff['detail'] }}">
                                        {{ $tariff['label'] }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button wire:click="editItem({{ $item->id }})" class="btn btn-sm btn-icon btn-text-primary rounded-pill" title="Edit covered uses">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <button wire:click="removeItem({{ $item->id }})" class="btn btn-sm btn-icon btn-text-danger rounded-pill" title="Remove service">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    No services added to this package yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
