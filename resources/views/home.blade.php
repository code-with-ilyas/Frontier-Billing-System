<x-layout>

    <!-- Hero -->
    <header class="home-hero">
        <div class="container px-4 px-lg-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="badge rounded-pill px-3 py-2 mb-3" style="background:rgba(255,255,255,.16);color:#ffe4e6">
                        <i class="fas fa-receipt me-1"></i> Smart Billing Solutions
                    </span>
                    <h1>Billing Software for fast, accurate monthly billing</h1>
                    <p class="lead mt-3">
                        Manage customers, vehicles, heads and products in one place. Record daily sales,
                        generate monthly customer and vehicle bills, and print clean reports — without manual registers.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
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
                    <div class="d-flex flex-wrap gap-4 mt-4 small" style="color:#fecdd3">
                        <span><i class="fas fa-check-circle me-1"></i> Monthly bills</span>
                        <span><i class="fas fa-check-circle me-1"></i> Vehicle-wise billing</span>
                        <span><i class="fas fa-check-circle me-1"></i> Print-ready reports</span>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="hero-logo">
                        <x-brand-logo variant="full" />
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Features -->
    <section id="features" class="py-5">
        <div class="container px-4 px-lg-5 py-3">
            <div class="text-center mb-5">
                <h2 class="section-title">Everything your billing desk needs</h2>
                <p class="section-sub">One professional system for daily entries, monthly bills and reports.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-file-invoice"></i></div>
                        <h5>Monthly Customer Bills</h5>
                        <p>Generate complete monthly bills for every customer from daily sale entries, ready to print and share.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-truck"></i></div>
                        <h5>Vehicle-wise Billing</h5>
                        <p>Track sales by vehicle number and produce vehicle bills for transport and delivery businesses.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-cart-plus"></i></div>
                        <h5>Sales Entry</h5>
                        <p>Quick daily sale entry with heads, products, quantities and rates — totals calculated automatically.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="fc-icon"><i class="fas fa-chart-column"></i></div>
                        <h5>Reports &amp; Saved Bills</h5>
                        <p>Daily bill reports, heads &amp; products reports, and saved bill history for easy reprints.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section id="how-it-works" class="py-5" style="background:#fff">
        <div class="container px-4 px-lg-5 py-3">
            <div class="text-center mb-5">
                <h2 class="section-title">How it works</h2>
                <p class="section-sub">From daily entry to printed bill in three simple steps.</p>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="step-num">1</div>
                    <h5 class="fw-bold" style="color:#4c0519">Sale Entry</h5>
                    <p class="text-muted">Add the day's sales against customer, vehicle, head and product.</p>
                </div>
                <div class="col-md-4">
                    <div class="step-num">2</div>
                    <h5 class="fw-bold" style="color:#4c0519">Bill Generate</h5>
                    <p class="text-muted">Pick the customer or vehicle and month — the bill is prepared instantly.</p>
                </div>
                <div class="col-md-4">
                    <div class="step-num">3</div>
                    <h5 class="fw-bold" style="color:#4c0519">Print</h5>
                    <p class="text-muted">Print a clean, professional bill and keep it in saved bill history.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA + Contact -->
    <section id="contact" class="py-5">
        <div class="container px-4 px-lg-5 py-3">
            <div class="home-cta mb-5">
                <h2 class="fw-bold">Ready to simplify your billing?</h2>
                <p class="mb-4" style="color:#fecdd3">Login and start generating professional bills in minutes.</p>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-hero"><i class="fas fa-gauge-high me-2"></i>Open Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-hero"><i class="fas fa-right-to-bracket me-2"></i>Login Now</a>
                @endauth
            </div>

            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="fc-icon mx-auto"><i class="fas fa-map-marker-alt"></i></div>
                        <h5>Address</h5>
                        <p>Gulbahar # 3 Near Haji Camp Adda</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="fc-icon mx-auto"><i class="fas fa-envelope"></i></div>
                        <h5>Email</h5>
                        <p><a href="mailto:net3ilyas@gmail.com" class="text-decoration-none">net3ilyas@gmail.com</a></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="fc-icon mx-auto"><i class="fas fa-phone"></i></div>
                        <h5>Phone</h5>
                        <p>0349 7871912</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-layout>
