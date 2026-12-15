<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_user_list(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_non_admins_cannot_reach_the_admin_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.roles'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.permissions'))->assertForbidden();
    }

    public function test_admin_can_create_a_user_and_assign_a_role(): void
    {
        $admin = $this->admin();
        $role = Role::factory()->create(['name' => 'operator', 'label' => 'Operator']);

        $this->actingAs($admin);

        Livewire::test('pages::admin.users')
            ->set('name', 'Siti Aminah')
            ->set('email', 'siti@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->set('selectedRoles', [$role->id])
            ->call('save')
            ->assertHasNoErrors();

        $created = User::query()->where('email', 'siti@example.com')->firstOrFail();

        $this->assertSame('Siti Aminah', $created->name);
        $this->assertTrue($created->hasRole('operator'));
    }

    public function test_admin_can_update_a_user_without_changing_the_password(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['name' => 'Lama', 'email' => 'lama@example.com']);
        $originalPassword = $user->password;

        $this->actingAs($admin);

        Livewire::test('pages::admin.users')
            ->call('edit', $user->id)
            ->set('name', 'Baru')
            ->set('email', 'baru@example.com')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame($originalPassword, $user->password);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = $this->admin();
        $victim = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test('pages::admin.users')
            ->call('confirmDelete', $victim->id)
            ->call('delete');

        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        Livewire::test('pages::admin.users')
            ->call('confirmDelete', $admin->id)
            ->call('delete');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();

        $role = Role::factory()->create(['name' => Role::SUPER_ADMIN, 'label' => 'Super Admin']);
        $admin->roles()->attach($role);

        return $admin;
    }
}
