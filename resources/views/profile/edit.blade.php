<x-master>
    <div class="profile-page">
        {{-- ===== Profile header card ===== --}}
        <div class="card profile-header-card shadow-sm mb-4">
            <div class="profile-banner"></div>
            <div class="profile-header-body">
                <div class="profile-avatar-wrap">
                    @if($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="profile-avatar-img" id="headerAvatarImg">
                    @else
                        <span class="profile-avatar-initials" id="headerAvatarInitials">{{ $user->initials() }}</span>
                    @endif
                    <button type="button" class="profile-camera-btn" id="cameraBtn" title="Change profile photo" aria-label="Change profile photo">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                <div class="profile-header-info">
                    <h2 class="profile-name">{{ $user->name }}</h2>
                    <div class="profile-email"><i class="fas fa-envelope me-1"></i>{{ $user->email }}</div>
                    <div class="profile-badges">
                        <span class="profile-badge badge-role"><i class="fas fa-user-shield me-1"></i>Administrator</span>
                        <span class="profile-badge"><i class="fas fa-calendar-check me-1"></i>Member since {{ $user->created_at?->format('d M Y') }}</span>
                        @if($user->hasVerifiedEmail())
                            <span class="profile-badge badge-verified"><i class="fas fa-circle-check me-1"></i>Email verified</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Status alerts ===== --}}
        @if(session('status') === 'profile-updated')
            <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-circle-check me-2"></i>Profile information saved successfully.</div>
        @elseif(session('status') === 'password-updated')
            <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-circle-check me-2"></i>Password updated successfully.</div>
        @elseif(session('status') === 'avatar-updated')
            <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-circle-check me-2"></i>Profile photo updated successfully.</div>
        @elseif(session('status') === 'avatar-removed')
            <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-circle-check me-2"></i>Profile photo removed.</div>
        @elseif(session('status') === 'verification-link-sent')
            <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-circle-check me-2"></i>A new verification link has been sent to your email address.</div>
        @endif

        {{-- ===== Tabs ===== --}}
        @php
            $activeTab = 'info';
            if ($errors->avatar->isNotEmpty()) {
                $activeTab = 'photo';
            } elseif ($errors->updatePassword->isNotEmpty()) {
                $activeTab = 'password';
            }
        @endphp
        <div class="card shadow-sm profile-tabs-card">
            <div class="card-header profile-tabs-header">
                <ul class="nav nav-tabs profile-tabs" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'info' ? 'active' : '' }}" id="tab-info-btn" data-bs-toggle="tab" data-bs-target="#tab-info" type="button" role="tab" aria-controls="tab-info" aria-selected="{{ $activeTab === 'info' ? 'true' : 'false' }}">
                            <i class="fas fa-id-card me-2"></i>Profile Information
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'photo' ? 'active' : '' }}" id="tab-photo-btn" data-bs-toggle="tab" data-bs-target="#tab-photo" type="button" role="tab" aria-controls="tab-photo" aria-selected="{{ $activeTab === 'photo' ? 'true' : 'false' }}">
                            <i class="fas fa-image me-2"></i>Profile Photo
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'password' ? 'active' : '' }}" id="tab-password-btn" data-bs-toggle="tab" data-bs-target="#tab-password" type="button" role="tab" aria-controls="tab-password" aria-selected="{{ $activeTab === 'password' ? 'true' : 'false' }}">
                            <i class="fas fa-lock me-2"></i>Change Password
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="profileTabsContent">
                    <div class="tab-pane fade {{ $activeTab === 'info' ? 'show active' : '' }}" id="tab-info" role="tabpanel" aria-labelledby="tab-info-btn">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                    <div class="tab-pane fade {{ $activeTab === 'photo' ? 'show active' : '' }}" id="tab-photo" role="tabpanel" aria-labelledby="tab-photo-btn">
                        @include('profile.partials.update-profile-photo-form')
                    </div>
                    <div class="tab-pane fade {{ $activeTab === 'password' ? 'show active' : '' }}" id="tab-password" role="tabpanel" aria-labelledby="tab-password-btn">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Danger zone ===== --}}
        <div class="card shadow-sm profile-danger-card mt-4">
            <div class="card-body">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>

    <script>
        document.getElementById('cameraBtn')?.addEventListener('click', function () {
            var photoTabBtn = document.getElementById('tab-photo-btn');
            if (photoTabBtn) {
                bootstrap.Tab.getOrCreateInstance(photoTabBtn).show();
            }
            setTimeout(function () {
                document.getElementById('avatarInput')?.click();
            }, 250);
        });
    </script>
</x-master>
