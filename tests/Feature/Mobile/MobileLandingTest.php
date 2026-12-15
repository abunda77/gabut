<?php

namespace Tests\Feature\Mobile;

use App\Support\MobileDetector;

class MobileLandingTest extends MobileTestCase
{
    public function test_mobile_user_agent_gets_mobile_landing(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get('/')
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertDontSee('term-shell', false);
    }

    public function test_desktop_user_agent_gets_desktop_landing(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('term-shell', false)
            ->assertDontSee('data-view="mobile"', false);
    }

    public function test_desktop_query_override_serves_desktop_to_mobile_user_agent(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get('/?desktop=1')
            ->assertOk()
            ->assertSee('term-shell', false)
            ->assertCookie(MobileDetector::COOKIE, 'desktop');
    }

    public function test_desktop_cookie_persists_on_subsequent_pages(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->withCookie(MobileDetector::COOKIE, 'desktop')
            ->get('/')
            ->assertOk()
            ->assertSee('term-shell', false);
    }

    public function test_mobile_query_override_clears_desktop_cookie(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->withCookie(MobileDetector::COOKIE, 'desktop')
            ->get('/?mobile=1')
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertCookieExpired(MobileDetector::COOKIE);
    }

    public function test_tablet_ipad_user_agent_gets_mobile_landing(): void
    {
        $this->withHeader('User-Agent', self::IPAD)
            ->get('/')
            ->assertOk()
            ->assertSee('data-view="mobile"', false);
    }
}
