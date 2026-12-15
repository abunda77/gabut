<?php

namespace Tests\Feature\Mobile;

use App\Models\Rekening;
use App\Models\User;

class MobileRekeningListTest extends MobileTestCase
{
    public function test_mobile_list_renders_cards_and_search(): void
    {
        $operator = $this->operator();
        Rekening::factory()->create(['nama_nasabah' => 'Budi Santoso']);

        $this->mobileRequest($operator)
            ->get(route('rekening.index'))
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertSee('Budi Santoso');

        $this->mobileRequest($operator)
            ->get(route('rekening.index', ['q' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->mobileRequest($operator)
            ->get(route('rekening.index', ['q' => 'Tidak Ada']))
            ->assertOk()
            ->assertDontSee('Budi Santoso');
    }

    public function test_mobile_list_is_paginated_ten_per_page(): void
    {
        $operator = $this->operator();

        foreach (range(1, 12) as $number) {
            Rekening::factory()->create(['nama_nasabah' => sprintf('Nasabah %02d', $number)]);
        }

        $this->mobileRequest($operator)
            ->get(route('rekening.index'))
            ->assertOk()
            ->assertSee('Nasabah 01')
            ->assertDontSee('Nasabah 11')
            ->assertSee('berikutnya');
    }

    public function test_mobile_detail_shows_fields_and_collapsed_password(): void
    {
        $operator = $this->operator();
        $rekening = Rekening::factory()->create([
            'nama_nasabah' => 'Budi Santoso',
            'password_email' => 'rahasia123',
        ]);

        $this->mobileRequest($operator)
            ->get(route('mobile.rekening.show', $rekening))
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertSee('Budi Santoso')
            ->assertSee('<details', false)
            ->assertSee('rahasia123');
    }

    public function test_user_without_permission_gets_forbidden_on_mobile_list(): void
    {
        $this->mobileRequest(User::factory()->create())
            ->get(route('rekening.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_mobile_list(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get(route('rekening.index'))
            ->assertRedirect(route('login'));
    }

    private function mobileRequest(User $user): static
    {
        return $this->withHeader('User-Agent', self::IPHONE)->actingAs($user);
    }
}
