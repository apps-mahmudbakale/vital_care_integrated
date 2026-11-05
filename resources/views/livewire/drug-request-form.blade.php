<div>
    <form wire:submit.prevent="save">
        <div class="modal-header">
            <h5 class="modal-title">New Drug Request — {{ $patient->user->FullName() }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div id="drug-request-repeater">
                @foreach($rows as $index => $row)
                <div class="card mb-3 border border-label-primary" wire:key="row-{{ $row['id'] }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Drug #{{ $index + 1 }}</h6>
                            @if(count($rows) > 1)
                            <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeRow({{ $index }})">
                                <i class="ti tabler-trash icon-xs me-1"></i> Remove
                            </button>
                            @endif
                        </div>

                        <div class="row g-3">

                            {{-- Drug Generic — Alpine searchable dropdown --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Select Drug Generic <span class="text-danger">*</span></label>
                                <input type="hidden"
                                       wire:model="rows.{{ $index }}.generic_id"
                                       id="drf_generic_id_{{ $row['id'] }}">
                                <div wire:ignore
                                     x-data="{
                                        open: false,
                                        search: '',
                                        selected: '',
                                        items: {{ $drugGenerics->map(fn($g) => ['id' => $g->id, 'label' => $g->name . ($g->category ? ' (' . $g->category->name . ')' : '')])->values()->toJson() }},
                                        get filtered() {
                                            if (!this.search) return this.items;
                                            const q = this.search.toLowerCase();
                                            return this.items.filter(i => i.label.toLowerCase().includes(q));
                                        },
                                        pick(item) {
                                            this.selected = item.label;
                                            this.search   = item.label;
                                            this.open     = false;
                                            const el = document.getElementById('drf_generic_id_{{ $row['id'] }}');
                                            el.value = item.id;
                                            el.dispatchEvent(new Event('input'));
                                        },
                                        clear() {
                                            this.selected = '';
                                            this.search   = '';
                                            const el = document.getElementById('drf_generic_id_{{ $row['id'] }}');
                                            el.value = '';
                                            el.dispatchEvent(new Event('input'));
                                        }
                                     }"
                                     x-on:click.outside="open = false"
                                     style="position:relative;">
                                    <div class="input-group">
                                        <input type="text"
                                               class="form-control"
                                               placeholder="Type to search drug..."
                                               x-model="search"
                                               x-on:focus="open = true"
                                               x-on:input="open = true"
                                               autocomplete="off">
                                        <button type="button" class="btn btn-outline-secondary"
                                                x-show="selected" x-on:click="clear()" tabindex="-1">
                                            <i class="ti tabler-x" style="font-size:12px;"></i>
                                        </button>
                                    </div>
                                    <div x-show="open && filtered.length > 0"
                                         style="position:absolute;z-index:9999;width:100%;max-height:220px;overflow-y:auto;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;box-shadow:0 4px 12px rgba(0,0,0,.1);">
                                        <template x-for="item in filtered" :key="item.id">
                                            <div x-text="item.label"
                                                 x-on:click="pick(item)"
                                                 style="padding:8px 12px;cursor:pointer;"
                                                 x-on:mouseenter="$el.style.background='#f5f5f9'"
                                                 x-on:mouseleave="$el.style.background='#fff'">
                                            </div>
                                        </template>
                                    </div>
                                    <div x-show="open && filtered.length === 0 && search.length > 0"
                                         style="position:absolute;z-index:9999;width:100%;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;padding:8px 12px;color:#a1acb8;">
                                        No drugs found.
                                    </div>
                                </div>
                                @error("rows.$index.generic_id")
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Specific Brand — Alpine searchable dropdown (optional) --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Specific Brand <span class="text-muted fw-normal">(Optional)</span></label>
                                <input type="hidden"
                                       wire:model="rows.{{ $index }}.drug_id"
                                       id="drf_drug_id_{{ $row['id'] }}">
                                <div wire:ignore
                                     x-data="{
                                        open: false,
                                        search: '',
                                        selected: '',
                                        items: {{ $drugs->map(fn($d) => ['id' => $d->id, 'label' => $d->name . ' (₦' . number_format($d->price, 2) . ')'])->values()->toJson() }},
                                        get filtered() {
                                            if (!this.search) return this.items;
                                            const q = this.search.toLowerCase();
                                            return this.items.filter(i => i.label.toLowerCase().includes(q));
                                        },
                                        pick(item) {
                                            this.selected = item.label;
                                            this.search   = item.label;
                                            this.open     = false;
                                            const el = document.getElementById('drf_drug_id_{{ $row['id'] }}');
                                            el.value = item.id;
                                            el.dispatchEvent(new Event('input'));
                                        },
                                        clear() {
                                            this.selected = '';
                                            this.search   = '';
                                            const el = document.getElementById('drf_drug_id_{{ $row['id'] }}');
                                            el.value = '';
                                            el.dispatchEvent(new Event('input'));
                                        }
                                     }"
                                     x-on:click.outside="open = false"
                                     style="position:relative;">
                                    <div class="input-group">
                                        <input type="text"
                                               class="form-control"
                                               placeholder="Type to search brand..."
                                               x-model="search"
                                               x-on:focus="open = true"
                                               x-on:input="open = true"
                                               autocomplete="off">
                                        <button type="button" class="btn btn-outline-secondary"
                                                x-show="selected" x-on:click="clear()" tabindex="-1">
                                            <i class="ti tabler-x" style="font-size:12px;"></i>
                                        </button>
                                    </div>
                                    <div x-show="open && filtered.length > 0"
                                         style="position:absolute;z-index:9999;width:100%;max-height:220px;overflow-y:auto;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;box-shadow:0 4px 12px rgba(0,0,0,.1);">
                                        <template x-for="item in filtered" :key="item.id">
                                            <div x-text="item.label"
                                                 x-on:click="pick(item)"
                                                 style="padding:8px 12px;cursor:pointer;"
                                                 x-on:mouseenter="$el.style.background='#f5f5f9'"
                                                 x-on:mouseleave="$el.style.background='#fff'">
                                            </div>
                                        </template>
                                    </div>
                                    <div x-show="open && filtered.length === 0 && search.length > 0"
                                         style="position:absolute;z-index:9999;width:100%;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;padding:8px 12px;color:#a1acb8;">
                                        No brands found.
                                    </div>
                                </div>
                            </div>

                            {{-- Quantity --}}
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Quantity <span class="text-danger">*</span></label>
                                <input type="number" wire:model="rows.{{ $index }}.quantity" class="form-control" min="1" placeholder="1">
                                @error("rows.$index.quantity") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            {{-- Dosage --}}
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Dosage <span class="text-danger">*</span></label>
                                <input type="text" wire:model="rows.{{ $index }}.dosage" class="form-control" placeholder="500mg">
                                @error("rows.$index.dosage") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            {{-- Frequency --}}
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Frequency <span class="text-danger">*</span></label>
                                <select wire:model="rows.{{ $index }}.frequency" class="form-select">
                                    <option value="">Select frequency</option>
                                    <option value="Once daily">Once daily</option>
                                    <option value="Twice daily">Twice daily</option>
                                    <option value="Three times daily">Three times daily</option>
                                    <option value="Four times daily">Four times daily</option>
                                    <option value="Every 4 hours">Every 4 hours</option>
                                    <option value="Every 6 hours">Every 6 hours</option>
                                    <option value="Every 8 hours">Every 8 hours</option>
                                    <option value="Every 12 hours">Every 12 hours</option>
                                    <option value="As needed">As needed</option>
                                    <option value="Before meals">Before meals</option>
                                    <option value="After meals">After meals</option>
                                </select>
                                @error("rows.$index.frequency") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            {{-- Duration --}}
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Duration <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" wire:model="rows.{{ $index }}.duration" class="form-control" min="1" placeholder="7">
                                    <select wire:model="rows.{{ $index }}.duration_unit" class="form-select">
                                        <option value="days">Days</option>
                                        <option value="weeks">Weeks</option>
                                        <option value="months">Months</option>
                                    </select>
                                </div>
                                @error("rows.$index.duration") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            {{-- Pharmacy Store --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Preferred Pharmacy Store</label>
                                <select wire:model="rows.{{ $index }}.store_id" class="form-select">
                                    <option value="">Any available store</option>
                                    @foreach($pharmacyStores as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}@if($store->location) ({{ $store->location }})@endif</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Notes --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Special Instructions</label>
                                <textarea wire:model="rows.{{ $index }}.notes" class="form-control" rows="2"
                                          placeholder="Take with food, avoid alcohol, etc."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <button type="button" class="btn btn-label-primary" wire:click="addRow">
                    <i class="ti tabler-plus icon-xs me-1"></i> Add Another Drug
                </button>
                <div class="text-end">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary ms-2" wire:loading.attr="disabled">
                        <span wire:loading class="spinner-border spinner-border-sm me-1"></span>
                        Submit Requests
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
