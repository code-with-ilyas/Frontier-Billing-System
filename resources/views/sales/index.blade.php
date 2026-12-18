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
            font-size: 13px; /* smaller */
            white-space: nowrap; /* keep in one line */
            vertical-align: middle;
            padding: 6px 8px;
        }

        .table td {
            vertical-align: middle;
            text-align: center;
            font-weight: 500;
            font-size: 13px; /* smaller */
            white-space: nowrap; /* one line only */
            padding: 6px 8px;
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

        table.table td,
        table.table th {
            color: #000 !important;
        }
    </style>

    <div class="container mt-5">
        <div class="card-custom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold text-dark mb-0"><i class="fas fa-receipt me-2" style="color:#be123c"></i>All Sales</h4>
                <a href="{{ route('sales.create') }}" class="btn btn-gold px-3">
                    <i class="fas fa-plus-circle me-1"></i> Add Sale
                </a>
            </div>

            <!-- Search Bar (server-side) -->
            <form method="GET" action="{{ route('sales.index') }}" class="d-flex align-items-center gap-2 mb-4" id="salesSearchForm">
                <input type="text" id="searchInput" name="search" value="{{ request('search') }}" placeholder="Search by Bill No, Customer, Vehicle, Product...">
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                <table class="table table-bordered table-hover align-middle" id="salesTable">
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Bill No</th>
                            <th>Entry Date</th>
                            <th>Bill Month</th>
                            <th>Bill Year</th>
                            <th>Issue Date</th>
                            <th>Customer</th>
                            <th>Vehicle Number</th>
                            <th>Head</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="salesTableBody">
                        @forelse($sales as $sale)
                            <tr>
                                <td>{{ ($sales->currentPage()-1)*$sales->perPage() + $loop->iteration }}</td>
                                <td>
                                    @if($sale->bill)
                                        <a href="{{ route('bills.show', $sale->bill) }}">{{ $sale->bill->bill_no }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $sale->entry_date ?? '-' }}</td>
                                <td>{{ $sale->bill_month ?? '-' }}</td>
                                <td>{{ $sale->bill_year ?? '-' }}</td>
                                <td>{{ $sale->issue_date ?? '-' }}</td>
                                <td>{{ $sale->display_customer_name }}</td>
                                <td>{{ $sale->display_vehicle_number ?? '-' }}</td>

                                <td>{{ $sale->head->head_name ?? '-' }}</td>
                                <td>{{ $sale->product->product_name ?? '-' }}</td>
                                <td>{{ $sale->quantity ?? 0 }}</td>
                                <td>{{ number_format($sale->rate,2) }}</td>
                                <td>{{ number_format($sale->total_amount ?? ($sale->quantity * $sale->rate),2) }}</td>
                                <td class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('sales.show', $sale->id) }}" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if(auth()->user()->isAdmin())
                                    <a href="{{ route('sales.edit', $sale->id) }}" class="btn btn-sm btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('sales.destroy', $sale->id) }}" method="POST"
                                        onsubmit="return confirm('Are you sure want to delete?');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center fw-bold text-muted">No sales found 💸</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3" id="salesPagination">
                {{ $sales->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>



    <!-- Live search (AJAX, no Search button) -->
    <script>
        (function () {
            const IS_ADMIN = @json(auth()->user()->isAdmin());
            const input = document.getElementById('searchInput');
            const tbody = document.getElementById('salesTableBody');
            const pagination = document.getElementById('salesPagination');
            const form = document.getElementById('salesSearchForm');
            let timer = null;

            function esc(v) {
                return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
            }

            function rowHtml(sale, i) {
                const adminBtns = IS_ADMIN ? `
                    <a href="/sales/${sale.id}/edit" class="btn btn-sm btn-edit"><i class="fas fa-edit"></i></a>
                    <form action="/sales/${sale.id}" method="POST" onsubmit="return confirm('Are you sure want to delete?');" class="d-inline">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm btn-delete"><i class="fas fa-trash"></i></button>
                    </form>` : '';
                return `<tr>
                    <td>${i}</td>
                    <td>${esc(sale.bill_no)}</td>
                    <td>${esc(sale.entry_date)}</td>
                    <td>${esc(sale.bill_month)}</td>
                    <td>${esc(sale.bill_year)}</td>
                    <td>${esc(sale.issue_date)}</td>
                    <td>${esc(sale.customer_name)}</td>
                    <td>${esc(sale.vehicle_number)}</td>
                    <td>${esc(sale.head)}</td>
                    <td>${esc(sale.product)}</td>
                    <td>${esc(sale.quantity)}</td>
                    <td>${esc(sale.rate)}</td>
                    <td>${esc(sale.total_amount)}</td>
                    <td class="d-flex justify-content-center gap-1">
                        <a href="/sales/${sale.id}" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                        ${adminBtns}
                    </td>
                </tr>`;
            }

            function renderPagination(meta, query) {
                if (!meta || meta.last_page <= 1) { pagination.innerHTML = ''; return; }
                let html = '<nav><ul class="pagination">';
                for (let p = 1; p <= meta.last_page; p++) {
                    html += `<li class="page-item ${p === meta.current_page ? 'active' : ''}"><a class="page-link" href="#" data-page="${p}">${p}</a></li>`;
                }
                html += '</ul></nav>';
                pagination.innerHTML = html;
                pagination.querySelectorAll('[data-page]').forEach(a => {
                    a.addEventListener('click', e => { e.preventDefault(); load(parseInt(a.dataset.page)); });
                });
            }

            function load(page) {
                const params = new URLSearchParams({ search: input.value, page: page || 1 });
                tbody.style.opacity = '.45';
                fetch(`{{ route('sales.index') }}?${params.toString()}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.json())
                    .then(data => {
                        tbody.style.opacity = '';
                        if (data.sales.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="14" class="text-center fw-bold text-muted">No sales found</td></tr>';
                        } else {
                            const start = (data.pagination.current_page - 1) * 15;
                            tbody.innerHTML = data.sales.map((s, i) => rowHtml(s, start + i + 1)).join('');
                        }
                        renderPagination(data.pagination);
                        history.replaceState(null, '', `{{ route('sales.index') }}?${params.toString()}`);
                    })
                    .catch(() => { tbody.style.opacity = ''; });
            }

            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(() => load(1), 300);
            });
            form.addEventListener('submit', function (e) { e.preventDefault(); load(1); });
        })();
    </script>
</x-master>
