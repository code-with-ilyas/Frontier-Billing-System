@php $isEdit = isset($user); @endphp
<div class="mb-3">
    <label class="form-label fw-bold">Full Name</label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name ?? '') }}" required>
    @error('name') <div class="text-danger small">{{ $message }}</div> @enderror
</div>
<div class="mb-3">
    <label class="form-label fw-bold">Email Address</label>
    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email ?? '') }}" required>
    @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
</div>
<div class="mb-3">
    <label class="form-label fw-bold">Role</label>
    <select name="role" class="form-select" required>
        <option value="operator" {{ old('role', $user->role ?? 'operator') === 'operator' ? 'selected' : '' }}>Operator — sales, payments &amp; printing only</option>
        <option value="admin" {{ old('role', $user->role ?? '') === 'admin' ? 'selected' : '' }}>Administrator — full access</option>
    </select>
    @error('role') <div class="text-danger small">{{ $message }}</div> @enderror
</div>
<div class="mb-3">
    <label class="form-label fw-bold">{{ $isEdit ? 'New Password (leave blank to keep current)' : 'Password' }}</label>
    <input type="password" name="password" class="form-control" {{ $isEdit ? '' : 'required' }} autocomplete="new-password">
    @error('password') <div class="text-danger small">{{ $message }}</div> @enderror
</div>
<div class="mb-3">
    <label class="form-label fw-bold">Confirm Password</label>
    <input type="password" name="password_confirmation" class="form-control" {{ $isEdit ? '' : 'required' }} autocomplete="new-password">
</div>
