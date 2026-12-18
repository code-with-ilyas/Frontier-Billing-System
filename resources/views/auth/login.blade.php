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
    <div class="auth-split">
        <!-- Branding panel -->
        <aside class="auth-brand">
            <div>
                <span class="ab-logo"><x-brand-logo variant="full" /></span>
                <h2>Billing Software</h2>
                <div class="ab-tag">Smart Billing Solutions</div>
                <p class="ab-text">
                    Daily sale entries se monthly bills tak — customers, vehicles aur reports
                    ka mukammal hisab, ek hi professional system mein.
                </p>
                <ul class="ab-ticks">
                    <li><i class="fas fa-check"></i> Monthly customer &amp; vehicle bills</li>
                    <li><i class="fas fa-check"></i> Saved bills with instant reprint</li>
                    <li><i class="fas fa-check"></i> Secure, login-protected data</li>
                </ul>
            </div>
            <div class="ab-foot">Billing Software &copy; {{ date('Y') }} — Smart Billing Solutions</div>
        </aside>

        <!-- Login form -->
        <main class="auth-form-side">
            <div class="auth-form-wrap">
                <div class="mb-3">
                    <a href="{{ url('/') }}" class="auth-home-link"><i class="fas fa-house me-1"></i> Back to Home</a>
                </div>

                <div class="auth-form-card">
                    <h1>Welcome back</h1>
                    <p class="auth-sub">Login to Billing Software — Smart Billing Solutions</p>

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-ico">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email" name="email" required autofocus
                                    class="form-control" value="{{ old('email') }}" placeholder="Enter your email">
                            </div>
                            @error('email')
                                <div class="text-danger mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-ico">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password" name="password" required
                                    class="form-control" placeholder="Enter your password">
                            </div>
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

                <p class="text-center mt-3 small text-muted">
                    Billing Software &copy; {{ date('Y') }} — Smart Billing Solutions
                </p>
            </div>
        </main>
    </div>

</body>

</html>
