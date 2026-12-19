<?php

namespace Tests\Feature\Admin;

use App\Models\DatabaseBackup;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_with_permission_can_view_the_backup_page(): void
    {
        DatabaseBackup::factory()->create(['filename' => 'backup_2026-12-17_14-25-43.sql']);

        $this->actingAs($this->operator())
            ->get(route('admin.backups'))
            ->assertOk()
            ->assertSee('backup_2026-12-17_14-25-43.sql')
            ->assertSee('Manual');
    }

    public function test_users_without_permission_cannot_reach_the_backup_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.backups'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.backups'))->assertRedirect(route('login'));
    }

    public function test_backup_now_creates_a_file_and_a_success_record(): void
    {
        Storage::fake('local');
        $this->fakeDump();

        $operator = $this->operator();
        $this->actingAs($operator);

        Livewire::test('pages::backups')
            ->call('backupNow')
            ->assertHasNoErrors();

        $backup = DatabaseBackup::query()->firstOrFail();

        $this->assertSame(DatabaseBackup::STATUS_SUCCESS, $backup->status);
        $this->assertSame(DatabaseBackup::TYPE_MANUAL, $backup->type);
        $this->assertSame($operator->name, $backup->created_by_name);
        $this->assertGreaterThan(0, $backup->size_bytes);
        $this->assertStringStartsWith('backup_', $backup->filename);
        Storage::disk('local')->assertExists($backup->path);
    }

    public function test_mysqldump_command_uses_the_configured_mysql_connection_without_leaking_the_password(): void
    {
        Storage::fake('local');
        $this->fakeDump();

        config([
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => '3306',
            'database.connections.mysql.database' => 'gabut',
            'database.connections.mysql.username' => 'backup_user',
            'database.connections.mysql.password' => 'rahasia-sekali',
        ]);

        $this->actingAs($this->operator());

        Livewire::test('pages::backups')->call('backupNow');

        Process::assertRan(function (PendingProcess $process): bool {
            $command = implode(' ', (array) $process->command);

            return str_contains($command, 'mysqldump')
                && str_contains($command, '--host=127.0.0.1')
                && str_contains($command, '--port=3306')
                && str_contains($command, '--user=backup_user')
                && str_contains($command, '--single-transaction')
                && str_contains($command, '--result-file=')
                && str_ends_with($command, ' gabut')
                && ! str_contains($command, 'rahasia-sekali');
        });
    }

    public function test_failed_backup_is_recorded_with_the_error_message(): void
    {
        Storage::fake('local');

        Process::fake([
            '*' => Process::result(errorOutput: 'mysqldump: command not found', exitCode: 127),
        ]);

        $this->actingAs($this->operator());

        Livewire::test('pages::backups')->call('backupNow');

        $backup = DatabaseBackup::query()->firstOrFail();

        $this->assertSame(DatabaseBackup::STATUS_FAILED, $backup->status);
        $this->assertSame('mysqldump: command not found', $backup->error);
        $this->assertSame(0, $backup->size_bytes);
        Storage::disk('local')->assertMissing($backup->path);
    }

    public function test_admin_can_download_a_backup(): void
    {
        Storage::fake('local');

        $backup = DatabaseBackup::factory()->create(['filename' => 'backup_2026-12-17_14-25-43.sql']);
        Storage::disk('local')->put($backup->path, '-- dump');

        $this->actingAs($this->operator())
            ->get(route('admin.backups.download', $backup))
            ->assertOk()
            ->assertDownload($backup->filename);
    }

    public function test_downloading_a_missing_backup_returns_not_found(): void
    {
        Storage::fake('local');

        $backup = DatabaseBackup::factory()->create();

        $this->actingAs($this->operator())
            ->get(route('admin.backups.download', $backup))
            ->assertNotFound();
    }

    public function test_admin_can_delete_a_backup_with_its_file(): void
    {
        Storage::fake('local');

        $backup = DatabaseBackup::factory()->create();
        Storage::disk('local')->put($backup->path, '-- dump');

        $this->actingAs($this->operator());

        Livewire::test('pages::backups')
            ->call('confirmDelete', $backup->id)
            ->call('delete');

        $this->assertDatabaseMissing('database_backups', ['id' => $backup->id]);
        Storage::disk('local')->assertMissing($backup->path);
    }

    public function test_admin_can_delete_selected_backups(): void
    {
        Storage::fake('local');

        $backups = DatabaseBackup::factory()->count(2)->create();

        foreach ($backups as $backup) {
            Storage::disk('local')->put($backup->path, '-- dump');
        }

        $this->actingAs($this->operator());

        Livewire::test('pages::backups')
            ->set('selected', $backups->pluck('id')->map(fn (int $id): string => (string) $id)->all())
            ->call('confirmDeleteSelected')
            ->call('delete');

        $this->assertDatabaseCount('database_backups', 0);

        foreach ($backups as $backup) {
            Storage::disk('local')->assertMissing($backup->path);
        }
    }

    public function test_admin_can_search_backups(): void
    {
        DatabaseBackup::factory()->create(['filename' => 'backup_2026-12-17_14-25-43.sql']);
        DatabaseBackup::factory()->create(['filename' => 'backup_2026-11-01_02-00-00.sql']);

        $this->actingAs($this->operator());

        Livewire::test('pages::backups')
            ->set('search', '2026-12-17')
            ->assertSee('backup_2026-12-17_14-25-43.sql')
            ->assertDontSee('backup_2026-11-01_02-00-00.sql');
    }

    public function test_backup_command_records_an_automatic_backup(): void
    {
        Storage::fake('local');
        $this->fakeDump();

        $this->artisan('backup:database')->assertSuccessful();

        $backup = DatabaseBackup::query()->firstOrFail();

        $this->assertSame(DatabaseBackup::TYPE_AUTO, $backup->type);
        $this->assertSame(DatabaseBackup::STATUS_SUCCESS, $backup->status);
        $this->assertNull($backup->created_by);
    }

    public function test_backup_command_fails_when_mysqldump_fails(): void
    {
        Storage::fake('local');

        Process::fake([
            '*' => Process::result(errorOutput: 'Access denied for user', exitCode: 2),
        ]);

        $this->artisan('backup:database')->assertFailed();

        $this->assertDatabaseHas('database_backups', [
            'type' => DatabaseBackup::TYPE_AUTO,
            'status' => DatabaseBackup::STATUS_FAILED,
            'error' => 'Access denied for user',
        ]);
    }

    /**
     * Tiru mysqldump yang berhasil: tulis file kosong ke path --result-file.
     */
    private function fakeDump(): void
    {
        Process::fake(function (PendingProcess $process) {
            $argument = collect((array) $process->command)
                ->first(fn (string $arg): bool => str_starts_with($arg, '--result-file='));

            if ($argument !== null) {
                file_put_contents(substr($argument, strlen('--result-file=')), "-- SQL dump\n");
            }

            return Process::result(output: '');
        });
    }

    private function operator(): User
    {
        $user = User::factory()->create();

        $permission = Permission::query()->firstOrCreate(
            ['name' => 'backup.manage'],
            ['label' => 'Kelola backup database', 'description' => 'Membuat, mengunduh, dan menghapus file backup database.'],
        );

        $role = Role::factory()->create(['name' => 'operator_sistem', 'label' => 'Operator Sistem']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }
}
