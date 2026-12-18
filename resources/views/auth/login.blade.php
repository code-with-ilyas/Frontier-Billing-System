<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login — Billing Software</title>

    <!-- Favicon -->
    <x-brand-favicon />

    <!-- Bootstrap + Burgundy Wine Theme -->
    <link href="{{ asset('admin_assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/fontawesome.css') }}" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>

<body>
    <div class="auth-page">
        <div class="w-100" style="max-width:430px">
            <div class="mb-3">
                <a href="{{ url('/') }}" class="auth-home-link"><i class="fas fa-house me-1"></i> Home</a>
            </div>

            <div class="auth-card">
                <x-brand-logo variant="full" class="auth-logo" />
                <h1>Welcome back</h1>
                <p class="auth-sub">Login to Billing Software — Smart Billing Solutions</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" required autofocus
                            class="form-control" value="{{ old('email') }}" placeholder="Enter your email">
                        @error('email')
                            <div class="text-danger mt-1 small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" required
                            class="form-control" placeholder="Enter your password">
                        @error('password')
                            <div class="text-danger mt-1 small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="form-check">
                            <input type="checkbox" id="remember_me" name="remember" class="form-check-input">
                            <label for="remember_me" class="form-check-label">Remember me</label>
                        </div>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="small fw-bold text-decoration-none">Forgot your password?</a>
                        @endif
                    </div>

                    <button type="submit" class="btn-auth">
                        <i class="fas fa-right-to-bracket me-2"></i>LOGIN
                    </button>
                </form>
            </div>

            <p class="text-center mt-3 small" style="color:#fecdd3">
                Billing Software &copy; {{ date('Y') }} — Smart Billing Solutions
            </p>
        </div>
    </div>

</body>

</html>
