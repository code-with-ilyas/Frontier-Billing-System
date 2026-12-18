<x-master>

    <div class="dash-welcome">
        <h2><i class="fas fa-gauge-high me-2"></i>Welcome to Billing Software</h2>
        <p>Smart Billing Solutions — record daily sales, generate monthly bills and print professional reports from one place.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('sales.create') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-cart-plus"></i></div>
                <h5>New Sale Entry</h5>
                <p>Add today's sale against customer, vehicle and product.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('customers.index') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-users"></i></div>
                <h5>Customers</h5>
                <p>View and manage your customer list.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('sales.report') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-file-invoice"></i></div>
                <h5>Generate Customer Bill</h5>
                <p>Prepare and print monthly customer bills.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('vehicle.bills') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-truck"></i></div>
                <h5>Vehicle Bills</h5>
                <p>Generate bills by vehicle name and date range.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('products.index') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-boxes-stacked"></i></div>
                <h5>Products</h5>
                <p>Manage products, heads, units and prices.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('sales.index') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-receipt"></i></div>
                <h5>Sales List</h5>
                <p>Review, edit and manage recorded sales.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('saved.bills') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-clock-rotate-left"></i></div>
                <h5>Saved Bills</h5>
                <p>Open generated bill history for reprints.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('heads.report') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-chart-column"></i></div>
                <h5>Reports</h5>
                <p>Heads &amp; products reports and daily bill reports.</p>
            </a>
        </div>
    </div>

</x-master>
