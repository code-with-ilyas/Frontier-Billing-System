<x-master>
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center rounded-top py-2">
                        <h5 class="mb-0 text-dark fw-bold">EDIT USER</h5>
                        <a href="{{ route('users.index') }}" class="btn btn-danger btn-sm fw-bold">CLOSE</a>
                    </div>
                    <div class="card-body p-3">
                        @if(session('error'))
                            <div class="alert alert-danger fw-bold">{{ session('error') }}</div>
                        @endif
                        <form action="{{ route('users.update', $user) }}" method="POST">
                            @csrf @method('PUT')
                            @include('users.form')
                            <div class="d-grid mt-3">
                                <button type="submit" class="btn btn-success rounded-pill fw-bold">SAVE CHANGES</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-master>
