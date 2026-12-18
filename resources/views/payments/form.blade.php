<x-master>
    <div class="container py-4">
        <h3 class="fw-bold mb-1" style="color:#4c0519">{{ $payment ? 'Edit Payment — '.$payment->receipt_no : 'Receive Payment' }}</h3>
        <p class="text-muted mb-3">Choose a customer and enter the amount — the outstanding balance updates automatically.</p>

        @if($errors->any())
            <div class="alert alert-danger shadow-sm">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card dash-card border-0 shadow-sm">
                    <div class="card-header"><h5>Payment Details</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ $payment ? route('payments.update', $payment) : route('payments.store') }}" id="paymentForm">
                            @csrf
                            @if($payment) @method('PUT') @endif

                            <div class="mb-3">
                                <label class="form-label fw-bold">Customer</label>
                                <select name="customer_id" id="customerSelect" class="form-select" required>
                                    <option value="">— Select customer —</option>
                                    @foreach($customers as $option)
                                        <option value="{{ $option['id'] }}"
                                            @selected(old('customer_id', $selectedCustomerId) == $option['id'])>
                                            {{ $option['name'] }}{{ $option['baqaya'] > 0 ? ' — Outstanding Rs '.number_format($option['baqaya'], 2) : ($option['baqaya'] < 0 ? ' — Advance Rs '.number_format(abs($option['baqaya']), 2) : ' — Clear') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Amount (Rs)</label>
                                    <input type="number" name="amount" id="amountInput" step="0.01" min="0.01"
                                        class="form-control form-control-lg fw-bold" placeholder="0.00"
                                        value="{{ old('amount', $payment?->amount) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Date</label>
                                    <input type="date" name="payment_date" class="form-control form-control-lg"
                                        value="{{ old('payment_date', $payment ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="form-label fw-bold">Method</label>
                                <div class="d-flex gap-2 flex-wrap" id="methodGroup">
                                    @foreach(\App\Models\Payment::METHODS as $value => $label)
                                        <input type="radio" class="btn-check" name="method" id="method-{{ $value }}" value="{{ $value }}"
                                            @checked(old('method', $payment?->method ?? 'cash') === $value)>
                                        <label class="btn btn-outline-primary px-4" for="method-{{ $value }}">{{ $label }}</label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="form-label fw-bold">Note (optional)</label>
                                <input type="text" name="note" class="form-control" maxlength="500"
                                    placeholder="e.g. December bill installment"
                                    value="{{ old('note', $payment?->note) }}">
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-1"></i> {{ $payment ? 'Update Payment' : 'Save Payment + Print Receipt' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card dash-card border-0 shadow-sm">
                    <div class="card-header"><h5>Summary — before saving</h5></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between py-2 border-bottom border-dashed">
                            <span>Current outstanding</span>
                            <strong id="previewCurrent">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom border-dashed">
                            <span>This payment</span>
                            <strong id="previewAmount">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom border-dashed">
                            <span>Oldest bills clear first (FIFO)</span>
                            <strong id="previewFifo" class="text-end">—</strong>
                        </div>
                        <div class="text-center rounded-3 p-3 mt-3" style="background:#fff1f2">
                            <div class="small fw-bold" style="color:#881337" id="previewAfterLabel">BALANCE AFTER PAYMENT</div>
                            <div class="fw-bold" style="font-size:1.7rem;color:#be123c" id="previewAfter">—</div>
                        </div>
                        <div class="alert mt-3 mb-0" style="background:#fff7f8;border:1px dashed #fda4af;color:#881337" id="previewHint">
                            If the amount exceeds the outstanding balance, the extra becomes an <strong>advance</strong> and adjusts against the next bill automatically. The receipt prints the new balance so the customer can see it clearly.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const customers = @json(collect($customers)->keyBy('id'));
            const editing = @json($payment ? ['customer_id' => $payment->customer_id, 'amount' => (float) $payment->amount] : null);
            const select = document.getElementById('customerSelect');
            const amountInput = document.getElementById('amountInput');
            const elCurrent = document.getElementById('previewCurrent');
            const elAmount = document.getElementById('previewAmount');
            const elFifo = document.getElementById('previewFifo');
            const elAfter = document.getElementById('previewAfter');
            const elAfterLabel = document.getElementById('previewAfterLabel');
            const elHint = document.getElementById('previewHint');

            function fmt(n) {
                return 'Rs ' + Number(n || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }

            function update() {
                const customer = customers[select.value];
                const amount = parseFloat(amountInput.value) || 0;

                if (!customer) {
                    elCurrent.textContent = '—';
                    elAmount.textContent = amount > 0 ? '− ' + fmt(amount) : '—';
                    elFifo.textContent = '—';
                    elAfter.textContent = '—';
                    elAfterLabel.textContent = 'BALANCE AFTER PAYMENT';
                    return;
                }

                // When editing, the stored baqaya already includes this
                // payment — add it back so the preview shows the true
                // "before" figure.
                const isEditingThis = editing && String(editing.customer_id) === String(select.value);
                const baqaya = (parseFloat(customer.baqaya) || 0) + (isEditingThis ? editing.amount : 0);
                elCurrent.textContent = baqaya < 0 ? 'Advance ' + fmt(Math.abs(baqaya)) : fmt(baqaya);
                elAmount.textContent = amount > 0 ? '− ' + fmt(amount) : '—';

                // FIFO preview: which unpaid bills this payment clears.
                let left = amount;
                const cleared = [];
                let partial = null;
                if (isEditingThis) {
                    elFifo.textContent = 'Ledger will recalculate after edit';
                } else {
                (customer.unpaid || []).forEach(function (bill) {
                    if (left <= 0) return;
                    if (left >= bill.remaining) {
                        cleared.push(bill.no);
                        left -= bill.remaining;
                    } else {
                        partial = bill.no;
                        left = 0;
                    }
                });
                }

                if (isEditingThis) {
                    // FIFO text already set above.
                } else if (amount <= 0) {
                    elFifo.textContent = '—';
                } else if (cleared.length === 0 && !partial) {
                    elFifo.textContent = 'No unpaid bills — will become advance';
                } else {
                    let text = cleared.length ? cleared.join(', ') + ' clear' : '';
                    if (partial) text += (text ? ' · ' : '') + partial + ' partial';
                    elFifo.textContent = text;
                }

                const after = baqaya - amount;
                if (amount > 0 && after < 0) {
                    elAfterLabel.textContent = 'ADVANCE AFTER PAYMENT';
                    elAfter.textContent = fmt(Math.abs(after));
                    elAfter.style.color = '#15803d';
                    elHint.innerHTML = 'This amount exceeds the outstanding balance — <strong>' + fmt(Math.abs(after)) + ' advance</strong> will be created and adjusted against the next bill.';
                } else {
                    elAfterLabel.textContent = 'BALANCE AFTER PAYMENT';
                    elAfter.textContent = amount > 0 || baqaya !== 0 ? fmt(Math.max(after, 0)) : fmt(baqaya);
                    elAfter.style.color = after > 0 ? '#be123c' : '#15803d';
                    elHint.innerHTML = 'If the amount exceeds the outstanding balance, the extra becomes an <strong>advance</strong> and adjusts against the next bill automatically. The receipt prints the new balance so the customer can see it clearly.';
                }
            }

            select.addEventListener('change', update);
            amountInput.addEventListener('input', update);
            update();
        })();
    </script>
</x-master>
