<div>
    <form wire:submit.prevent="save">
        <div id="radiology-request-repeater">
            @foreach($rows as $index => $row)
            <div class="card mb-3 border border-label-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Test #{{ $index + 1 }}</h6>
                        @if(count($rows) > 1)
                        <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeRow({{ $index }})">
                            <i class="ti tabler-trash icon-xs me-1"></i> Remove
                        </button>
                        @endif
                    </div>

                    <div class="row g-3">
                        {{-- Searchable Radiology Test dropdown (Alpine.js) --}}
                        <div class="col-md-6">
                            <label class="form-label">Select Radiology Test <span class="text-danger">*</span></label>

                            {{-- Hidden input Livewire binds to --}}
                            <input type="hidden"
                                   wire:model="rows.{{ $index }}.radiology_test_id"
                                   id="rrf_test_id_{{ $index }}">

                            <div wire:ignore
                                 x-data="{
                                    open: false,
                                    search: '',
                                    selected: '',
                                    tests: {{ $radiologyTests->map(fn($t) => ['id' => $t->id, 'label' => $t->name . ' (₦' . number_format($t->price, 2) . ')'])->values()->toJson() }},
                                    get filtered() {
                                        if (!this.search) return this.tests;
                                        const q = this.search.toLowerCase();
                                        return this.tests.filter(t => t.label.toLowerCase().includes(q));
                                    },
                                    pick(test) {
                                        this.selected = test.label;
                                        this.search   = test.label;
                                        this.open     = false;
                                        const el = document.getElementById('rrf_test_id_{{ $index }}');
                                        el.value = test.id;
                                        el.dispatchEvent(new Event('input'));
                                    },
                                    clear() {
                                        this.selected = '';
                                        this.search   = '';
                                        const el = document.getElementById('rrf_test_id_{{ $index }}');
                                        el.value = '';
                                        el.dispatchEvent(new Event('input'));
                                    }
                                 }"
                                 x-on:click.outside="open = false"
                                 style="position:relative;">
                                <div class="input-group">
                                    <input type="text"
                                           class="form-control"
                                           placeholder="Type to search test..."
                                           x-model="search"
                                           x-on:focus="open = true"
                                           x-on:input="open = true"
                                           autocomplete="off">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            x-show="selected"
                                            x-on:click="clear()"
                                            tabindex="-1">
                                        <i class="ti tabler-x" style="font-size:12px;"></i>
                                    </button>
                                </div>
                                <div x-show="open && filtered.length > 0"
                                     style="position:absolute;z-index:9999;width:100%;max-height:220px;overflow-y:auto;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;box-shadow:0 4px 12px rgba(0,0,0,.1);">
                                    <template x-for="test in filtered" :key="test.id">
                                        <div x-text="test.label"
                                             x-on:click="pick(test)"
                                             style="padding:8px 12px;cursor:pointer;"
                                             x-on:mouseenter="$el.style.background='#f5f5f9'"
                                             x-on:mouseleave="$el.style.background='#fff'">
                                        </div>
                                    </template>
                                </div>
                                <div x-show="open && filtered.length === 0 && search.length > 0"
                                     style="position:absolute;z-index:9999;width:100%;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;padding:8px 12px;color:#a1acb8;">
                                    No tests found.
                                </div>
                            </div>

                            @error("rows.$index.radiology_test_id")
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Priority --}}
                        <div class="col-md-6">
                            <label class="form-label">Priority</label>
                            <select wire:model="rows.{{ $index }}.priority" class="form-select">
                                <option value="Regular">Regular</option>
                                <option value="Urgent">Urgent</option>
                                <option value="Emergency">Emergency</option>
                            </select>
                        </div>

                        {{-- Request Note --}}
                        <div class="col-12">
                            <label class="form-label">Request Note (Optional)</label>
                            <textarea wire:model="rows.{{ $index }}.request_note"
                                      class="form-control" rows="1"
                                      placeholder="Instructions..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <button type="button" class="btn btn-label-primary" wire:click="addRow">
                <i class="ti tabler-plus icon-xs me-1"></i> Add Another Test
            </button>
            <div class="text-end">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary ms-2" wire:loading.attr="disabled">
                    <span wire:loading class="spinner-border spinner-border-sm me-1"></span>
                    Submit Requests
                </button>
            </div>
        </div>
    </form>
</div>
