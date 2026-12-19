<?php

namespace Database\Factories;

use App\Models\DatabaseBackup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DatabaseBackup>
 */
class DatabaseBackupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $filename = 'backup_'.fake()->dateTimeBetween('-1 month')->format('Y-m-d_H-i-s').'.sql';

        return [
            'filename' => $filename,
            'path' => 'backups/'.$filename,
            'size_bytes' => fake()->numberBetween(1_000_000, 2_000_000),
            'type' => DatabaseBackup::TYPE_MANUAL,
            'status' => DatabaseBackup::STATUS_SUCCESS,
            'error' => null,
            'created_by' => null,
            'created_by_name' => 'Admin',
        ];
    }

    /**
     * Backup yang gagal dijalankan.
     */
    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => DatabaseBackup::STATUS_FAILED,
            'size_bytes' => 0,
            'error' => 'mysqldump: command not found',
        ]);
    }
}
