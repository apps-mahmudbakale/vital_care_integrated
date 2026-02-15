<div>
    <form wire:submit.prevent="save">
        <div class="modal-header">
            <h5 class="modal-title">New Drug Request - {{ $patient->user->FullName() }}</h5>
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
                            <!-- Drug Generic Select2 -->
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">Select Drug Generic <span class="text-danger">*</span></label>
                                <div wire:ignore 
                                    x-data="{ 
                                        value: @entangle('rows.'.$index.'.generic_id'),
                                        initSelect2() {
                                            $(this.$refs.select).select2({
                                                dropdownParent: $('#global-modal'),
                                                width: '100%',
                                                allowClear: true,
                                                placeholder: 'Select a drug generic'
                                            }).on('change', (e) => {
                                                this.value = $(e.target).val();
                                                $wire.updateRowField('{{ $row['id'] }}', 'generic_id', this.value);
                                            });

                                            this.$watch('value', (val) => {
                                                $(this.$refs.select).val(val).trigger('change.select2');
                                            });
                                        }
                                    }" 
                                    x-init="initSelect2()">
                                    <select x-ref="select" class="form-select">
                                        <option value=""></option>
                                        @foreach($drugGenerics as $generic)
                                        <option value="{{ $generic->id }}" {{ $row['generic_id'] == $generic->id ? 'selected' : '' }}>
                                            {{ $generic->name }} @if($generic->category)({{ $generic->category->name }})@endif
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error("rows.$index.generic_id") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <!-- Specific Drug (Optional) -->
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">Specific Brand (Optional)</label>
                                <div wire:ignore
                                    x-data="{ 
                                        value: @entangle('rows.'.$index.'.drug_id'),
                                        initSelect2() {
                                            $(this.$refs.select).select2({
                                                dropdownParent: $('#global-modal'),
                                                width: '100%',
                                                allowClear: true,
                                                placeholder: 'Select specific brand'
                                            }).on('change', (e) => {
                                                this.value = $(e.target).val();
                                                $wire.updateRowField('{{ $row['id'] }}', 'drug_id', this.value);
                                            });

                                            this.$watch('value', (val) => {
                                                $(this.$refs.select).val(val).trigger('change.select2');
                                            });
                                        }
                                    }" 
                                    x-init="initSelect2()">
                                    <select x-ref="select" class="form-select">
                                        <option value=""></option>
                                        @foreach($drugs as $drug)
                                        <option value="{{ $drug->id }}" {{ $row['drug_id'] == $drug->id ? 'selected' : '' }}>
                                            {{ $drug->name }} (₦{{ number_format($drug->price, 2) }})
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error("rows.$index.drug_id") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <!-- Quantity -->
                            <div class="col-md-3">
                                <label class="form-label text-sm fw-bold">Quantity <span class="text-danger">*</span></label>
                                <input type="number" wire:model="rows.{{ $index }}.quantity" class="form-control" min="1" placeholder="1">
                                @error("rows.$index.quantity") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <!-- Dosage -->
                            <div class="col-md-3">
                                <label class="form-label text-sm fw-bold">Dosage <span class="text-danger">*</span></label>
                                <input type="text" wire:model="rows.{{ $index }}.dosage" class="form-control" placeholder="500mg">
                                @error("rows.$index.dosage") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <!-- Frequency -->
                            <div class="col-md-3">
                                <label class="form-label text-sm fw-bold">Frequency <span class="text-danger">*</span></label>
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

                            <!-- Duration -->
                            <div class="col-md-3">
                                <label class="form-label text-sm fw-bold">Duration <span class="text-danger">*</span></label>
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

                            <!-- Pharmacy Store -->
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">Preferred Pharmacy Store</label>
                                <select wire:model="rows.{{ $index }}.store_id" class="form-select">
                                    <option value="">Any available store</option>
                                    @foreach($pharmacyStores as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }} @if($store->location)({{ $store->location }})@endif</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Notes -->
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">Special Instructions</label>
                                <textarea wire:model="rows.{{ $index }}.notes" class="form-control" rows="2" placeholder="Take with food, avoid alcohol, etc."></textarea>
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

    <style>
        .select2-container--default .select2-selection--single {
            border: 1px solid #dbdade;
            height: 38px;
            display: flex;
            align-items: center;
        }
    </style>
</div>