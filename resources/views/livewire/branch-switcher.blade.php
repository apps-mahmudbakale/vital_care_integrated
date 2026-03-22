<div class="nav-item dropdown me-2" wire:ignore.self>
    <a class="nav-link dropdown-toggle d-flex align-items-center gap-1 py-0" href="javascript:void(0)"
        data-bs-toggle="dropdown" aria-expanded="false">
        <i class="ti tabler-building-hospital fs-5"></i>
        <span class="d-none d-md-inline fw-medium">{{ $activeBranch?->name ?? 'Select Branch' }}</span>
    </a>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><h6 class="dropdown-header">Switch Branch</h6></li>
        @foreach($branches as $branch)
        <li>
            <a class="dropdown-item d-flex align-items-center justify-content-between {{ $branch->id === ($activeBranch?->id) ? 'active' : '' }}"
                href="javascript:void(0)"
                wire:click="switchBranch({{ $branch->id }})">
                <span>{{ $branch->name }}</span>
                @if($branch->id === ($activeBranch?->id))
                    <i class="ti tabler-check ms-2 text-success"></i>
                @endif
            </a>
        </li>
        @endforeach
    </ul>
</div>
