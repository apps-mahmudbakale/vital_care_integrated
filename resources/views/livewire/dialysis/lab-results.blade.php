<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Lab Results</h5>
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
                        <th style="width: 130px;">Phase</th>
                        <th>Lab Test</th>
                        <th>Value</th>
                        <th style="width: 60px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $index => $row)
                    <tr>
                        <td>
                            <select wire:model="rows.{{ $index }}.type" class="form-select form-select-sm">
                                <option value="pre">Pre</option>
                                <option value="post">Post</option>
                            </select>
                        </td>
                        <td>
                            <select wire:model="rows.{{ $index }}.lab_test_id" class="form-select form-select-sm @error('rows.'.$index.'.lab_test_id') is-invalid @enderror">
                                <option value="">— Select Test —</option>
                                @foreach($labTests as $test)
                                <option value="{{ $test->id }}">{{ $test->name }}</option>
                                @endforeach
                            </select>
                            @error('rows.'.$index.'.lab_test_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <input type="text" wire:model="rows.{{ $index }}.value" class="form-control form-control-sm">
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
                    <tr><th>Phase</th><th>Lab Test</th><th>Value</th></tr>
                </thead>
                <tbody>
                    @forelse($dialysisSession->labResults()->with('test')->get() as $result)
                    <tr>
                        <td>{{ ucfirst($result->type) }}</td>
                        <td>{{ $result->test?->name ?? '—' }}</td>
                        <td>{{ $result->value ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No lab results recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endcan
    </div>
</div>
