<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_permission_list(): void
    {
        $admin = $this->admin();
        Permission::factory()->create(['name' => 'users.manage', 'label' => 'Kelola pengguna']);

        $this->actingAs($admin)
            ->get(route('admin.permissions'))
            ->assertOk()
            ->assertSee('Kelola pengguna');
    }

    public function test_admin_can_create_a_permission(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        Livewire::test('pages::admin.permissions')
            ->set('name', 'Users.Manage')
            ->set('label', 'Kelola pengguna')
            ->set('description', 'Menambah dan menghapus pengguna')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('permissions', [
            'name' => 'users.manage',
            'label' => 'Kelola pengguna',
        ]);
    }

    public function test_admin_can_update_a_permission(): void
    {
        $admin = $this->admin();
        $permission = Permission::factory()->create(['name' => 'users.manage', 'label' => 'Lama']);

        $this->actingAs($admin);

        Livewire::test('pages::admin.permissions')
            ->call('edit', $permission->id)
            ->set('label', 'Baru')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Baru', $permission->refresh()->label);
    }

    public function test_admin_can_delete_a_permission(): void
    {
        $admin = $this->admin();
        $permission = Permission::factory()->create(['name' => 'users.manage', 'label' => 'Kelola pengguna']);

        $this->actingAs($admin);

        Livewire::test('pages::admin.permissions')
            ->call('confirmDelete', $permission->id)
            ->call('delete');

        $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();

        $role = Role::factory()->create(['name' => Role::SUPER_ADMIN, 'label' => 'Super Admin']);
        $admin->roles()->attach($role);

        return $admin;
    }
}
