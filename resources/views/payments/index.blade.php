<x-master>
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-1" style="color:#4c0519">Payments</h3>
                <p class="text-muted mb-0">All received payments — receipts, edits and ledgers from here.</p>
            </div>
            <a href="{{ route('payments.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Receive Payment
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('payments.index') }}" class="card border-0 shadow-sm rounded-3 mb-3" data-live-filter data-live-target="#paymentsResults">
            <div class="card-body py-2">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1">Search (Customer / Receipt No)</label>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="e.g. Ramzan or receipt number">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold small mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold small mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-auto">
                        @if(request()->hasAny(['search', 'from_date', 'to_date']))
                            <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div id="paymentsResults">
            @include('payments.partials.results')
        </div>
    </div>
</x-master>
