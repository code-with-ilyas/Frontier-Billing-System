<x-layout>

    <!-- Hero -->
    <header class="home-hero">
        <div class="container px-4 px-lg-5 position-relative" style="z-index:1">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="hero-badge fade-up"><i class="fas fa-receipt"></i> Smart Billing Solutions</span>
                    <h1 class="mt-3 fade-up fade-up-1">Monthly billing, <span class="hl">made effortless</span></h1>
                    <p class="lead mt-3 fade-up fade-up-2">
                        Billing Software turns daily sale entries into professional monthly bills —
                        for customers and vehicles alike. No manual registers, no calculation errors,
                        just clean bills ready to print in seconds.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4 fade-up fade-up-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-hero">
                                <i class="fas fa-gauge-high me-2"></i>Open Dashboard
                            </a>
                            <a href="{{ route('sales.create') }}" class="btn btn-hero-outline">
                                <i class="fas fa-cart-plus me-2"></i>New Sale Entry
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-hero">
                                <i class="fas fa-right-to-bracket me-2"></i>Login to Billing Software
                            </a>
                            <a href="#features" class="btn btn-hero-outline">
                                <i class="fas fa-star me-2"></i>Explore Features
                            </a>
                        @endauth
                    </div>
                    <div class="hero-ticks fade-up fade-up-4">
                        <span><i class="fas fa-check-circle"></i>Monthly bills</span>
                        <span><i class="fas fa-check-circle"></i>Vehicle-wise billing</span>
                        <span><i class="fas fa-check-circle"></i>Instant print</span>
                    </div>
                </div>
                <div class="col-lg-6 fade-up fade-up-2">
                    <!-- Dashboard preview (pure HTML/CSS mock) -->
                    <div class="hero-mock" aria-hidden="true">
                        <div class="hm-bar">
                            <span class="hm-dot" style="background:#e11d48"></span>
                            <span class="hm-dot" style="background:#d97706"></span>
                            <span class="hm-dot" style="background:#059669"></span>
                            <span class="hm-url">billing-software / dashboard</span>
                        </div>
                        <div class="hm-body">
                            <div class="hm-side">
                                <div class="hm-logo"><x-brand-logo variant="icon" /></div>
                                <div class="hm-link on"><i class="fas fa-gauge-high"></i> Dashboard</div>
                                <div class="hm-link"><i class="fas fa-users"></i> Customers</div>
                                <div class="hm-link"><i class="fas fa-boxes-stacked"></i> Products</div>
                                <div class="hm-link"><i class="fas fa-receipt"></i> Sales</div>
                                <div class="hm-link"><i class="fas fa-chart-column"></i> Reports</div>
                            </div>
                            <div class="hm-main">
                                <div class="hm-title">Dashboard</div>
                                <div class="hm-stats">
                                    <div class="hm-stat"><b>Rs 84,200</b><span>Today's Sales</span></div>
                                    <div class="hm-stat"><b>36</b><span>Today's Bills</span></div>
                                    <div class="hm-stat"><b>Rs 12,450</b><span>Outstanding</span></div>
                                    <div class="hm-stat"><b>128</b><span>Total Customers</span></div>
                                </div>
                                <div class="hm-chart">
                                    <h6>Last 7 Days Sale</h6>
                                    <div class="hm-bars">
                                        <i style="height:42%"></i><i style="height:58%"></i><i style="height:36%"></i>
                                        <i style="height:71%"></i><i style="height:52%"></i><i style="height:84%"></i>
                                        <i class="gold" style="height:100%"></i>
                                    </div>
                                </div>
                                <div class="hm-bill">
                                    <span><span class="inv">INV-1043</span> · Al-Madina Store</span>
                                    <span class="amt">Rs 4,820</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Stats strip -->
    <div class="stats-strip">
        <div class="container px-4 px-lg-5">
            <div class="row">
                <div class="col-6 col-lg-3">
                    <div class="ss-item">
                        <span class="ss-ico"><i class="fas fa-file-invoice"></i></span>
                        <div><div class="ss-num">Monthly Bills</div><div class="ss-label">Customer-wise, print-ready</div></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="ss-item">
                        <span class="ss-ico"><i class="fas fa-truck"></i></span>
                        <div><div class="ss-num">Vehicle-wise Billing</div><div class="ss-label">A separate account for every vehicle</div></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="ss-item">
                        <span class="ss-ico"><i class="fas fa-bolt"></i></span>
                        <div><div class="ss-num">Instant Print</div><div class="ss-label">A professional bill in seconds</div></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="ss-item">
                        <span class="ss-ico"><i class="fas fa-clock-rotate-left"></i></span>
                        <div><div class="ss-num">Saved Bill History</div><div class="ss-label">Reprint anytime, same number</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features -->
    <section id="features" class="py-5">
        <div class="container px-4 px-lg-5 py-4">
            <div class="text-center mb-5">
                <span class="section-kicker">Features</span>
                <h2 class="section-title">Everything your billing desk needs</h2>
                <p class="section-sub">One professional system for daily entries, monthly bills and reports.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-file-invoice"></i></div>
                        <h5>Monthly Customer Bills</h5>
                        <p>Generate complete monthly bills for every customer from daily sale entries — sequential bill numbers, ready to print and share.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-truck"></i></div>
                        <h5>Vehicle-wise Billing</h5>
                        <p>Track sales by vehicle number and produce date-filtered vehicle bills for transport and delivery businesses.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-cart-plus"></i></div>
                        <h5>Fast Sale Entry</h5>
                        <p>Quick daily sale entry with heads, products, quantities and rates — totals calculated automatically, saved safely in one go.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-clock-rotate-left"></i></div>
                        <h5>Saved Bills &amp; Reprint</h5>
                        <p>Every generated bill is stored on the server with its own number — search it anytime and reprint the exact same bill.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-chart-column"></i></div>
                        <h5>Reports</h5>
                        <p>Daily bill reports, heads &amp; products reports and a live dashboard with sales stats, charts and top customers.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-shield-halved"></i></div>
                        <h5>Secure Login</h5>
                        <p>Every business screen sits behind a protected login — your billing data stays private and safe from unauthorized access.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section id="how-it-works" class="py-5" style="background:#fff">
        <div class="container px-4 px-lg-5 py-4">
            <div class="text-center mb-5">
                <span class="section-kicker">How It Works</span>
                <h2 class="section-title">From daily entry to printed bill</h2>
                <p class="section-sub">Three simple steps — no registers, no manual totals.</p>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="how-step">
                        <div class="step-num">1</div>
                        <h5 class="fw-bold" style="color:#4c0519">Sale Entry</h5>
                        <p class="text-muted mb-0">Add the day's sales against customer, vehicle, head and product — rates and totals fill in automatically.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="how-step">
                        <div class="step-num">2</div>
                        <h5 class="fw-bold" style="color:#4c0519">Bill Generate</h5>
                        <p class="text-muted mb-0">Pick the customer or vehicle and the date range — the bill is prepared instantly with its own INV number.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="how-step">
                        <div class="step-num">3</div>
                        <h5 class="fw-bold" style="color:#4c0519">Print &amp; Save</h5>
                        <p class="text-muted mb-0">Print a clean, professional bill. It stays in Saved Bills history for reprints with the same number.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Closing CTA -->
    <section class="py-5">
        <div class="container px-4 px-lg-5 py-3">
            <div class="home-cta">
                <span class="hero-badge mb-3"><i class="fas fa-receipt"></i> Billing Software</span>
                <h2 class="fw-bold">Ready to simplify your billing?</h2>
                <p class="mb-4" style="color:#fecdd3">Login and start generating professional bills in minutes.</p>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-hero"><i class="fas fa-gauge-high me-2"></i>Open Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-hero"><i class="fas fa-right-to-bracket me-2"></i>Login Now</a>
                @endauth
            </div>
        </div>
    </section>

</x-layout>
