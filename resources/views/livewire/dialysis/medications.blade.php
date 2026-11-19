<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Medications</h5>
        <div class="d-flex gap-2">
            @can('update-dialysis')
            <button class="btn btn-sm btn-label-secondary" wire:click="addRow">
                <i class="ti tabler-plus me-1"></i> Add Row
            </button>
            <button class="btn btn-sm btn-primary" wire:click="save" wire:loading.attr="disabled">
                <i class="ti tabler-device-floppy me-1"></i> Save
            </button>
            @endcan
        </div>
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Drug</th>
                        <th>Generic</th>
                        <th>Administered At</th>
                        <th>Dosage</th>
                        <th style="width: 60px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $index => $row)
                    <tr>
                        <td>
                            <select wire:model="rows.{{ $index }}.drug_id" class="form-select form-select-sm @error('rows.'.$index.'.drug_id') is-invalid @enderror">
                                <option value="">— Select Drug —</option>
                                @foreach($drugs as $drug)
                                <option value="{{ $drug->id }}">{{ $drug->name }}</option>
                                @endforeach
                            </select>
                            @error('rows.'.$index.'.drug_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <select wire:model="rows.{{ $index }}.generic_id" class="form-select form-select-sm">
                                <option value="">— Select Generic —</option>
                                @foreach($generics as $generic)
                                <option value="{{ $generic->id }}">{{ $generic->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="datetime-local" wire:model="rows.{{ $index }}.administered_at" class="form-control form-control-sm">
                        </td>
                        <td>
                            <input type="text" wire:model="rows.{{ $index }}.dosage" class="form-control form-control-sm">
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-label-danger" wire:click="removeRow({{ $index }})" title="Remove row">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="table-responsive">
            <table class="table table-sm">
                <thead class="table-light">
                    <tr><th>Medication</th><th>Administered At</th><th>Dosage</th></tr>
                </thead>
                <tbody>
                    @forelse($dialysisSession->medications()->with(['drug', 'generic'])->get() as $medication)
                    <tr>
                        <td>{{ $medication->item_name }}</td>
                        <td>{{ $medication->administered_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td>{{ $medication->dosage ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No medications recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endcan
    </div>
</div>
