<x-master>
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-1" style="color:#4c0519">Backups</h3>
                <p class="text-muted mb-0">Full backups of the database, uploaded files and settings. The newest {{ $keep }} backups are kept; older ones are removed automatically.</p>
            </div>
            <form action="{{ route('backups.store') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-database me-1"></i> Create Backup Now
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
        @endif

        <div class="alert alert-warning shadow-sm">
            <i class="fas fa-lock me-1"></i>
            <strong>Keep backups private.</strong> Each backup contains your full business data and the <code>.env</code> file (database password and app key). Download backups to a safe place and never share them publicly.
        </div>

        <div class="card dash-card border-0 shadow-sm">
            <div class="card-header"><h5>Available Backups</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>File</th>
                                <th>Created</th>
                                <th class="text-end">Size</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($backups as $backup)
                                <tr>
                                    <td class="fw-bold"><i class="fas fa-file-zipper me-1" style="color:#e11d48"></i>{{ $backup['filename'] }}</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::createFromTimestamp($backup['created_at'])->format('d M Y, h:i A') }}</td>
                                    <td class="text-end">{{ $backup['size'] >= 1048576 ? number_format($backup['size'] / 1048576, 2).' MB' : number_format($backup['size'] / 1024, 1).' KB' }}</td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ route('backups.download', $backup['filename']) }}" class="btn btn-success btn-sm" title="Download">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                        <form action="{{ route('backups.destroy', $backup['filename']) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                onclick="return confirm('Delete this backup permanently?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        No backups yet. Click <strong>Create Backup Now</strong> to make the first one.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body">
                <h6 class="fw-bold" style="color:#4c0519"><i class="fas fa-rotate-left me-1"></i> Restoring a backup</h6>
                <p class="text-muted mb-1">Restore is done from the server terminal (it replaces current data):</p>
                <code>php artisan backup:restore &lt;backup-filename&gt;.zip</code>
                <p class="text-muted mb-0 mt-2">A backup is also created automatically every night at 2:00 AM when the server scheduler cron is running.</p>
            </div>
        </div>
    </div>
</x-master>
