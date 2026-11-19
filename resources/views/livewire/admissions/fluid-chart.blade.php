<div>
    <div class="card">
        <div class="card-header flex-column flex-md-row d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Fluid Chart</h5>
            <button class="btn btn-primary" x-data @click="$dispatch('toggle-fluid-form')">
                <i class="ti tabler-plus me-1"></i> Add Entry
            </button>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <div class="text-muted small">Total Intake</div>
                        <h5 class="mb-0 text-primary">{{ number_format($intakeTotal, 1) }} ml</h5>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <div class="text-muted small">Total Output</div>
                        <h5 class="mb-0 text-warning">{{ number_format($outputTotal, 1) }} ml</h5>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <div class="text-muted small">Balance</div>
                        <h5 class="mb-0 {{ $balance >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $balance >= 0 ? '+' : '' }}{{ number_format($balance, 1) }} ml
                        </h5>
                    </div>
                </div>
            </div>

            <div class="mb-4"
                 x-data="{ open: false }"
                 x-on:toggle-fluid-form.window="open = !open"
                 x-show="open"
                 x-transition
                 style="display:none;">
                <div class="p-4 border rounded">
                    <form wire:submit.prevent="addEntry">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Time</label>
                                <input type="datetime-local" wire:model="recorded_at" class="form-control">
                                @error('recorded_at') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Route</label>
                                <select wire:model="route" class="form-select">
                                    @foreach(\App\Models\FluidEntry::ROUTES as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('route') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Intake (ml)</label>
                                <input type="number" step="0.1" min="0" wire:model="intake_ml" class="form-control">
                                @error('intake_ml') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Output (ml)</label>
                                <input type="number" step="0.1" min="0" wire:model="output_ml" class="form-control">
                                @error('output_ml') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Urine (ml)</label>
                                <input type="number" step="0.1" min="0" wire:model="urine_ml" class="form-control">
                                @error('urine_ml') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Vomit (ml)</label>
                                <input type="number" step="0.1" min="0" wire:model="vomit_ml" class="form-control">
                                @error('vomit_ml') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Drain (ml)</label>
                                <input type="number" step="0.1" min="0" wire:model="drain_ml" class="form-control">
                                @error('drain_ml') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Notes</label>
                                <input type="text" wire:model="notes" class="form-control" placeholder="Optional">
                                @error('notes') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="addEntry">Save</span>
                                    <span wire:loading wire:target="addEntry">Saving...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Route</th>
                            <th class="text-end">Intake</th>
                            <th class="text-end">Output</th>
                            <th class="text-end">Urine</th>
                            <th class="text-end">Vomit</th>
                            <th class="text-end">Drain</th>
                            <th>Notes</th>
                            <th>Recorded By</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $entry)
                            <tr wire:key="fluid-{{ $entry->id }}">
                                <td>{{ $entry->recorded_at->format('d M Y H:i') }}</td>
                                <td>
                                    <span class="badge bg-label-info">{{ \App\Models\FluidEntry::ROUTES[$entry->route] ?? ucfirst($entry->route) }}</span>
                                </td>
                                <td class="text-end">{{ number_format((float) $entry->intake_ml, 1) }}</td>
                                <td class="text-end">{{ number_format((float) $entry->output_ml, 1) }}</td>
                                <td class="text-end">{{ number_format((float) $entry->urine_ml, 1) }}</td>
                                <td class="text-end">{{ number_format((float) $entry->vomit_ml, 1) }}</td>
                                <td class="text-end">{{ number_format((float) $entry->drain_ml, 1) }}</td>
                                <td class="text-truncate" style="max-width: 200px;">{{ $entry->notes ?: '—' }}</td>
                                <td>{{ $entry->recorder?->FullName() ?? 'System' }}</td>
                                <td class="text-end">
                                    @if($entry->recorded_by === auth()->id() || auth()->user()?->hasRole('admin'))
                                        <button class="btn btn-sm btn-icon btn-label-danger"
                                                wire:click="deleteEntry({{ $entry->id }})"
                                                wire:confirm="Delete this fluid entry?"
                                                title="Delete">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-5">No fluid entries recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($entries->isNotEmpty())
                        <tfoot>
                            <tr class="fw-semibold">
                                <td colspan="2">Totals</td>
                                <td class="text-end">{{ number_format($intakeTotal, 1) }}</td>
                                <td class="text-end">{{ number_format($outputTotal, 1) }}</td>
                                <td colspan="6"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
