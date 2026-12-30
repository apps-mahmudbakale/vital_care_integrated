<div class="position-relative" wire:loading.class="opacity-50" style="transition:opacity .15s ease">
    <div wire:loading class="position-absolute top-50 start-50 translate-middle" style="z-index:20">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>
    </div>
    <div class="card">
        <div class="card-datatable">
            <div class="dt-container dt-bootstrap5">
                <div class="row my-md-0 me-3 ms-0 justify-content-between">
                    <div class="d-md-flex justify-content-between align-items-center dt-layout-start col-md-auto me-auto ps-3 mt-0">
                        <div class="dt-length mb-md-6 mb-0">
                            <select wire:model.live="perPage" class="form-select" aria-label="Rows per page">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-md-flex align-items-center dt-layout-end col-md-auto ms-auto justify-content-md-between justify-content-center d-flex flex-wrap gap-4 mt-0 mb-md-0 mb-6">
                        <div class="dt-search">
                            <input type="search" wire:model.live.debounce.500ms="search" class="form-control" placeholder="Search User" aria-label="Search users">
                        </div>
                        <div class="dt-buttons flex-wrap d-flex">
                            <a href="{{ route('app.users.create') }}" class="btn btn-primary rounded-2 waves-effect waves-light">
                                <i class="icon-base ti tabler-plus me-0 me-sm-1 icon-16px"></i>
                                <span class="d-none d-sm-inline-block">Add New User</span>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="justify-content-between dt-layout-table">
                    <div class="table-responsive">
                        <table class="datatables-users table border-top">
                            <thead>
                                <tr>
                                    <th class="dt-select dt-orderable-none">
                                        <input type="checkbox" class="form-check-input dt-select-checkbox" wire:click="toggleSelectAll" aria-label="Select all rows">
                                    </th>
                                    <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'firstname' ? 'dt-ordering-' . $sortDirection : '' }}">
                                        <span class="dt-column-title" role="button" wire:click="setSortBy('firstname')">User</span>
                                        <span class="dt-column-order"></span>
                                    </th>
                                    <th class="dt-orderable-none"><span class="dt-column-title">Role</span></th>
                                    <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'created_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                                        <span class="dt-column-title" role="button" wire:click="setSortBy('created_at')">Joined</span>
                                        <span class="dt-column-order"></span>
                                    </th>
                                    <th class="dt-orderable-none"><span class="dt-column-title">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $user)
                                <tr>
                                    <td class="dt-select">
                                        <input type="checkbox" class="form-check-input dt-select-checkbox" wire:model="selected" value="{{ $user->id }}" aria-label="Select row">
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-left align-items-center user-name">
                                            <div class="avatar-wrapper">
                                                <div class="avatar avatar-sm me-3">
                                                    <span class="avatar-initial rounded-circle bg-label-primary">
                                                        {{ strtoupper(substr($user->firstname, 0, 1) . substr($user->lastname, 0, 1)) }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="d-flex flex-column">
                                                <span class="fw-medium text-heading text-truncate">{{ $user->FullName() }}</span>
                                                <small class="text-muted">{{ $user->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @foreach($user->roles as $role)
                                            <span class="badge bg-label-primary me-1">{{ $role->name }}</span>
                                        @endforeach
                                    </td>
                                    <td>{{ $user->created_at?->format('M d, Y') }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <a href="javascript:;" class="btn btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-expanded="false"><i class="icon-base ti tabler-dots-vertical icon-md"></i></a>
                                            <div class="dropdown-menu dropdown-menu-end m-0">
                                                <a href="{{ route('app.users.edit', $user->id) }}" class="dropdown-item"><i class="icon-base ti tabler-edit icon-sm me-2"></i>Edit</a>
                                                @if($user->radiologistProfile)
                                                    <a href="{{ route('app.radiologists.show', $user->radiologistProfile->id) }}" class="dropdown-item"><i class="icon-base ti tabler-stethoscope icon-sm me-2"></i>Radiologist Profile</a>
                                                @endif
                                                <a href="javascript:;" class="dropdown-item text-danger" wire:click="confirmDelete({{ $user->id }})"><i class="icon-base ti tabler-trash icon-sm me-2"></i>Delete</a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4">No users found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="row mx-3 justify-content-between">
                    <div class="d-md-flex justify-content-between align-items-center dt-layout-start col-md-auto me-auto ps-3 mt-0">
                        <div class="dt-info" aria-live="polite">
                            Showing {{ $users->firstItem() ?? 0 }} to {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} entries
                        </div>
                    </div>
                    <div class="d-md-flex align-items-center dt-layout-end col-md-auto ms-auto justify-content-md-between justify-content-center d-flex flex-wrap gap-4 mt-0 mb-md-0 mb-6">
                        <div class="dt-paging">
                            {{ $users->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        $wire.on('show-delete-confirmation', () => {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!',
                customClass: {
                    confirmButton: 'btn btn-primary me-3',
                    cancelButton: 'btn btn-label-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.dispatch('deleteConfirmed');
                }
            })
        })
    </script>
    @endscript
</div>
