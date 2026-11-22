<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Laboratory Tests</h5>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-merge" style="width: 250px;">
                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                    <input type="text" class="form-control" wire:model.live="search" placeholder="Search tests...">
                </div>
                <div class="dropdown">
                    <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti tabler-dots-vertical icon-md"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item"
                               href="javascript:void(0)"
                               data-bs-toggle="modal"
                               data-bs-target="#global-modal"
                               data-url="{{ route('app.settings.lab.tests.create') }}">
                                <i class="ti tabler-plus me-1"></i> Add Lab Test
                            </a>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="document.getElementById('lab-test-excel-file').click()">
                                <i class="ti tabler-file-spreadsheet me-1"></i> Import Excel
                            </button>
                        </li>
                        <li>
                            <a class="dropdown-item" href="javascript:void(0)" onclick="location.reload()">
                                <i class="ti tabler-refresh me-1"></i> Refresh
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="border rounded p-3 mb-4 bg-label-secondary">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h6 class="mb-1">Bulk import lab tests</h6>
                        <small class="text-muted">
                            Excel/CSV columns: <code>name</code>, <code>category</code>,
                            <code>default_price</code> (or <code>price</code>).
                            Missing categories are created automatically.
                        </small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input id="lab-test-excel-file"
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
                            {{ $importSummary['updated'] }} updated,
                            {{ $importSummary['categories_created'] }} categories created.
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
                            <th>Test Name</th>
                            <th>Category</th>
                            <th>Template</th>
                            <th>Price</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tests as $test)
                            <tr>
                                <td class="fw-medium text-heading">{{ $test->name }}</td>
                                <td><span class="badge bg-label-primary">{{ $test->category->name }}</span></td>
                                <td>{{ $test->template?->name ?? 'None' }}</td>
                                <td>{{ number_format($test->price, 2) }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                <i class="ti tabler-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item"
                                                       href="javascript:void(0)"
                                                       data-bs-toggle="modal"
                                                       data-bs-target="#global-modal"
                                                       data-url="{{ route('app.settings.lab.tests.edit', $test->id) }}">
                                                        <i class="ti tabler-edit me-1"></i> Edit
                                                    </a>
                                                </li>
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item text-danger"
                                                            wire:click="confirmDelete({{ $test->id }})"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#deleteLabTestModal">
                                                        <i class="ti tabler-trash me-1"></i> Delete
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No lab tests found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $tests->links() }}
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div wire:ignore.self class="modal fade" id="deleteLabTestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Lab Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this lab test? This action will also delete all its parameters.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" wire:click="delete" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>
