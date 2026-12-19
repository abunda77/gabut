<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permissions seeded into a fresh database. Admin crud adds its own as needed.
     *
     * @var list<array{name: string, label: string, description: string}>
     */
    private const PERMISSIONS = [
        ['name' => 'admin.access', 'label' => 'Akses panel admin', 'description' => 'Membuka menu Pengguna, Peran, dan Izin di dashboard.'],
        ['name' => 'users.manage', 'label' => 'Kelola pengguna', 'description' => 'Menambah, mengubah, dan menghapus pengguna.'],
        ['name' => 'roles.manage', 'label' => 'Kelola peran', 'description' => 'Menambah, mengubah, dan menghapus peran.'],
        ['name' => 'permissions.manage', 'label' => 'Kelola izin', 'description' => 'Menambah, mengubah, dan menghapus izin.'],
        ['name' => 'rekening.manage', 'label' => 'Kelola rekening', 'description' => 'Menambah, mengubah, dan menghapus data rekening nasabah.'],
        ['name' => 'activities.manage', 'label' => 'Lihat log aktivitas', 'description' => 'Membuka menu Activity dan membersihkan log request.'],
        ['name' => 'ip-blocking.manage', 'label' => 'Kelola blokir IP', 'description' => 'Memblokir, menonaktifkan, dan menghapus alamat IP.'],
        ['name' => 'backup.manage', 'label' => 'Kelola backup database', 'description' => 'Membuat, mengunduh, dan menghapus file backup database.'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = collect(self::PERMISSIONS)->mapWithKeys(
            fn (array $permission): array => [
                $permission['name'] => Permission::query()->firstOrCreate(
                    ['name' => $permission['name']],
                    ['label' => $permission['label'], 'description' => $permission['description']],
                ),
            ],
        );

        $superAdmin = Role::query()->firstOrCreate(
            ['name' => Role::SUPER_ADMIN],
            ['label' => 'Super Admin', 'description' => 'Akses penuh ke seluruh panel admin.'],
        );

        $superAdmin->permissions()->syncWithoutDetaching($permissions->pluck('id'));

        $this->promoteFirstUser($superAdmin);
    }

    /**
     * Give the earliest registered user the super admin role so the panel is reachable.
     */
    private function promoteFirstUser(Role $superAdmin): void
    {
        $firstUser = User::query()->orderBy('id')->first();

        if ($firstUser === null) {
            return;
        }

        $firstUser->roles()->syncWithoutDetaching([$superAdmin->id]);
    }
}
