<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Billing Software — Smart Billing Solutions</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Billing Software — Smart Billing Solutions" name="description">

    <!-- Favicon -->
    <x-brand-favicon />

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="{{ asset('css/fontawesome.css') }}" rel="stylesheet">
    <link href="{{ asset('css/bootstrap-icons.css') }}" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="{{ asset('admin_assets/lib/animate/animate.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin_assets/lib/owlcarousel/assets/owl.carousel.min.css') }}" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="{{ asset('admin_assets/css/bootstrap.min.css') }}" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="{{ asset('admin_assets/css/style.css') }}" rel="stylesheet">

    <!-- Burgundy Wine Theme -->
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>

<body>
    <div class="theme-shell">
        <!-- Sidebar Start -->
        <aside class="theme-sidebar" id="themeSidebar">
            <div class="theme-brand">
                <a href="{{ route('dashboard') }}" class="text-decoration-none">
                    <x-brand-logo variant="full" class="brand-logo" />
                </a>
                <div class="brand-name">Billing Software</div>
                <div class="brand-tag">Smart Billing Solutions</div>
            </div>

            <nav class="theme-nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="fas fa-gauge-high"></i> Dashboard
                </a>

                <div class="nav-section">Customers &amp; Vehicles</div>
                <a href="{{ route('customers.create') }}" class="{{ request()->routeIs('customers.create') ? 'active' : '' }}">
                    <i class="fas fa-user-plus"></i> Add New Customer
                </a>
                <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.index', 'customers.edit', 'customers.show') ? 'active' : '' }}">
                    <i class="fas fa-users"></i> Customers List
                </a>
                <a href="{{ route('vehicles.create') }}" class="{{ request()->routeIs('vehicles.create') ? 'active' : '' }}">
                    <i class="fas fa-plus-circle"></i> Add Customers &amp; Vehicle Names
                </a>
                <a href="{{ route('vehicles.index') }}" class="{{ request()->routeIs('vehicles.index', 'vehicles.edit') ? 'active' : '' }}">
                    <i class="fas fa-car"></i> Vehicles &amp; Customers List
                </a>
                <a href="{{ route('heads.create') }}" class="{{ request()->routeIs('heads.create') ? 'active' : '' }}">
                    <i class="fas fa-layer-group"></i> Add Heads
                </a>

                <div class="nav-section">Products</div>
                <a href="{{ route('products.create') }}" class="{{ request()->routeIs('products.create') ? 'active' : '' }}">
                    <i class="fas fa-plus-circle"></i> Add New Products
                </a>
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.index', 'products.edit') ? 'active' : '' }}">
                    <i class="fas fa-boxes-stacked"></i> Products List
                </a>

                <div class="nav-section">Daily Sale</div>
                <a href="{{ route('sales.create') }}" class="{{ request()->routeIs('sales.create') ? 'active' : '' }}">
                    <i class="fas fa-cart-plus"></i> Add New Sale
                </a>
                <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.index', 'sales.edit') ? 'active' : '' }}">
                    <i class="fas fa-receipt"></i> Sales List
                </a>

                <div class="nav-section">Reports</div>
                <a href="{{ route('sales.form') }}" class="{{ request()->routeIs('sales.form', 'sales.view') ? 'active' : '' }}">
                    <i class="fas fa-calendar-day"></i> Daily Reports Of Bills
                </a>
                <a href="{{ route('sales.report') }}" class="{{ request()->routeIs('sales.report') ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i> Generate Bills For Customer Name
                </a>
                <a href="{{ route('vehicle.bills') }}" class="{{ request()->routeIs('vehicle.bills') ? 'active' : '' }}">
                    <i class="fas fa-truck"></i> Generate Bills For Vehicle Name
                </a>
                <a href="{{ route('saved.bills') }}" class="{{ request()->routeIs('saved.bills') ? 'active' : '' }}">
                    <i class="fas fa-clock-rotate-left"></i> Generated Bills Saved History
                </a>
                <a href="{{ route('heads.report') }}" class="{{ request()->routeIs('heads.report', 'heads.edit') ? 'active' : '' }}">
                    <i class="fas fa-chart-column"></i> Heads &amp; Products Reports
                </a>

                <div class="nav-section">Account</div>
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <i class="fas fa-user-gear"></i> Profile
                </a>
            </nav>

            <div class="sidebar-user">
                <div class="fw-bold">{{ auth()->user()->name ?? 'Admin' }}</div>
                <div class="small" style="color:#fda4af">{{ auth()->user()->email ?? '' }}</div>
                <div class="small mt-2" style="color:#fecdd3">
                    <i class="fa fa-phone-alt me-1"></i> 0349-7871912<br>
                    <i class="fa fa-envelope-open me-1"></i> net3ilyas@gmail.com<br>
                    <i class="fa fa-map-marker-alt me-1"></i> Peshawer
                </div>
            </div>
        </aside>
        <!-- Sidebar End -->

        <div class="theme-main">
            <!-- Topbar Start -->
            <div class="theme-topbar">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">
                    <i class="fas fa-bars"></i>
                </button>
                <x-brand-logo variant="icon" class="topbar-logo" />
                <div>
                    <div class="topbar-title">Billing Software</div>
                    <div class="topbar-sub">Smart Billing Solutions</div>
                </div>
                <div class="ms-auto d-flex align-items-center gap-3">
                    <span class="d-none d-md-inline text-muted small">
                        <i class="fas fa-user-circle me-1"></i>{{ auth()->user()->name ?? 'Admin' }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-pill px-4">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
            <!-- Topbar End -->

            <main class="theme-content">
                {{ $slot }}
            </main>

            <footer class="theme-footer">
                <x-brand-logo variant="icon" />
                <span class="fw-bold" style="color:#4c0519">Billing Software</span>
                — Smart Billing Solutions &copy; {{ date('Y') }}
            </footer>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="{{ asset('admin_assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('admin_assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('admin_assets/lib/wow/wow.min.js') }}"></script>
    <script src="{{ asset('admin_assets/lib/easing/easing.min.js') }}"></script>
    <script src="{{ asset('admin_assets/lib/waypoints/waypoints.min.js') }}"></script>
    <script src="{{ asset('admin_assets/lib/owlcarousel/owl.carousel.min.js') }}"></script>

    <!-- Template Javascript -->
    <script src="{{ asset('admin_assets/js/main.js') }}"></script>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.getElementById('themeSidebar')?.classList.toggle('show');
        });
    </script>
</body>

</html>
