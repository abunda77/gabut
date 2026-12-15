<?php

namespace Tests\Feature\Mobile;

use App\Models\User;

class MobileLoginTest extends MobileTestCase
{
    public function test_mobile_device_gets_mobile_login_screen(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get(route('login'))
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertDontSee('wire:', false);
    }

    public function test_desktop_login_unchanged(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('data-view="mobile"', false);
    }

    public function test_mobile_login_form_authenticates_user(): void
    {
        $user = User::factory()->create();

        $this->withHeader('User-Agent', self::IPHONE)
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_mobile_login_shows_error_for_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $this->withHeader('User-Agent', self::IPHONE)
            ->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('email');
    }
}
