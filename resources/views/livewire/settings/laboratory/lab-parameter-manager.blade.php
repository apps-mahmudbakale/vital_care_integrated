<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Lab Parameters</h5>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-merge" style="width: 200px;">
                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                    <input type="text" class="form-control" wire:model.live="search" placeholder="Search...">
                </div>
                <button class="btn btn-primary btn-icon" wire:click="create">
                    <i class="ti tabler-plus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="border rounded p-3 mb-4 bg-label-secondary">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h6 class="mb-1">Bulk import lab parameters</h6>
                        <small class="text-muted">
                            Excel/CSV columns: <code>name</code>, <code>data_type</code> (or <code>type</code>).
                            Allowed types: text, long text, number, decimal, date, datetime.
                            Blank types default to text.
                        </small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input id="lab-parameter-excel-file"
                               type="file"
                               accept=".xlsx,.xls,.csv"
                               class="form-control form-control-sm"
                               style="max-width: 240px;"
                               wire:model="excelFile">
                        <button type="button"
                                class="btn btn-sm btn-primary"
                                wire:click="importExcel"
                                wire:loading.attr="disabled"
                                wire:target="importExcel">
                            <span wire:loading.remove wire:target="importExcel">
                                <i class="ti tabler-upload me-1"></i> Import
                            </span>
                            <span wire:loading wire:target="importExcel">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                Importing...
                            </span>
                        </button>
                    </div>
                </div>

                @error('excelFile')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror

                @if(array_filter($importSummary))
                    <div class="mt-3">
                        <div class="alert alert-success py-2 mb-2">
                            {{ $importSummary['created'] }} created,
                            {{ $importSummary['updated'] }} updated.
                        </div>
                        @if(!empty($importSummary['failures']))
                            <div class="alert alert-warning py-2 mb-0">
                                <strong>{{ count($importSummary['failures']) }} row(s) skipped:</strong>
                                <ul class="mb-0 ps-3">
                                    @foreach($importSummary['failures'] as $failure)
                                        <li>Row {{ $failure['row'] }}: {{ $failure['reason'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-hover border-top">
                    <thead>
                        <tr>
                            <th>Parameter Name</th>
                            <th>Data Type</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($parameters as $parameter)
                            <tr>
                                <td class="fw-medium text-heading">{{ $parameter->name }}</td>
                                <td>
                                    <span class="badge bg-label-info">{{ $parameter->data_type_label }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button wire:click="edit({{ $parameter->id }})" class="btn btn-sm btn-icon btn-label-primary">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <button wire:click="confirmDelete({{ $parameter->id }})" class="btn btn-sm btn-icon btn-label-danger" data-bs-toggle="modal" data-bs-target="#deleteParameterModal">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No parameters found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $parameters->links() }}
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div wire:ignore.self class="modal fade" id="parameterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $editingId ? 'Edit' : 'Add' }} Parameter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" wire:click="resetForm"></button>
                </div>
                <form wire:submit.prevent="save" wire:key="parameter-form-{{ $editingId ?? 'new' }}">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Parameter Name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                       wire:model="name"
                                       value="{{ $name }}"
                                       placeholder="e.g. WBC Count, Hemoglobin">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Data Type</label>
                                <select class="form-select @error('data_type') is-invalid @enderror" wire:model="data_type">
                                    @foreach($dataTypes as $type => $label)
                                        <option value="{{ $type }}" @selected($data_type === $type)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Controls how the value is entered when recording results.</div>
                                @error('data_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal" wire:click="resetForm">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti tabler-{{ $editingId ? 'check' : 'plus' }} me-1"></i>
                            {{ $editingId ? 'Update' : 'Save' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div wire:ignore.self class="modal fade" id="deleteParameterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Parameter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this parameter?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" wire:click="delete" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:init', () => {
            const parameterModal = new bootstrap.Modal(document.getElementById('parameterModal'));
            Livewire.on('show-parameter-modal', () => parameterModal.show());
            Livewire.on('hide-parameter-modal', () => parameterModal.hide());
        });
    </script>
</div>
