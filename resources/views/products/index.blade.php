<x-master>
    <style>
        body {
            background: linear-gradient(135deg, #fff9c4, #ffecb3);
        }

        .card-custom {
            background: linear-gradient(145deg, #fff8dc, #ffe082);
            border-radius: 1rem;
            border: 2px solid #b38b00;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            padding: 1.5rem;
        }

        .table th {
            background-color: #f9e79f;
            color: #5a4d00;
            text-align: center;
            font-weight: 700;
        }

        .table td {
            vertical-align: middle;
            text-align: center;
            font-weight: 500;
        }

        .btn-gold {
            background: linear-gradient(135deg, #ffc107, #ffdb58);
            color: #000;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-gold:hover {
            background: linear-gradient(135deg, #ffcd38, #f5b700);
            transform: scale(1.05);
        }

        .btn-edit {
            background: linear-gradient(135deg, #28a745, #a8e063);
            color: #fff;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            transition: 0.3s ease;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #2ecc71, #7dff8c);
            transform: scale(1.05);
        }

        .btn-delete {
            background: linear-gradient(135deg, #e74c3c, #ff7675);
            color: #fff;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            transition: 0.3s ease;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #ff3d3d, #ff6f61);
            transform: scale(1.05);
        }

        .table-hover tbody tr:hover {
            background-color: #fff9c4;
        }

        .pagination {
            justify-content: center;
        }

        .pagination .page-item.active .page-link {
            background-color: #b38b00;
            border-color: #b38b00;
        }

        /* 🔍 Search Bar Styling */
        #searchInput {
            width: 280px;
            border-radius: 8px;
            border: 2px solid #b38b00;
            padding: 6px 10px;
            outline: none;
            transition: 0.3s ease;
        }

        #searchInput:focus {
            box-shadow: 0 0 8px rgba(179, 139, 0, 0.5);
        }

        #filterSelect {
            border-radius: 8px;
            border: 2px solid #b38b00;
            padding: 6px 10px;
            outline: none;
            background: white;
            transition: 0.3s ease;
        }

        #filterSelect:focus {
            box-shadow: 0 0 8px rgba(179, 139, 0, 0.5);
        }
    </style>

    <div class="container mt-5">
        <div class="card-custom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold text-dark mb-0"><i class="fas fa-boxes-stacked me-2" style="color:#be123c"></i>Products List</h4>
                @if(auth()->user()->isAdmin())
                <a href="{{ route('products.create') }}" class="btn btn-gold px-3">
                    <i class="fas fa-plus-circle me-1"></i> Add Product
                </a>
                @endif
            </div>

            <!-- Search + Filter (server-side) -->
            <form method="GET" action="{{ route('products.index') }}" class="d-flex align-items-center gap-2 mb-4" id="productSearchForm">
                <input type="text" id="searchInput" name="search" value="{{ request('search') }}" placeholder="Search products...">
                <select id="filterSelect" name="filter">
                    <option value="all" @selected(request('filter', 'all') === 'all')>All</option>
                    <option value="head" @selected(request('filter') === 'head')>Head</option>
                    <option value="product" @selected(request('filter') === 'product')>Product</option>
                    <option value="manufacture" @selected(request('filter') === 'manufacture')>Manufacture</option>
                    <option value="units" @selected(request('filter') === 'units')>Units</option>
                    <option value="price" @selected(request('filter') === 'price')>Price</option>
                </select>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>
            </form>

            @if(session('success'))
                <div class="alert alert-success text-center fw-bold shadow-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger text-center fw-bold shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle" id="productsTable">
                    <thead>
                        <tr>
                            <th>S. No.</th>
                            <th>Head</th>
                            <th>Product Name</th>
                            <th>Manufacture</th>
                            <th>Units</th>
                            <th>Price</th>
                           
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        @include('products.partials.table')
                    </tbody>
                </table>
            </div>

            <div class="mt-3" id="paginationContainer">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <!-- Server-side live search (AJAX partial) -->
    <script>
        const searchInput = document.getElementById('searchInput');
        const filterSelect = document.getElementById('filterSelect');
        const tableBody = document.getElementById('productsTableBody');
        const paginationContainer = document.getElementById('paginationContainer');
        let timer;

        function runSearch() {
            const params = new URLSearchParams({
                search: searchInput.value,
                filter: filterSelect.value
            });
            fetch(`{{ route('products.index') }}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(response => response.json())
                .then(data => {
                    tableBody.innerHTML = data.table;
                    paginationContainer.innerHTML = data.pagination;
                });
        }

        searchInput.addEventListener('keyup', function () {
            clearTimeout(timer);
            timer = setTimeout(runSearch, 300);
        });
        filterSelect.addEventListener('change', runSearch);
        document.getElementById('productSearchForm').addEventListener('submit', function (e) {
            e.preventDefault();
            runSearch();
        });
        paginationContainer.addEventListener('click', function (e) {
            const link = e.target.closest('.pagination a');
            if (!link) return;
            e.preventDefault();
            fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(response => response.json())
                .then(data => {
                    tableBody.innerHTML = data.table;
                    paginationContainer.innerHTML = data.pagination;
                });
        });
    </script>

    <style>
        table.table td, table.table th {
            color: #000 !important;
        }
    </style>
</x-master>
