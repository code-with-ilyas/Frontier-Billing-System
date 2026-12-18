<section>
    <header class="profile-section-head">
        <h3><i class="fas fa-id-card me-2"></i>Profile Information</h3>
        <p>Update your account's profile information and email address.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label fw-bold">Name</label>
                <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
                @error('name')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label fw-bold">Email Address</label>
                <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="username">
                @error('email')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="mt-2">
                        <p class="small text-muted mb-1">Your email address is unverified.</p>
                        <button form="send-verification" class="btn btn-link btn-sm p-0 fw-bold" style="color:#be123c">
                            Click here to re-send the verification email.
                        </button>
                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-2 fw-bold small text-success">A new verification link has been sent to your email address.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-4 d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-primary fw-bold px-4">
                <i class="fas fa-floppy-disk me-2"></i>Save Changes
            </button>
            @if (session('status') === 'profile-updated')
                <span class="text-success fw-bold small"><i class="fas fa-circle-check me-1"></i>Saved.</span>
            @endif
        </div>
    </form>
</section>
