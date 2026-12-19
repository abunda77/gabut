<?php

namespace App\Actions;

use App\Models\DatabaseBackup;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Menjalankan mysqldump untuk koneksi MySQL aplikasi dan menyimpan hasilnya
 * sebagai file .sql di disk lokal, lalu mencatat baris riwayat backup.
 */
class RunDatabaseBackup
{
    public function handle(?User $user = null, string $type = DatabaseBackup::TYPE_MANUAL): DatabaseBackup
    {
        $filename = 'backup_'.now()->format('Y-m-d_H-i-s').'.sql';
        $directory = trim((string) config('backup.directory'), '/');
        $path = $directory.'/'.$filename;
        $absolutePath = $this->disk()->path($path);

        $this->disk()->makeDirectory($directory);

        $status = DatabaseBackup::STATUS_SUCCESS;
        $error = null;
        $size = 0;

        try {
            $result = Process::timeout((int) config('backup.timeout', 600))
                ->env(['MYSQL_PWD' => (string) config('database.connections.'.config('backup.connection', 'mysql').'.password', '')])
                ->run($this->command($absolutePath));

            if (! $result->successful()) {
                $status = DatabaseBackup::STATUS_FAILED;
                $error = trim($result->errorOutput()) ?: 'mysqldump keluar dengan kode '.$result->exitCode().'.';
            } elseif (! is_file($absolutePath) || filesize($absolutePath) === 0) {
                $status = DatabaseBackup::STATUS_FAILED;
                $error = 'File backup tidak terbentuk atau kosong.';
            } else {
                $size = (int) filesize($absolutePath);
            }
        } catch (Throwable $exception) {
            $status = DatabaseBackup::STATUS_FAILED;
            $error = $exception->getMessage();
        }

        if ($status === DatabaseBackup::STATUS_FAILED) {
            $this->disk()->delete($path);
        }

        return DatabaseBackup::query()->create([
            'filename' => $filename,
            'path' => $path,
            'size_bytes' => $size,
            'type' => $type,
            'status' => $status,
            'error' => $error,
            'created_by' => $user?->id,
            'created_by_name' => $user?->name,
        ]);
    }

    /**
     * Perintah mysqldump untuk koneksi MySQL yang dipakai aplikasi.
     *
     * @return list<string>
     */
    public function command(string $outputPath): array
    {
        $connection = $this->connection();

        $command = [
            (string) config('backup.mysqldump', 'mysqldump'),
            '--single-transaction',
            '--quick',
            '--routines',
            '--no-tablespaces',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
        ];

        $socket = trim((string) ($connection['unix_socket'] ?? ''));

        if ($socket !== '') {
            $command[] = '--socket='.$socket;
        } else {
            $command[] = '--host='.($connection['host'] ?? '127.0.0.1');
            $command[] = '--port='.($connection['port'] ?? '3306');
        }

        $command[] = '--user='.($connection['username'] ?? '');
        $command[] = '--result-file='.$outputPath;
        $command[] = (string) ($connection['database'] ?? '');

        return $command;
    }

    /**
     * @return array<string, mixed>
     */
    protected function connection(): array
    {
        $name = (string) config('backup.connection', 'mysql');
        $connection = (array) config('database.connections.'.$name);

        if (! in_array($connection['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Koneksi [{$name}] bukan MySQL/MariaDB sehingga tidak dapat dibackup.");
        }

        return $connection;
    }

    protected function disk(): Filesystem
    {
        if (config('backup.disk', 'local') !== 'local') {
            throw new RuntimeException('Backup database hanya mendukung disk dengan driver local.');
        }

        return Storage::disk((string) config('backup.disk', 'local'));
    }
}
