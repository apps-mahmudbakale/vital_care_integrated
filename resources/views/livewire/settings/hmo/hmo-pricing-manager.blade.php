<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">HMO Custom Pricing</h5>
            @if($selectedPlanId)
                <button wire:click="savePrices" class="btn btn-primary btn-sm">
                    <i class="ti tabler-device-floppy me-1"></i> Save All
                </button>
            @endif
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Select Plan</label>
                    <select wire:model.live="selectedPlanId" class="form-select form-select-sm">
                        <option value="">Choose...</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->hmoGroup->name ?? 'N/A' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Category</label>
                    <select wire:model.live="serviceType" class="form-select form-select-sm">
                        <option value="laboratory">Laboratory</option>
                        <option value="pharmacy">Pharmacy</option>
                        <option value="radiology">Radiology</option>
                        <option value="procedure">Procedures</option>
                    </select>
                </div>
            </div>

            @if($selectedPlanId)
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-hover border-top">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th>Service Name</th>
                                <th>Default</th>
                                <th style="width: 120px;">Custom</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($services as $service)
                                <tr>
                                    <td class="small">{{ $service->name }}</td>
                                    <td class="small">{{ number_format($service->price, 0) }}</td>
                                    <td>
                                        <input type="number" step="0.01" wire:model="prices.{{ $service->id }}" 
                                            class="form-control form-control-xs py-0" placeholder="---">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3 small">No services found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center text-muted py-5">
                    <i class="ti tabler-zoom-check d-block mb-2 icon-lg"></i>
                    Select a plan to manage pricing
                </div>
            @endif
        </div>
    </div>
</div>
