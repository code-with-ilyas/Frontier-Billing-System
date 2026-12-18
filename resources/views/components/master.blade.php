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
                <a href="{{ route('dashboard') }}" class="brand-panel" title="Billing Software — Dashboard">
                    <x-brand-logo variant="full" />
                </a>
            </div>

            @php
                $navGroups = [
                    [
                        'label' => 'Customers', 'icon' => 'fa-users',
                        'items' => [
                            ['label' => 'All Customers', 'route' => 'customers.index', 'active' => ['customers.index', 'customers.edit', 'customers.show']],
                            ['label' => 'Add Customer', 'route' => 'customers.create', 'active' => ['customers.create']],
                        ],
                    ],
                    [
                        'label' => 'Vehicles', 'icon' => 'fa-car',
                        'items' => [
                            ['label' => 'All Vehicles', 'route' => 'vehicles.index', 'active' => ['vehicles.index', 'vehicles.edit', 'vehicles.show']],
                            ['label' => 'Add Vehicle', 'route' => 'vehicles.create', 'active' => ['vehicles.create']],
                        ],
                    ],
                    [
                        'label' => 'Products', 'icon' => 'fa-boxes-stacked',
                        'items' => [
                            ['label' => 'All Products', 'route' => 'products.index', 'active' => ['products.index', 'products.edit', 'products.show']],
                            ['label' => 'Add Product', 'route' => 'products.create', 'active' => ['products.create'], 'admin' => true],
                            ['label' => 'Heads', 'route' => 'heads.create', 'active' => ['heads.create'], 'admin' => true],
                        ],
                    ],
                    [
                        'label' => 'Sales', 'icon' => 'fa-cart-plus',
                        'items' => [
                            ['label' => 'New Sale', 'route' => 'sales.create', 'active' => ['sales.create']],
                            ['label' => 'Sales List', 'route' => 'sales.index', 'active' => ['sales.index', 'sales.edit']],
                        ],
                    ],
                    [
                        'label' => 'Bills', 'icon' => 'fa-file-invoice',
                        'items' => [
                            ['label' => 'Customer Bill', 'route' => 'sales.report', 'active' => ['sales.report']],
                            ['label' => 'Vehicle Bill', 'route' => 'vehicle.bills', 'active' => ['vehicle.bills']],
                            ['label' => 'Saved Bills', 'route' => 'saved.bills', 'active' => ['saved.bills', 'bills.show']],
                        ],
                    ],
                    [
                        'label' => 'Payments', 'icon' => 'fa-hand-holding-dollar',
                        'items' => [
                            ['label' => 'Receive Payment', 'route' => 'payments.create', 'active' => ['payments.create']],
                            ['label' => 'Payments List', 'route' => 'payments.index', 'active' => ['payments.index', 'payments.show', 'payments.edit']],
                            ['label' => 'Customer Ledger', 'route' => 'customers.index', 'active' => ['customers.khata', 'customers.khata.print']],
                        ],
                    ],
                    [
                        'label' => 'Reports', 'icon' => 'fa-chart-column',
                        'items' => [
                            ['label' => 'Outstanding Report', 'route' => 'reports.outstanding', 'active' => ['reports.outstanding', 'reports.outstanding.export', 'reports.outstanding.print']],
                            ['label' => 'Daily Sales Report', 'route' => 'sales.form', 'active' => ['sales.form', 'sales.view']],
                            ['label' => 'Heads Report', 'route' => 'heads.report', 'active' => ['heads.report', 'heads.edit']],
                        ],
                    ],
                ];
            @endphp
            <nav class="theme-nav">
                <a href="{{ route('dashboard') }}" class="nav-single {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-ico"><i class="fas fa-gauge-high"></i></span><span class="nav-label">Dashboard</span>
                </a>

                @foreach($navGroups as $group)
                    @php
                        $groupOpen = collect($group['items'])->contains(fn ($item) => ! empty($item['active']) && request()->routeIs($item['active']));
                        $groupId = 'navGroup'.$loop->index;
                    @endphp
                    <button type="button" class="nav-group-toggle {{ $groupOpen ? 'group-active' : '' }}" data-bs-toggle="collapse" data-bs-target="#{{ $groupId }}" aria-expanded="{{ $groupOpen ? 'true' : 'false' }}" aria-controls="{{ $groupId }}">
                        <span class="nav-ico"><i class="fas {{ $group['icon'] }}"></i></span>
                        <span class="nav-label">{{ $group['label'] }}</span>
                        <i class="fas fa-chevron-down nav-chev"></i>
                    </button>
                    <div class="collapse {{ $groupOpen ? 'show' : '' }}" id="{{ $groupId }}">
                        <div class="nav-sub">
                            @foreach($group['items'] as $item)
                                @if(! empty($item['admin']) && ! auth()->user()->isAdmin())
                                    @continue
                                @endif
                                @if($item['route'])
                                    <a href="{{ route($item['route']) }}" class="{{ ! empty($item['active']) && request()->routeIs($item['active']) ? 'active' : '' }}">
                                        <span class="nav-dot"></span><span class="nav-label">{{ $item['label'] }}</span>
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                                        @csrf
                                        <button type="submit" class="nav-sub-logout">
                                            <span class="nav-dot"></span><span class="nav-label">{{ $item['label'] }}</span>
                                        </button>
                                    </form>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
        </aside>
        <!-- Sidebar End -->

        <div class="theme-main">
            <!-- Topbar Start -->
            @php
                $pageTitles = [
                    'dashboard' => ['Dashboard', 'Today\'s overview and recent bills'],
                    'customers.index' => ['Customers', 'Customers list'],
                    'customers.create' => ['Customers', 'Add a new customer'],
                    'customers.edit' => ['Customers', 'Edit customer'],
                    'customers.show' => ['Customers', 'Customer details'],
                    'vehicles.index' => ['Vehicles', 'Vehicles & customers list'],
                    'vehicles.create' => ['Vehicles', 'Add a customer and vehicle'],
                    'vehicles.edit' => ['Vehicles', 'Edit vehicle'],
                    'vehicles.show' => ['Vehicles', 'Vehicle details'],
                    'heads.create' => ['Heads', 'Add a new head'],
                    'heads.edit' => ['Heads', 'Edit head'],
                    'heads.report' => ['Reports', 'Heads & products report'],
                    'reports.outstanding' => ['Reports', 'Outstanding balances & aging'],
                    'reports.outstanding.print' => ['Reports', 'Outstanding report print'],
                    'products.index' => ['Products', 'Products list'],
                    'products.create' => ['Products', 'Add a new product'],
                    'products.edit' => ['Products', 'Edit product'],
                    'products.show' => ['Products', 'Product details'],
                    'sales.create' => ['Daily Sale', 'New sale entry'],
                    'sales.index' => ['Daily Sale', 'Sales list'],
                    'sales.edit' => ['Daily Sale', 'Edit sale'],
                    'sales.form' => ['Reports', 'Daily bills report'],
                    'sales.view' => ['Reports', 'Daily bills report'],
                    'sales.report' => ['Reports', 'Generate a customer bill'],
                    'vehicle.bills' => ['Reports', 'Generate a vehicle bill'],
                    'saved.bills' => ['Reports', 'Saved bills history'],
                    'bills.show' => ['Reports', 'Bill details'],
                    'payments.index' => ['Payments & Ledger', 'Payments list'],
                    'payments.create' => ['Payments & Ledger', 'Receive a payment'],
                    'payments.edit' => ['Payments & Ledger', 'Edit payment'],
                    'payments.show' => ['Payments & Ledger', 'Payment receipt'],
                    'customers.khata' => ['Payments & Ledger', 'Customer ledger'],
                    'customers.khata.print' => ['Payments & Ledger', 'Ledger print'],
                    'profile.edit' => ['Account', 'Profile settings'],
                    'users.index' => ['Administration', 'Manage user accounts & roles'],
                    'users.create' => ['Administration', 'Add a new user'],
                    'users.edit' => ['Administration', 'Edit user'],
                    'settings.edit' => ['Administration', 'Company details shown on prints'],
                ];
                [$pageTitle, $pageSub] = $pageTitles[request()->route()?->getName() ?? ''] ?? ['Billing Software', 'Smart Billing Solutions'];
                $userName = auth()->user()->name ?? 'Admin';
                $initials = auth()->user()?->initials() ?? 'A';
                $avatarUrl = auth()->user()?->avatarUrl();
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
                            @if($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $userName }}" class="user-avatar-img">
                            @else
                                <span class="user-avatar">{{ $initials }}</span>
                            @endif
                            <span class="d-none d-sm-block">
                                <span class="user-name d-block">{{ $userName }}</span>
                                <span class="user-role d-block">{{ auth()->user()->roleLabel() }}</span>
                            </span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end user-dropdown" aria-labelledby="userMenuBtn">
                            <li>
                                <div class="dropdown-header">
                                    <div class="d-flex align-items-center gap-2">
                                        @if($avatarUrl)
                                            <img src="{{ $avatarUrl }}" alt="{{ $userName }}" class="user-avatar-img">
                                        @else
                                            <span class="user-avatar">{{ $initials }}</span>
                                        @endif
                                        <div>
                                            <div class="ud-name">{{ $userName }}</div>
                                            <div class="ud-email">{{ auth()->user()->email ?? '' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ url('/') }}">
                                    <i class="fas fa-house"></i> Home
                                </a>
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
                            @if(auth()->user()->isAdmin())
                                <li>
                                    <a class="dropdown-item" href="{{ route('settings.edit') }}">
                                        <i class="fas fa-building"></i> Company Settings
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('users.index') }}">
                                        <i class="fas fa-users-gear"></i> Manage Users
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('backups.index') }}">
                                        <i class="fas fa-database"></i> Backups
                                    </a>
                                </li>
                            @endif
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

    <!-- Live filters (no Filter/Apply buttons) -->
    <script src="{{ asset('js/live-filter.js') }}"></script>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.getElementById('themeSidebar')?.classList.toggle('show');
        });
    </script>
</body>

</html>
