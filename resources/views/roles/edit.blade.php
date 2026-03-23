@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')
<h4 class="py-3 mb-4"><span class="text-muted fw-light">Roles /</span> Edit Role</h4>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <h5 class="card-header">Edit Role</h5>
            <div class="card-body">
                <form id="editRoleForm" class="row g-3" action="{{ route('app.roles.update', $role->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="col-12 mb-4">
                        <label class="form-label" for="modalRoleName">Role Name</label>
                        <input type="text" id="modalRoleName" name="name" value="{{ $role->name }}" class="form-control" placeholder="Enter a role name" tabindex="-1" required />
                    </div>

                    <div class="col-12">
                        <h5>Role Permissions</h5>
                        
                        @php
                            $groupedPermissions = $permissions->groupBy(function($permission) {
                                $parts = explode('-', $permission->name);
                                return count($parts) > 1 ? ucfirst(end($parts)) : 'Others';
                            });
                        @endphp

                        <div class="row">
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="selectAll" />
                                    <label class="form-check-label" for="selectAll">Select All Permissions</label>
                                </div>
                            </div>
                            
                            @foreach($groupedPermissions as $group => $perms)
                            @php $groupId = 'group-' . Str::slug($group); @endphp
                            <div class="col-md-4 mb-4">
                                <div class="card h-100 border shadow-none">
                                    <div class="card-header border-bottom py-2 d-flex align-items-center justify-content-between">
                                        <h6 class="mb-0 text-capitalize">{{ $group }}</h6>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input group-select-all" type="checkbox" id="{{ $groupId }}-all" data-group="{{ $groupId }}" />
                                            <label class="form-check-label small text-muted" for="{{ $groupId }}-all">All</label>
                                        </div>
                                    </div>
                                    <div class="card-body pt-3">
                                        @foreach($perms as $permission)
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input permission-checkbox {{ $groupId }}" type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="permission-{{ $permission->id }}"
                                            {{ $role->permissions->contains('id', $permission->id) ? 'checked' : '' }} />
                                            <label class="form-check-label" for="permission-{{ $permission->id }}">
                                                {{ ucfirst(explode('-', $permission->name)[0]) }}
                                            </label>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-12 text-center mt-4">
                        <button type="submit" class="btn btn-primary me-sm-3 me-1">Submit</button>
                        <a href="{{ route('app.roles.index') }}" class="btn btn-label-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('selectAll');
        const allCheckboxes = document.querySelectorAll('.permission-checkbox');

        // Sync group toggles on page load to reflect pre-checked state
        document.querySelectorAll('.group-select-all').forEach(function(groupToggle) {
            const group = groupToggle.dataset.group;
            const groupBoxes = document.querySelectorAll('.' + group);
            groupToggle.checked = [...groupBoxes].every(c => c.checked);
            groupToggle.indeterminate = !groupToggle.checked && [...groupBoxes].some(c => c.checked);
        });
        selectAll.checked = [...allCheckboxes].every(c => c.checked);
        selectAll.indeterminate = !selectAll.checked && [...allCheckboxes].some(c => c.checked);

        // Global select all
        selectAll.addEventListener('change', function() {
            allCheckboxes.forEach(chk => chk.checked = this.checked);
            document.querySelectorAll('.group-select-all').forEach(chk => chk.checked = this.checked);
        });

        // Per-group select all
        document.querySelectorAll('.group-select-all').forEach(function(groupToggle) {
            groupToggle.addEventListener('change', function() {
                const group = this.dataset.group;
                document.querySelectorAll('.' + group).forEach(chk => chk.checked = this.checked);
                selectAll.checked = [...allCheckboxes].every(chk => chk.checked);
                selectAll.indeterminate = !selectAll.checked && [...allCheckboxes].some(chk => chk.checked);
            });
        });

        // Keep group toggles in sync when individual checkboxes change
        allCheckboxes.forEach(function(chk) {
            chk.addEventListener('change', function() {
                const groupClass = [...this.classList].find(c => c.startsWith('group-'));
                if (groupClass) {
                    const groupBoxes = document.querySelectorAll('.' + groupClass);
                    const groupToggle = document.querySelector('[data-group="' + groupClass + '"]');
                    if (groupToggle) {
                        groupToggle.checked = [...groupBoxes].every(c => c.checked);
                        groupToggle.indeterminate = !groupToggle.checked && [...groupBoxes].some(c => c.checked);
                    }
                }
                selectAll.checked = [...allCheckboxes].every(c => c.checked);
                selectAll.indeterminate = !selectAll.checked && [...allCheckboxes].some(c => c.checked);
            });
        });
    });
</script>
@endpush
@endsection
