@extends('layouts.app')
@section('title', 'Branches')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Branches</h4>
        <a href="{{ route('app.settings.branches.create') }}" class="btn btn-primary">
            <i class="ti tabler-plus me-1"></i> Add Branch
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Prefix</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branches as $branch)
                    <tr>
                        <td>{{ $branch->name }}</td>
                        <td><code>{{ $branch->code }}</code></td>
                        <td>{{ $branch->hospital_number_prefix ?? '—' }}</td>
                        <td>{{ $branch->phone ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $branch->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">
                                {{ $branch->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-icon btn-label-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="ti tabler-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('app.settings.branches.edit', $branch) }}">
                                            <i class="ti tabler-edit me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('app.settings.branches.settings.edit', $branch) }}">
                                            <i class="ti tabler-settings me-2"></i> Branch Settings
                                        </a>
                                    </li>
                                    <li>
                                        <form action="{{ route('app.settings.branches.destroy', $branch) }}" method="POST" onsubmit="return confirm('Delete this branch?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="ti tabler-trash me-2"></i> Delete
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">No branches found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
