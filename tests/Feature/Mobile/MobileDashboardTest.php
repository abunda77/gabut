<?php

namespace Tests\Feature\Mobile;

use App\Models\User;

class MobileDashboardTest extends MobileTestCase
{
    public function test_guest_is_redirected_to_login_from_mobile_dashboard(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_mobile_dashboard_shows_readiness_and_checks(): void
    {
        $user = User::factory()->create([
            'name' => 'Andi Pratama',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertSee('Andi')
            ->assertSee('2 / 3')
            ->assertSee('data-check="email"', false)
            ->assertDontSee('Runtime');
    }

    public function test_bottom_bar_always_shows_home_and_profile(): void
    {
        $user = User::factory()->create();

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-bottom-item="home"', false)
            ->assertSee('data-bottom-item="profil"', false)
            ->assertDontSee('data-bottom-item="rekening"', false);
    }

    public function test_bottom_bar_shows_rekening_with_permission(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($this->operator())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-bottom-item="rekening"', false);
    }

    public function test_desktop_dashboard_unchanged(): void
    {
        $user = User::factory()->create(['name' => 'Andi Pratama']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-view="mobile"', false)
            ->assertSee('Andi')
            ->assertSee('Runtime');
    }
}
