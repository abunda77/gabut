<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_role_list(): void
    {
        $admin = $this->admin();
        Role::factory()->create(['name' => 'operator', 'label' => 'Operator']);

        $this->actingAs($admin)
            ->get(route('admin.roles'))
            ->assertOk()
            ->assertSee('Operator');
    }

    public function test_admin_can_create_a_role_with_permissions(): void
    {
        $admin = $this->admin();
        $permission = Permission::factory()->create(['name' => 'users.manage', 'label' => 'Kelola pengguna']);

        $this->actingAs($admin);

        Livewire::test('pages::admin.roles')
            ->set('name', 'Operator')
            ->set('label', 'Operator')
            ->set('description', 'Mengelola pengguna')
            ->set('selectedPermissions', [$permission->id])
            ->call('save')
            ->assertHasNoErrors();

        $role = Role::query()->where('name', 'operator')->firstOrFail();

        $this->assertSame('Operator', $role->label);
        $this->assertTrue($role->permissions->contains($permission));
    }

    public function test_super_admin_role_name_cannot_be_changed(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        Livewire::test('pages::admin.roles')
            ->call('edit', Role::query()->where('name', Role::SUPER_ADMIN)->value('id'))
            ->set('name', 'operator')
            ->call('save')
            ->assertHasErrors('name');

        $this->assertDatabaseHas('roles', ['name' => Role::SUPER_ADMIN]);
    }

    public function test_super_admin_role_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $superAdmin = Role::query()->where('name', Role::SUPER_ADMIN)->firstOrFail();

        $this->actingAs($admin);

        Livewire::test('pages::admin.roles')
            ->call('confirmDelete', $superAdmin->id)
            ->call('delete');

        $this->assertDatabaseHas('roles', ['id' => $superAdmin->id]);
    }

    public function test_a_role_can_be_deleted(): void
    {
        $admin = $this->admin();
        $role = Role::factory()->create(['name' => 'operator', 'label' => 'Operator']);

        $this->actingAs($admin);

        Livewire::test('pages::admin.roles')
            ->call('confirmDelete', $role->id)
            ->call('delete');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();

        $role = Role::factory()->create(['name' => Role::SUPER_ADMIN, 'label' => 'Super Admin']);
        $admin->roles()->attach($role);

        return $admin;
    }
}
