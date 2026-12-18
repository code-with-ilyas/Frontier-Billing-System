<x-master>
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center rounded-top py-2">
                        <h5 class="mb-0 text-dark fw-bold">COMPANY SETTINGS</h5>
                        <a href="{{ route('dashboard') }}" class="btn btn-danger btn-sm fw-bold">CLOSE</a>
                    </div>
                    <div class="card-body p-3">
                        <p class="text-muted small">These details appear on every print — bills, receipts, ledger and reports — and in WhatsApp reminders.</p>
                        @if(session('success'))
                            <div class="alert alert-success fw-bold">{{ session('success') }}</div>
                        @endif
                        <form action="{{ route('settings.update') }}" method="POST">
                            @csrf @method('PUT')
                            <div class="mb-3">
                                <label class="form-label fw-bold">Business Name</label>
                                <input type="text" name="business_name" class="form-control" value="{{ old('business_name', $settings->business_name) }}" required>
                                @error('business_name') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Address</label>
                                <input type="text" name="address" class="form-control" value="{{ old('address', $settings->address) }}" placeholder="Shop address shown on bills">
                                @error('address') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $settings->phone) }}" placeholder="03xx-xxxxxxx">
                                    @error('phone') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email', $settings->email) }}" placeholder="shop@example.com">
                                    @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Bill Footer Note</label>
                                <input type="text" name="bill_footer" class="form-control" value="{{ old('bill_footer', $settings->bill_footer) }}" placeholder="Thank you for your business">
                                <div class="form-text">Printed at the bottom of bills and receipts.</div>
                                @error('bill_footer') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="d-grid mt-3">
                                <button type="submit" class="btn btn-success rounded-pill fw-bold">SAVE SETTINGS</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-master>
