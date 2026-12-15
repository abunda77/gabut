<?php

namespace Tests\Feature\Mobile;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class MobileTestCase extends TestCase
{
    use RefreshDatabase;

    protected const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    protected const IPAD = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();

        // State statis Livewire (mis. auto-inject aset) bisa terbawa dari test lain di proses yang sama.
        app('livewire')->flushState();
    }

    protected function operator(): User
    {
        $user = User::factory()->create();

        $permission = Permission::query()->firstOrCreate(
            ['name' => 'rekening.manage'],
            ['label' => 'Kelola rekening', 'description' => 'Menambah, mengubah, dan menghapus data rekening nasabah.'],
        );

        $role = Role::factory()->create(['name' => 'customer_service', 'label' => 'Customer Service']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }
}
