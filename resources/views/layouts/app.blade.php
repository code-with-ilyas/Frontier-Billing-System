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
    <body class="font-sans antialiased theme-app">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>

            <footer class="theme-footer text-center">
                <x-brand-logo variant="icon" />
                <span class="fw-bold" style="color:#4c0519">Billing Software</span>
                — Smart Billing Solutions &copy; {{ date('Y') }}
            </footer>
        </div>
    </body>
</html>
