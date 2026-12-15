<?php

namespace Tests\Feature\Mobile;

use App\Models\User;
use Illuminate\Support\Facades\Notification;

class MobileProfileTest extends MobileTestCase
{
    public function test_mobile_profile_page_is_displayed(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertSee('Budi Santoso')
            ->assertSee('Profil');
    }

    public function test_mobile_profile_can_update_name_and_email_and_resets_verification(): void
    {
        $user = User::factory()->create();
        $this->assertNotNull($user->email_verified_at);

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('mobile.profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.com',
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_mobile_profile_rejects_email_already_taken(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);
        $user = User::factory()->create();

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('mobile.profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'dipakai@example.com',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_mobile_profile_resend_verification_is_safe_for_non_must_verify_email_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('mobile.profile.verification'))
            ->assertRedirect(route('profile.edit'));

        Notification::assertNothingSent();
    }

    public function test_bottom_bar_marks_profile_active(): void
    {
        $user = User::factory()->create();

        $this->withHeader('User-Agent', self::IPHONE)
            ->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-bottom-item="profil"', false)
            ->assertSee('aria-current="page"', false);
    }
}
