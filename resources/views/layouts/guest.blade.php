<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Billing Software — Smart Billing Solutions</title>

        <!-- Favicon -->
        <x-brand-favicon />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Burgundy Wine Theme -->
        <link href="{{ asset('css/fontawesome.css') }}" rel="stylesheet">
        <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
    </head>
    <body class="font-sans antialiased">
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

            <!-- Form side -->
            <main class="auth-form-side">
                <div class="auth-form-wrap">
                    <div class="mb-3">
                        <a href="{{ url('/') }}" class="auth-home-link"><i class="fas fa-house me-1"></i> Back to Home</a>
                    </div>
                    <div class="auth-form-card">
                        {{ $slot }}
                    </div>
                    <p class="text-center mt-3 small" style="color:#7c5a66">
                        Billing Software &copy; {{ date('Y') }} — Smart Billing Solutions
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>
