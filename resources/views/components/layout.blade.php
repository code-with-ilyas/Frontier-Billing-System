<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Billing Software — Smart Billing Solutions. Monthly customer bills, vehicle-wise billing, sales entry and reports." />
    <title>Billing Software — Smart Billing Solutions</title>

    <!-- Favicon -->
    <x-brand-favicon />

    <!-- Icons (self-hosted) -->
    <link href="{{ asset('css/fontawesome.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/bootstrap-icons.css') }}" rel="stylesheet" />

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Varela+Round" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet" />

    <!-- Bootstrap -->
    <link href="{{ asset('admin_assets/css/bootstrap.min.css') }}" rel="stylesheet" />

    <!-- Burgundy Wine Theme -->
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet" />
</head>

<body id="page-top">

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg home-nav sticky-top" id="mainNav">
        <div class="container px-4 px-lg-5">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
                <x-brand-logo variant="full" />
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive"
                aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">
                Menu <i class="fas fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item"><a class="nav-link fw-bold" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold" href="#how-it-works">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold" href="#contact">Contact</a></li>
                    <li class="nav-item ms-lg-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary fw-bold text-uppercase px-4 py-2 rounded-pill shadow-sm">
                                <i class="fas fa-gauge-high me-1"></i> Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary fw-bold text-uppercase px-4 py-2 rounded-pill shadow-sm">
                                <i class="fas fa-right-to-bracket me-1"></i> Login
                            </a>
                        @endauth
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{ $slot }}

    <!-- Footer -->
    <footer class="home-footer" id="contact">
        <div class="container px-4 px-lg-5">
            <div class="row g-4">
                <div class="col-lg-5">
                    <x-brand-logo variant="full" />
                    <p class="mt-3 mb-0" style="max-width:380px">
                        <strong class="text-white">Billing Software</strong> — Smart Billing Solutions.
                        Monthly customer bills, vehicle-wise billing, fast sale entry and print-ready reports in one professional system.
                    </p>
                </div>
                <div class="col-6 col-lg-2">
                    <h6>Quick Links</h6>
                    <ul class="hf-links">
                        <li><a href="{{ url('/') }}">Home</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        @auth
                            <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Login</a></li>
                        @endauth
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6>Software</h6>
                    <ul class="hf-links">
                        <li><a href="#features">Monthly Bills</a></li>
                        <li><a href="#features">Vehicle Billing</a></li>
                        <li><a href="#features">Saved Bills</a></li>
                        <li><a href="#features">Reports</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6>Contact</h6>
                    <ul class="hf-links hf-contact">
                        <li><i class="fas fa-map-marker-alt"></i><span>Gulbahar # 3 Near Haji Camp Adda, Peshawar</span></li>
                        <li><i class="fas fa-envelope"></i><a href="mailto:net3ilyas@gmail.com">net3ilyas@gmail.com</a></li>
                        <li><i class="fas fa-phone"></i><span>0349 7871912</span></li>
                    </ul>
                </div>
            </div>
            <div class="hf-bottom d-flex flex-column flex-md-row align-items-center justify-content-between gap-2">
                <span>&copy; {{ date('Y') }} Billing Software. All Rights Reserved.</span>
                <span>Smart Billing Solutions</span>
            </div>
        </div>
    </footer>

    <!-- Bootstrap core JS -->
    <script src="{{ asset('admin_assets/js/bootstrap.bundle.min.js') }}"></script>
</body>

</html>
