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
                <a href="{{ route('dashboard') }}" class="brand-badge" title="Billing Software — Dashboard">
                    <x-brand-logo variant="icon" />
                </a>
            </div>

            <nav class="theme-nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-gauge-high"></i></span><span class="nav-label">Dashboard</span>
                </a>

                <div class="nav-section">Customers &amp; Vehicles</div>
                <a href="{{ route('customers.create') }}" class="{{ request()->routeIs('customers.create') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-user-plus"></i></span><span class="nav-label">Add New Customer</span>
                </a>
                <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.index', 'customers.edit', 'customers.show') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-users"></i></span><span class="nav-label">Customers List</span>
                </a>
                <a href="{{ route('vehicles.create') }}" class="{{ request()->routeIs('vehicles.create') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-plus-circle"></i></span><span class="nav-label">Add Customers &amp; Vehicle Names</span>
                </a>
                <a href="{{ route('vehicles.index') }}" class="{{ request()->routeIs('vehicles.index', 'vehicles.edit', 'vehicles.show') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-car"></i></span><span class="nav-label">Vehicles &amp; Customers List</span>
                </a>
                <a href="{{ route('heads.create') }}" class="{{ request()->routeIs('heads.create') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-layer-group"></i></span><span class="nav-label">Add Heads</span>
                </a>

                <div class="nav-section">Products</div>
                <a href="{{ route('products.create') }}" class="{{ request()->routeIs('products.create') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-plus-circle"></i></span><span class="nav-label">Add New Products</span>
                </a>
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.index', 'products.edit', 'products.show') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-boxes-stacked"></i></span><span class="nav-label">Products List</span>
                </a>

                <div class="nav-section">Daily Sale</div>
                <a href="{{ route('sales.create') }}" class="{{ request()->routeIs('sales.create') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-cart-plus"></i></span><span class="nav-label">Add New Sale</span>
                </a>
                <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.index', 'sales.edit') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-receipt"></i></span><span class="nav-label">Sales List</span>
                </a>

                <div class="nav-section">Payments &amp; Ledger</div>
                <a href="{{ route('payments.create') }}" class="{{ request()->routeIs('payments.create') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-hand-holding-dollar"></i></span><span class="nav-label">Receive Payment</span>
                </a>
                <a href="{{ route('payments.index') }}" class="{{ request()->routeIs('payments.index', 'payments.show', 'payments.edit') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-money-check-dollar"></i></span><span class="nav-label">Payments List</span>
                </a>
                <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.khata', 'customers.khata.print') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-book-open"></i></span><span class="nav-label">Customer Ledger</span>
                </a>

                <div class="nav-section">Reports</div>
                <a href="{{ route('sales.form') }}" class="{{ request()->routeIs('sales.form', 'sales.view') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-calendar-day"></i></span><span class="nav-label">Daily Reports Of Bills</span>
                </a>
                <a href="{{ route('sales.report') }}" class="{{ request()->routeIs('sales.report') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-file-invoice"></i></span><span class="nav-label">Generate Bills For Customer Name</span>
                </a>
                <a href="{{ route('vehicle.bills') }}" class="{{ request()->routeIs('vehicle.bills') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-truck"></i></span><span class="nav-label">Generate Bills For Vehicle Name</span>
                </a>
                <a href="{{ route('saved.bills') }}" class="{{ request()->routeIs('saved.bills', 'bills.show') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-clock-rotate-left"></i></span><span class="nav-label">Generated Bills Saved History</span>
                </a>
                <a href="{{ route('heads.report') }}" class="{{ request()->routeIs('heads.report', 'heads.edit') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-chart-column"></i></span><span class="nav-label">Heads &amp; Products Reports</span>
                </a>

                <div class="nav-section">Account</div>
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-user-gear"></i></span><span class="nav-label">Profile</span>
                </a>
            </nav>
        </aside>
        <!-- Sidebar End -->

        <div class="theme-main">
            <!-- Topbar Start -->
            @php
                $pageTitles = [
                    'dashboard' => ['Dashboard', 'Aaj ka khulasa aur recent bills'],
                    'customers.index' => ['Customers', 'Customers list'],
                    'customers.create' => ['Customers', 'Naya customer add karein'],
                    'customers.edit' => ['Customers', 'Customer edit karein'],
                    'customers.show' => ['Customers', 'Customer detail'],
                    'vehicles.index' => ['Vehicles', 'Vehicles & customers list'],
                    'vehicles.create' => ['Vehicles', 'Customer aur vehicle add karein'],
                    'vehicles.edit' => ['Vehicles', 'Vehicle edit karein'],
                    'vehicles.show' => ['Vehicles', 'Vehicle detail'],
                    'heads.create' => ['Heads', 'Naya head add karein'],
                    'heads.edit' => ['Heads', 'Head edit karein'],
                    'heads.report' => ['Reports', 'Heads & products report'],
                    'products.index' => ['Products', 'Products list'],
                    'products.create' => ['Products', 'Naya product add karein'],
                    'products.edit' => ['Products', 'Product edit karein'],
                    'products.show' => ['Products', 'Product detail'],
                    'sales.create' => ['Daily Sale', 'Nayi sale entry'],
                    'sales.index' => ['Daily Sale', 'Sales list'],
                    'sales.edit' => ['Daily Sale', 'Sale edit karein'],
                    'sales.form' => ['Reports', 'Daily bills report'],
                    'sales.view' => ['Reports', 'Daily bills report'],
                    'sales.report' => ['Reports', 'Customer bill generate karein'],
                    'vehicle.bills' => ['Reports', 'Vehicle bill generate karein'],
                    'saved.bills' => ['Reports', 'Saved bills history'],
                    'bills.show' => ['Reports', 'Bill detail'],
                    'payments.index' => ['Payments & Ledger', 'Payments list'],
                    'payments.create' => ['Payments & Ledger', 'Receive a payment'],
                    'payments.edit' => ['Payments & Ledger', 'Edit payment'],
                    'payments.show' => ['Payments & Ledger', 'Payment receipt'],
                    'customers.khata' => ['Payments & Ledger', 'Customer ledger'],
                    'customers.khata.print' => ['Payments & Ledger', 'Ledger print'],
                    'profile.edit' => ['Account', 'Profile settings'],
                ];
                [$pageTitle, $pageSub] = $pageTitles[request()->route()?->getName() ?? ''] ?? ['Billing Software', 'Smart Billing Solutions'];
                $userName = auth()->user()->name ?? 'Admin';
                $initials = collect(explode(' ', trim($userName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'A';
            @endphp
            <div class="theme-topbar">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <div class="topbar-title">{{ $pageTitle }}</div>
                    <div class="topbar-sub">{{ $pageSub }}</div>
                </div>
                <div class="ms-auto">
                    <div class="dropdown">
                        <button type="button" class="user-menu-btn" id="userMenuBtn" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="user-avatar">{{ $initials }}</span>
                            <span class="d-none d-sm-block">
                                <span class="user-name d-block">{{ $userName }}</span>
                                <span class="user-role d-block">Administrator</span>
                            </span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end user-dropdown" aria-labelledby="userMenuBtn">
                            <li>
                                <div class="dropdown-header">
                                    <div class="ud-name">{{ $userName }}</div>
                                    <div class="ud-email">{{ auth()->user()->email ?? '' }}</div>
                                </div>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('dashboard') }}">
                                    <i class="fas fa-gauge-high"></i> Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <i class="fas fa-user-gear"></i> Profile
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="dropdown-item ud-logout w-100 text-start border-0 bg-transparent">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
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
