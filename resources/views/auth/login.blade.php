@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
    <div class="text-center mb-4">
        <img src="{{ asset('logo.png') }}" alt="Nova Venus Core" style="max-width: 120px; max-height: 60px; object-fit: contain;">
    </div>
    
    <h3 class="fw-bold mb-1 text-center" style="color:#1a1a2e;">Welcome back</h3>
    <p class="text-muted mb-4 text-center" style="font-size:0.95rem;">Sign in to your account to continue</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-medium">Email or Username</label>
            <input id="email" type="text" name="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email') }}"
                placeholder="Enter your email"
                autofocus required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label fw-medium mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-primary small text-decoration-none">Forgot password?</a>
            </div>
            <div class="input-group">
                <input id="password" type="password" name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="••••••••"
                    required>
                <span class="input-group-text toggle-password">
                    <i class="ti tabler-eye-off"></i>
                </span>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Branch selector placed just below password field --}}
        @if (app(App\Settings\SystemSettings::class)->show_branches)
        {{-- Store selected branch in a hidden field within the login form --}}
        <input type="hidden" name="branch_id" id="login_branch_id" value="">
        <div class="mb-3">
            <label for="branch_id" class="form-label fw-small mb-0">Select Branch</label>
            <select name="branch_id" id="branch_id" class="form-select mb-0" onchange="document.getElementById('login_branch_id').value = this.value;">
                <option value="">-- Select Branch --</option>
                @foreach (\App\Models\Branch::active()->orderBy('name')->get() as $branch)
                    <option value="{{ $branch->id }}" {{ session('active_branch_id') == $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }} {{ $branch->code ? ' (' . $branch->code . ')' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif

        <div class="mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember" name="remember">
                <label class="form-check-label text-muted" for="remember">Keep me signed in</label>
            </div>
        </div>

        <button type="submit" class="btn btn-primary d-grid w-100 theme-color-btn">
            Sign In
        </button>
    </form>
@endsection