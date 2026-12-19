<?php

namespace App\Console\Commands;

use App\Actions\RunDatabaseBackup;
use App\Models\DatabaseBackup;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup database MySQL ke folder backup lokal';

    /**
     * Execute the console command.
     */
    public function handle(RunDatabaseBackup $backup): int
    {
        $record = $backup->handle(null, DatabaseBackup::TYPE_AUTO);

        if ($record->isSuccessful()) {
            $this->info("Backup dibuat: {$record->filename} ({$record->humanSize()}).");

            return self::SUCCESS;
        }

        $this->error("Backup gagal: {$record->error}");

        return self::FAILURE;
    }
}
