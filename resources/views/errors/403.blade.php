<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Denied — Billing Software</title>
    <x-brand-favicon />
    <link href="{{ asset('admin_assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5 text-center">
                <div class="card border-0 shadow-sm rounded-3 p-4">
                    <div class="mb-3">
                        <x-brand-logo variant="icon" />
                    </div>
                    <h2 class="fw-bold" style="color:#4c0519">Access Denied</h2>
                    <p class="text-muted">{{ $exception?->getMessage() ?: 'You do not have permission to perform this action. Please contact your administrator.' }}</p>
                    <div class="d-flex justify-content-center gap-2 mt-2">
                        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Go Back</a>
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
