<div>
    <div class="row g-3">
        <!-- Add Item Form -->
        <div class="col-md-4">
            <div class="border rounded p-3 bg-light">
                <h6 class="mb-3">Add Service to Package</h6>
                <form wire:submit.prevent="addItem">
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
                        <label class="form-label">Limit (Optional)</label>
                        <input wire:model="limit" type="number" class="form-control" placeholder="Leave empty for unlimited">
                        <div class="form-text">Number of times this service can be used.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Add Service</button>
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
                            <th>Limit</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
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
                                        <span class="badge bg-label-primary">{{ $item->limit }}x</span>
                                    @else
                                        <span class="badge bg-label-success">Unlimited</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button wire:click="removeItem({{ $item->id }})" class="btn btn-sm btn-icon btn-text-danger rounded-pill">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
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
