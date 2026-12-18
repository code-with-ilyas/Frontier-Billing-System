<x-master>
    <div class="container mt-4">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center rounded-top py-2">
                <h5 class="mb-0 fw-bold">CUSTOMERS LIST</h5>
            </div>
            <br>

            @if(session('success'))
                <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger text-center fw-bold shadow-sm">{{ session('error') }}</div>
            @endif

            <!-- Search Bar (Live AJAX) -->
            <div class="mb-4">
                <div class="d-flex align-items-center bg-white shadow rounded-pill px-3 py-2"
                    style="border: 2px solid #f3d7de; backdrop-filter: blur(6px);">

                    <!-- Search Icon -->
                    <i class="fas fa-search me-2" style="color: #be123c; font-size:18px;"></i>

                    <!-- Input -->
                    <input type="text" id="searchInput"
                        class="form-control border-0 bg-transparent"
                        style="box-shadow: none; font-size: 16px; color:#343a40;"
                        placeholder="Search by Customer Name or ID Number...">
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered align-middle mb-0">
                        <thead class="bg-primary text-dark">
                            <tr>
                                <th>S.No</th>
                                <th>Customer Name</th>
                                <th>Description</th>
                                <th>Starting Date</th>
                                <th class="text-end">Outstanding</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="customersTableBody" class="text-dark">
                            @forelse ($customers as $customer)
                            <tr>
                                <td>{{ ($customers->currentPage() - 1) * $customers->perPage() + $loop->iteration }}</td>
                                <td>{{ $customer->customer_name }}</td>
                                <td>{{ $customer->description ?? '-' }}</td>
                                <td>{{ $customer->starting_date ?? '-' }}</td>
                                <td class="text-end fw-bold">
                                    @if($customer->baqaya_amount > 0)
                                        <span style="color:#be123c">Rs {{ number_format($customer->baqaya_amount, 2) }}</span>
                                    @elseif($customer->baqaya_amount < 0)
                                        <span style="color:#15803d">Advance Rs {{ number_format(abs($customer->baqaya_amount), 2) }}</span>
                                    @else
                                        <span style="color:#15803d">Clear</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('customers.khata', $customer->id) }}" class="btn btn-primary btn-sm">Ledger</a>
                                    <a href="{{ route('payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-success btn-sm">Payment</a>
                                    <a href="{{ route('customers.show', $customer->id) }}" class="btn btn-info btn-sm">Show</a>
                                    @if(auth()->user()->isAdmin())
                                    <a href="{{ route('customers.edit', $customer->id) }}" class="btn btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('customers.destroy', $customer->id) }}" method="POST" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure to delete this customer?')">
                                            Delete
                                        </button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">No customers found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pagination Links -->
        <div class="mt-3" id="paginationContainer">
            {{ $customers->links('pagination::bootstrap-5') }}
        </div>
    </div>

    <style>
        table.table td,
        table.table th {
            color: #000 !important;
        }
    </style>

    <!-- ✅ Live Search Script -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const IS_ADMIN = @json(auth()->user()->isAdmin());
            const searchInput = document.getElementById("searchInput");
            const tableBody = document.getElementById("customersTableBody");
            const paginationContainer = document.getElementById("paginationContainer");
            const csrfToken = "{{ csrf_token() }}";

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch];
                });
            }

            let timer;
            searchInput.addEventListener("keyup", function () {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    fetch(`{{ route('customers.index') }}?search=${encodeURIComponent(searchInput.value)}`, {
                        headers: { "X-Requested-With": "XMLHttpRequest" }
                    })
                    .then(res => res.json())
                    .then(data => {
                        tableBody.innerHTML = "";
                        if (data.customers.length > 0) {
                            let serial = 1; // Start serial at 1 for search results
                            data.customers.forEach(customer => {
                                const baqaya = parseFloat(customer.baqaya_amount ?? 0);
                                const baqayaHtml = baqaya > 0
                                    ? `<span style="color:#be123c">Rs ${baqaya.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`
                                    : (baqaya < 0
                                        ? `<span style="color:#15803d">Advance Rs ${Math.abs(baqaya).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`
                                        : `<span style="color:#15803d">Clear</span>`);
                                tableBody.innerHTML += `
                                    <tr>
                                        <td>${serial++}</td>
                                        <td>${escapeHtml(customer.customer_name)}</td>
                                        <td>${escapeHtml(customer.description ?? '-')}</td>
                                        <td>${escapeHtml(customer.starting_date ?? '-')}</td>
                                        <td class="text-end fw-bold">${baqayaHtml}</td>
                                        <td class="text-center text-nowrap">
                                            <a href="/customers/${customer.id}/khata" class="btn btn-primary btn-sm">Ledger</a>
                                            <a href="/payments/create?customer_id=${customer.id}" class="btn btn-success btn-sm">Payment</a>
                                            <a href="/customers/${customer.id}" class="btn btn-info btn-sm">Show</a>
                                            ${IS_ADMIN ? `<a href="/customers/${customer.id}/edit" class="btn btn-warning btn-sm">Edit</a>
                                            <form action="/customers/${customer.id}" method="POST" class="d-inline">
                                                <input type="hidden" name="_token" value="${csrfToken}">
                                                <input type="hidden" name="_method" value="DELETE">
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Are you sure to delete this customer?')">
                                                    Delete
                                                </button>
                                            </form>` : ''}
                                        </td>
                                    </tr>
                                `;
                            });
                            if (data.pagination) {
                                paginationContainer.innerHTML = data.pagination;
                            }
                        } else {
                            tableBody.innerHTML = `
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No customers found</td>
                                </tr>
                            `;
                        }
                    });
                }, 400); // debounce 400ms
            });
        });
    </script>
</x-master>
