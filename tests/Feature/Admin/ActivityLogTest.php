<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_is_recorded_in_the_activity_log(): void
    {
        $this->get(route('home'))->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'method' => 'GET',
            'route_name' => 'home',
            'status_code' => 200,
            'ip_address' => '127.0.0.1',
            'user_name' => null,
        ]);
    }

    public function test_authenticated_request_records_the_user_and_guard(): void
    {
        $user = User::factory()->create(['name' => 'Erie Putranto']);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'user_name' => 'Erie Putranto',
            'guard' => 'web',
            'route_name' => 'dashboard',
        ]);
    }

    public function test_failed_request_keeps_its_status_code(): void
    {
        $this->get('/halaman-tidak-ada')->assertNotFound();

        $this->assertDatabaseHas('activity_logs', [
            'route_name' => null,
            'status_code' => 404,
        ]);
    }

    public function test_real_client_ip_is_recorded_behind_a_proxy(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '172.68.1.5',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
        ])->get(route('home'))->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'ip_address' => '203.0.113.9',
            'route_name' => 'home',
        ]);

        $this->assertDatabaseMissing('activity_logs', ['ip_address' => '172.68.1.5']);
    }

    public function test_ignored_paths_are_not_recorded(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.activities'))->assertOk();

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_logging_can_be_disabled(): void
    {
        config(['activity-log.enabled' => false]);

        $this->get(route('home'))->assertOk();

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_admin_with_permission_can_view_the_activity_log(): void
    {
        ActivityLog::factory()->create([
            'url' => 'https://gabut.test/dashboard',
            'route_name' => 'dashboard',
            'ip_address' => '203.0.113.9',
        ]);

        $this->actingAs($this->operator())
            ->get(route('admin.activities'))
            ->assertOk()
            ->assertSee('https://gabut.test/dashboard')
            ->assertSee('203.0.113.9');
    }

    public function test_users_without_permission_cannot_reach_the_activity_log(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.activities'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.activities'))->assertRedirect(route('login'));
    }

    public function test_admin_can_filter_the_activity_log_by_method(): void
    {
        $this->actingAs($this->operator());

        ActivityLog::factory()->create(['method' => 'POST', 'url' => 'https://gabut.test/login']);
        ActivityLog::factory()->create(['method' => 'GET', 'url' => 'https://gabut.test/dashboard']);

        Livewire::test('pages::activities')
            ->set('method', 'POST')
            ->assertSee('https://gabut.test/login')
            ->assertDontSee('https://gabut.test/dashboard');
    }

    public function test_admin_can_filter_the_activity_log_by_status_group(): void
    {
        $this->actingAs($this->operator());

        ActivityLog::factory()->create(['status_code' => 404, 'url' => 'https://gabut.test/hilang']);
        ActivityLog::factory()->create(['status_code' => 200, 'url' => 'https://gabut.test/ok']);

        Livewire::test('pages::activities')
            ->set('status', '4xx')
            ->assertSee('https://gabut.test/hilang')
            ->assertDontSee('https://gabut.test/ok');
    }

    public function test_admin_can_search_the_activity_log(): void
    {
        $this->actingAs($this->operator());

        ActivityLog::factory()->create(['ip_address' => '203.0.113.77', 'url' => 'https://gabut.test/a']);
        ActivityLog::factory()->create(['ip_address' => '198.51.100.10', 'url' => 'https://gabut.test/b']);

        Livewire::test('pages::activities')
            ->set('search', '203.0.113.77')
            ->assertSee('https://gabut.test/a')
            ->assertDontSee('https://gabut.test/b');
    }

    public function test_admin_can_open_the_request_detail(): void
    {
        $this->actingAs($this->operator());

        $log = ActivityLog::factory()->create([
            'url' => 'https://gabut.test/dashboard',
            'user_agent' => 'Mozilla/5.0 (Test Agent)',
            'duration_ms' => 42,
        ]);

        Livewire::test('pages::activities')
            ->call('showDetail', $log->id)
            ->assertSet('viewingLogId', $log->id)
            ->assertSee('Mozilla/5.0 (Test Agent)');
    }

    public function test_admin_can_clear_the_activity_log(): void
    {
        $this->actingAs($this->operator());

        ActivityLog::factory()->count(3)->create();

        Livewire::test('pages::activities')
            ->call('confirmClear')
            ->call('clear');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();

        $role = Role::factory()->create(['name' => Role::SUPER_ADMIN, 'label' => 'Super Admin']);
        $admin->roles()->attach($role);

        return $admin;
    }

    private function operator(): User
    {
        $user = User::factory()->create();

        $permission = Permission::query()->firstOrCreate(
            ['name' => 'activities.manage'],
            ['label' => 'Lihat log aktivitas', 'description' => 'Membuka menu Activity dan membersihkan log request.'],
        );

        $role = Role::factory()->create(['name' => 'auditor', 'label' => 'Auditor']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }
}
