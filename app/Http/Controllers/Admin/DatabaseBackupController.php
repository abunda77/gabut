<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DatabaseBackup;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    /**
     * Unduh file backup sebagai attachment.
     */
    public function download(DatabaseBackup $backup): StreamedResponse
    {
        $disk = Storage::disk((string) config('backup.disk', 'local'));

        abort_unless($backup->isSuccessful() && $disk->exists($backup->path), 404);

        return $disk->download($backup->path, $backup->filename);
    }
}
