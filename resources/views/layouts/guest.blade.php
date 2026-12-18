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
        <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
    </head>
    <body class="font-sans antialiased">
        <div class="auth-page">
            <div class="w-100" style="max-width:460px">
                <div class="mb-3">
                    <a href="{{ url('/') }}" class="auth-home-link">← Home</a>
                </div>
                <div class="auth-card" style="max-width:460px">
                    <x-brand-logo variant="full" class="auth-logo" />
                    {{ $slot }}
                </div>
                <p class="text-center mt-3 small" style="color:#fecdd3">
                    Billing Software &copy; {{ date('Y') }} — Smart Billing Solutions
                </p>
            </div>
        </div>
    </body>
</html>
