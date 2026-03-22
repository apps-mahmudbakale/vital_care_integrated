@extends('layouts.app')

@section('title', 'Ophthalmology Records')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> Ophthalmology Records</h4>
            <a href="{{ route('app.ophthalmology.create') }}" class="btn btn-primary">
                <i class="ti tabler-plus me-2"></i>New Record
            </a>
        </div>

        @if ($records->count() > 0)
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Visit Date</th>
                                <th>Chief Complaint</th>
                                <th>Diagnosis</th>
                                <th>Provider</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td>
                                        <a href="{{ route('app.patients.show', $record->patient_id) }}" class="text-primary">
                                            {{ $record->patient->user?->firstname }} {{ $record->patient->user?->lastname }}
                                        </a>
                                    </td>
                                    <td>{{ $record->visit_date->format('M d, Y') }}</td>
                                    <td>{{ Str::limit($record->chief_complaint, 30) }}</td>
                                    <td>{{ Str::limit($record->diagnosis, 30) }}</td>
                                    <td>{{ $record->user->name ?? 'N/A' }}</td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill" data-bs-toggle="dropdown">
                                                <i class="ti tabler-dots-vertical"></i>
                                            </button>
                                            <div class="dropdown-menu">
                                                <a class="dropdown-item" href="{{ route('app.ophthalmology.show', $record->id) }}">
                                                    <i class="ti tabler-eye me-2"></i>View
                                                </a>
                                                <a class="dropdown-item" href="{{ route('app.ophthalmology.edit', $record->id) }}">
                                                    <i class="ti tabler-edit me-2"></i>Edit
                                                </a>
                                                <form action="{{ route('app.ophthalmology.destroy', $record->id) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Are you sure?')">
                                                        <i class="ti tabler-trash me-2"></i>Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $records->links() }}
            </div>
        @else
            <div class="alert alert-info" role="alert">
                <i class="ti tabler-info-circle me-2"></i>
                No ophthalmology records found. <a href="{{ route('app.ophthalmology.create') }}">Create one now</a>
            </div>
        @endif
    </div>
@endsection
