<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(private BackupService $backups)
    {
    }

    public function index()
    {
        return view('backups.index', [
            'backups' => $this->backups->list(),
            'keep' => (int) config('backup.keep', 7),
        ]);
    }

    public function store(Request $request)
    {
        $result = $this->backups->create();

        return redirect()->route('backups.index')
            ->with('success', "Backup created: {$result['filename']}");
    }

    public function download(string $filename): BinaryFileResponse
    {
        try {
            $path = $this->backups->pathFor($filename);
        } catch (\RuntimeException) {
            abort(404);
        }

        return response()->download($path, $filename);
    }

    public function destroy(string $filename)
    {
        try {
            $this->backups->delete($filename);
        } catch (\RuntimeException) {
            abort(404);
        }

        return redirect()->route('backups.index')
            ->with('success', "Backup deleted: {$filename}");
    }
}
