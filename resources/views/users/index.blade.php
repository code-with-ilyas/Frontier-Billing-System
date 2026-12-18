<x-master>
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-1" style="color:#4c0519">Manage Users</h3>
                <p class="text-muted mb-0">Admins have full access. Operators can create sales, receive payments and print — deletes, edits of master data and settings stay with admins.</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <i class="fas fa-user-plus me-1"></i> Add User
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger text-center fw-bold shadow-sm">{{ session('error') }}</div>
        @endif

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $user)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if($user->avatarUrl())
                                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="user-avatar-img">
                                            @else
                                                <span class="user-avatar">{{ $user->initials() }}</span>
                                            @endif
                                            <span class="fw-bold">{{ $user->name }}</span>
                                            @if($user->id === auth()->id())
                                                <span class="badge bg-secondary">You</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @if($user->isAdmin())
                                            <span class="badge" style="background:#4c0519">Administrator</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Operator</span>
                                        @endif
                                    </td>
                                    <td>{{ $user->created_at?->format('d M Y') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete user {{ $user->name }}? This cannot be undone.')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-master>
