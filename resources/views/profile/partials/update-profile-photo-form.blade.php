<section>
    <header class="profile-section-head">
        <h3><i class="fas fa-image me-2"></i>Profile Photo</h3>
        <p>Upload a photo for your account. It will appear in the top bar and on this page. JPG, PNG or WebP, maximum 2&nbsp;MB — the image is cropped to a square automatically.</p>
    </header>

    <div class="d-flex flex-wrap align-items-start gap-4">
        <div class="profile-photo-preview-wrap">
            @if($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="profile-photo-preview" id="avatarPreview">
            @else
                <span class="profile-photo-preview profile-photo-preview-initials" id="avatarPreviewInitials">{{ $user->initials() }}</span>
                <img src="" alt="Preview" class="profile-photo-preview d-none" id="avatarPreview">
            @endif
            <div class="profile-photo-preview-label">Preview</div>
        </div>

        <div class="flex-grow-1" style="min-width:260px">
            <form method="post" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data">
                @csrf
                <label for="avatarInput" class="form-label fw-bold">Choose a photo</label>
                <input id="avatarInput" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('avatar', 'avatar') is-invalid @enderror">
                @error('avatar', 'avatar')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text">Recommended: a clear square photo of at least 256×256 pixels.</div>

                <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="fas fa-upload me-2"></i>Upload Photo
                    </button>
                    @if (session('status') === 'avatar-updated')
                        <span class="text-success fw-bold small"><i class="fas fa-circle-check me-1"></i>Photo updated.</span>
                    @endif
                </div>
            </form>

            @if($user->avatarUrl())
                <form method="post" action="{{ route('profile.avatar.destroy') }}" class="mt-3" onsubmit="return confirm('Remove your profile photo?');">
                    @csrf
                    @method('delete')
                    <button type="submit" class="btn btn-outline-danger fw-bold">
                        <i class="fas fa-trash-can me-2"></i>Remove Photo
                    </button>
                    @if (session('status') === 'avatar-removed')
                        <span class="text-success fw-bold small ms-2"><i class="fas fa-circle-check me-1"></i>Photo removed.</span>
                    @endif
                </form>
            @endif
        </div>
    </div>

    <script>
        document.getElementById('avatarInput')?.addEventListener('change', function (event) {
            var file = event.target.files && event.target.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                var preview = document.getElementById('avatarPreview');
                var initials = document.getElementById('avatarPreviewInitials');
                if (preview) {
                    preview.src = e.target.result;
                    preview.classList.remove('d-none');
                }
                if (initials) initials.classList.add('d-none');
                var headerImg = document.getElementById('headerAvatarImg');
                if (headerImg) headerImg.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    </script>
</section>
