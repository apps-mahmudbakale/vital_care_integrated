@php
    $showProcedureCols = $category === 'procedures';
    $showFollowUp      = in_array($category, ['procedures', 'consultation']);

    $fields = array_filter([
        'price'       => 'Price',
        'follow_up'   => $showFollowUp ? 'Follow-up' : null,
        'theatre'     => $showProcedureCols ? 'Theatre' : null,
        'anaesthesia' => $showProcedureCols ? 'Anaesthesia' : null,
        'surgeon'     => $showProcedureCols ? 'Surgeon' : null,
        'co_pay'      => 'Co-Pay%',
    ]);
@endphp

<div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
    <span class="fw-semibold">
        <i class="ti tabler-category me-1 text-primary"></i>
        {{ $categories[$category] ?? ucfirst($category) }}
        <span class="text-muted fw-normal small ms-1">({{ $items->total() }} services)</span>
    </span>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        {{-- Price increment / decrement --}}
        <form method="POST" action="{{ route('app.config.plan-services.bulk-increment') }}" data-bulk-form>
            @csrf
            <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
            <input type="hidden" name="category" value="{{ $category }}">
            <div class="input-group input-group-sm" style="width:220px;">
                <span class="input-group-text"><i class="ti tabler-currency-naira"></i></span>
                <input type="number" name="percent" class="form-control"
                       placeholder="e.g. 20 or -20" min="-100" max="100" step="0.01" required>
                <button type="submit" class="btn btn-outline-primary">
                    <i class="ti tabler-trending-up me-1"></i> Price %
                </button>
            </div>
        </form>

        {{-- Co-pay bulk set --}}
        <form method="POST" action="{{ route('app.config.plan-services.bulk-copay') }}" data-bulk-form>
            @csrf
            <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
            <input type="hidden" name="category" value="{{ $category }}">
            <div class="input-group input-group-sm" style="width:200px;">
                <span class="input-group-text"><i class="ti tabler-percentage"></i></span>
                <input type="number" name="co_pay" class="form-control"
                       placeholder="Co-pay 0–100" min="0" max="100" step="1" required>
                <button type="submit" class="btn btn-outline-warning">
                    <i class="ti tabler-check me-1"></i> Co-pay
                </button>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Service</th>
                @foreach($fields as $label) <th>{{ $label }}</th> @endforeach
                <th title="If unchecked, patient pays the self-pay price regardless of their plan.">Covered</th>
                <th>Capitated</th>
                <th width="50">Save</th>
            </tr>
        </thead>
        <tbody class="table-border-bottom-0">
            @forelse($items as $item)
                @php
                    $cost   = $item->costs->first();
                    $formId = 'item-form-' . $item->id;
                @endphp
                <tr>
                    <td><span class="fw-medium">{{ $item->description }}</span></td>
                    @foreach($fields as $name => $label)
                        <td>
                            <input form="{{ $formId }}" type="number" name="{{ $name }}"
                                   value="{{ $cost?->{$name} ?? ($name === 'co_pay' ? 100 : 0) }}"
                                   class="form-control form-control-sm" min="0"
                                   @if($name === 'co_pay') max="100" style="width:65px;"
                                   @else step="0.01" style="width:90px;" @endif>
                        </td>
                    @endforeach
                    @foreach(['is_covered' => true, 'capitated' => false] as $name => $default)
                        <td class="text-center">
                            <div class="form-check d-flex justify-content-center mb-0">
                                <input form="{{ $formId }}" type="checkbox" name="{{ $name }}" value="1"
                                       class="form-check-input" @checked($cost?->{$name} ?? $default)>
                            </div>
                            @if($name === 'is_covered')
                                <span class="badge mt-1 {{ $item->is_primary ? 'bg-label-primary' : 'bg-label-secondary' }}">
                                    {{ $item->is_primary ? 'Primary' : 'Secondary' }}
                                </span>
                            @endif
                        </td>
                    @endforeach
                    <td>
                        <button form="{{ $formId }}" type="submit" class="btn btn-sm btn-primary">
                            <i class="ti tabler-device-floppy"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($fields) + 4 }}" class="text-center py-5 text-muted">
                        {{ request()->filled('q') ? 'No services match your search.' : 'No ' . ($categories[$category] ?? $category) . ' services yet.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($items->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
        {{ $items->links() }}
    </div>
@endif

@foreach($items as $item)
    <form id="item-form-{{ $item->id }}" method="POST" data-row-form
          action="{{ route('app.config.plan-services.update', 0) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="service_item_id" value="{{ $item->id }}">
        <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
    </form>
@endforeach
