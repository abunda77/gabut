<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BlockedIpTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_from_a_blocked_ip_is_rejected_and_registers_a_hit(): void
    {
        BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get(route('home'))
            ->assertForbidden();

        $blocked = BlockedIp::query()->where('ip_address', '203.0.113.9')->firstOrFail();

        $this->assertSame(1, $blocked->hits);
        $this->assertNotNull($blocked->last_hit_at);
    }

    public function test_rejected_request_is_recorded_in_the_activity_log(): void
    {
        BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get(route('home'))
            ->assertForbidden();

        $this->assertDatabaseHas('activity_logs', [
            'ip_address' => '203.0.113.9',
            'status_code' => 403,
        ]);
    }

    public function test_blocked_ip_is_rejected_through_a_proxy_using_the_forwarded_client_ip(): void
    {
        BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->withServerVariables([
            'REMOTE_ADDR' => '172.68.1.5',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
        ])->get(route('home'))->assertForbidden();

        $this->assertSame(1, BlockedIp::query()->where('ip_address', '203.0.113.9')->value('hits'));
    }

    public function test_clean_client_ip_behind_a_proxy_is_not_blocked(): void
    {
        BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->withServerVariables([
            'REMOTE_ADDR' => '172.68.1.5',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.7',
        ])->get(route('home'))->assertOk();
    }

    public function test_whitelisted_loopback_address_is_never_blocked(): void
    {
        BlockedIp::factory()->create(['ip_address' => '127.0.0.1']);

        $this->get(route('home'))->assertOk();

        $this->assertSame(0, BlockedIp::query()->where('ip_address', '127.0.0.1')->value('hits'));
    }

    public function test_inactive_and_expired_entries_do_not_block(): void
    {
        BlockedIp::factory()->inactive()->create(['ip_address' => '203.0.113.11']);
        BlockedIp::factory()->expired()->create(['ip_address' => '203.0.113.12']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])->get(route('home'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])->get(route('home'))->assertOk();
    }

    public function test_blocking_can_be_disabled_by_config(): void
    {
        config(['ip-blocking.enabled' => false]);

        BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get(route('home'))->assertOk();
    }

    public function test_admin_with_permission_can_view_the_blocked_ip_page(): void
    {
        BlockedIp::factory()->create(['ip_address' => '203.0.113.9', 'reason' => 'Brute force login']);

        $this->actingAs($this->operator())
            ->get(route('admin.blocked-ips'))
            ->assertOk()
            ->assertSee('203.0.113.9')
            ->assertSee('Brute force login');
    }

    public function test_users_without_permission_cannot_reach_the_blocked_ip_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.blocked-ips'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.blocked-ips'))->assertRedirect(route('login'));
    }

    public function test_admin_can_block_an_ip_address(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator);

        Livewire::test('pages::blocked-ips')
            ->call('create')
            ->set('ipAddress', '203.0.113.9')
            ->set('reason', 'Brute force login')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('blocked_ips', [
            'ip_address' => '203.0.113.9',
            'reason' => 'Brute force login',
            'blocked_by' => $operator->id,
            'blocked_by_name' => $operator->name,
            'blocked_until' => null,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_a_blocked_ip(): void
    {
        $blocked = BlockedIp::factory()->create(['ip_address' => '203.0.113.9', 'reason' => 'Lama']);

        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')
            ->call('edit', $blocked->id)
            ->set('reason', 'Baru')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Baru', $blocked->refresh()->reason);
    }

    public function test_ip_address_must_be_valid_and_unique(): void
    {
        BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')
            ->call('create')
            ->set('ipAddress', 'bukan-ip')
            ->call('save')
            ->assertHasErrors(['ipAddress']);

        Livewire::test('pages::blocked-ips')
            ->call('create')
            ->set('ipAddress', '203.0.113.9')
            ->call('save')
            ->assertHasErrors(['ipAddress']);
    }

    public function test_temporary_block_requires_an_end_date(): void
    {
        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')
            ->call('create')
            ->set('ipAddress', '203.0.113.9')
            ->set('permanent', false)
            ->set('blockedUntil', '')
            ->call('save')
            ->assertHasErrors(['blockedUntil']);
    }

    public function test_admin_cannot_block_the_address_of_the_current_request(): void
    {
        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')
            ->call('create')
            ->set('ipAddress', '127.0.0.1')
            ->call('save')
            ->assertHasErrors(['ipAddress']);

        $this->assertDatabaseCount('blocked_ips', 0);
    }

    public function test_admin_can_toggle_a_blocked_ip(): void
    {
        $blocked = BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')->call('toggleActive', $blocked->id);

        $this->assertFalse($blocked->refresh()->is_active);
    }

    public function test_admin_can_delete_a_blocked_ip(): void
    {
        $blocked = BlockedIp::factory()->create(['ip_address' => '203.0.113.9']);

        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')
            ->call('confirmDelete', $blocked->id)
            ->call('delete');

        $this->assertDatabaseMissing('blocked_ips', ['id' => $blocked->id]);
    }

    public function test_candidates_are_suggested_from_failed_activity_logs(): void
    {
        $this->actingAs($this->operator());

        ActivityLog::factory()->failed('198.51.100.20', 404)->count(5)->create();
        ActivityLog::factory()->failed('198.51.100.21', 404)->count(2)->create();

        $candidates = Livewire::test('pages::blocked-ips')->instance()->candidates();

        $this->assertSame(['198.51.100.20'], $candidates->pluck('ip_address')->all());
        $this->assertSame(5, $candidates->first()->failures);
    }

    public function test_candidates_exclude_ips_that_are_already_blocked(): void
    {
        $this->actingAs($this->operator());

        ActivityLog::factory()->failed('198.51.100.20', 404)->count(5)->create();
        BlockedIp::factory()->inactive()->create(['ip_address' => '198.51.100.20']);

        $candidates = Livewire::test('pages::blocked-ips')->instance()->candidates();

        $this->assertTrue($candidates->isEmpty());
    }

    public function test_ip_query_parameter_prefills_the_block_form(): void
    {
        $this->actingAs($this->operator());

        Livewire::withQueryParams(['ip' => '203.0.113.9'])
            ->test('pages::blocked-ips')
            ->assertSet('ipAddress', '203.0.113.9')
            ->assertSet('editingBlockedIpId', null)
            ->assertSet('reason', 'Diblokir dari menu Activity.');
    }

    public function test_ip_query_parameter_opens_the_existing_entry_in_edit_mode(): void
    {
        $blocked = BlockedIp::factory()->create([
            'ip_address' => '203.0.113.9',
            'reason' => 'Sudah diblokir',
        ]);

        $this->actingAs($this->operator());

        Livewire::withQueryParams(['ip' => '203.0.113.9'])
            ->test('pages::blocked-ips')
            ->assertSet('editingBlockedIpId', $blocked->id)
            ->assertSet('reason', 'Sudah diblokir');
    }

    public function test_blocking_a_candidate_prefills_the_form(): void
    {
        $this->actingAs($this->operator());

        Livewire::test('pages::blocked-ips')
            ->call('blockCandidate', '203.0.113.9')
            ->assertSet('ipAddress', '203.0.113.9')
            ->assertSet('editingBlockedIpId', null);
    }

    private function operator(): User
    {
        $user = User::factory()->create();

        $permission = Permission::query()->firstOrCreate(
            ['name' => 'ip-blocking.manage'],
            ['label' => 'Kelola blokir IP', 'description' => 'Memblokir, menonaktifkan, dan menghapus alamat IP.'],
        );

        $role = Role::factory()->create(['name' => 'security', 'label' => 'Security']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }
}
