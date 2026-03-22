@extends('layouts.app')
@section('title', 'License Management')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 mb-4"><span class="text-muted fw-light">System /</span> License</h4>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-4">
        {{-- License Status --}}
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0"><i class="ti tabler-license me-2"></i>License Status</h5></div>
                <div class="card-body">
                    @if($license)
                        <div class="d-flex align-items-center mb-3">
                            <span class="badge bg-{{ $isValid ? 'success' : 'danger' }} fs-6 me-2">
                                {{ $isValid ? 'Active' : 'Expired' }}
                            </span>
                            @if($isValid)
                                <span class="text-muted small">{{ $daysRemaining }} day(s) remaining</span>
                            @endif
                        </div>
                        <table class="table table-sm">
                            <tr><th>License Key</th><td><code class="small">{{ Str::mask($license->license_key, '*', 6, -6) }}</code></td></tr>
                            <tr><th>Valid Until</th><td>{{ \Carbon\Carbon::parse($license->valid_until)->format('d M Y') }}</td></tr>
                            <tr><th>Activated</th><td>{{ \Carbon\Carbon::parse($license->activated_at)->format('d M Y H:i') }}</td></tr>
                            @if($license->notes)<tr><th>Notes</th><td>{{ $license->notes }}</td></tr>@endif
                        </table>
                    @else
                        <div class="alert alert-warning mb-0">No license found. Activate one using a key generated via terminal.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Activate / Renew License --}}
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0"><i class="ti tabler-key me-2"></i>Activate / Renew License</h5></div>
                <div class="card-body position-relative">
                    @error('license_key')
                        <div class="alert alert-danger mb-3">{{ $message }}</div>
                    @enderror

                    {{-- Blurred form content --}}
                    <div id="activate-form-wrapper" style="{{ !$licenseUnlocked ? 'filter: blur(4px); pointer-events: none; user-select: none;' : '' }}">
                        <p class="text-muted small mb-3">Paste the license key generated via terminal on the server.</p>
                        <form method="POST" action="{{ route('app.license.activate') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">License Key</label>
                                <input type="text" name="license_key"
                                    class="form-control font-monospace @error('license_key') is-invalid @enderror"
                                    placeholder="NV-..." required autocomplete="off">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ti tabler-check me-1"></i>Activate License
                            </button>
                        </form>
                    </div>

                    {{-- Lock overlay --}}
                    @if(!$licenseUnlocked)
                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded"
                         style="background: rgba(255,255,255,0.4); backdrop-filter: blur(2px); z-index: 10;">
                        <div class="text-center">
                            <i class="ti tabler-lock" style="font-size: 2.5rem; color: #696cff;"></i>
                            <p class="mt-2 mb-3 fw-semibold">Enter password to activate</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#licenseUnlockModal">
                                Enter Password
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>

{{-- License Password Unlock Modal --}}
<div class="modal fade" id="licenseUnlockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-lock me-2"></i>License Access</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Enter the license access password to proceed.</p>
                <div id="license-unlock-error" class="alert alert-danger d-none mb-3"></div>
                <input type="password" id="license-unlock-input" class="form-control" placeholder="Password" autofocus>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="license-unlock-btn">
                    <i class="ti tabler-lock-open me-1"></i>Unlock
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('license-unlock-btn')?.addEventListener('click', function () {
    const key = document.getElementById('license-unlock-input').value;
    const errEl = document.getElementById('license-unlock-error');
    errEl.classList.add('d-none');

    fetch('{{ route("app.license.unlock-license-panel") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ access_key: key })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            errEl.textContent = data.message || 'Invalid password.';
            errEl.classList.remove('d-none');
        }
    })
    .catch(() => {
        errEl.textContent = 'Something went wrong. Try again.';
        errEl.classList.remove('d-none');
    });
});

document.getElementById('license-unlock-input')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') document.getElementById('license-unlock-btn').click();
});
</script>
@endpush
@endsection
