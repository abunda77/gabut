<?php

namespace Tests\Unit;

use App\Support\MobileDetector;
use Illuminate\Http\Request;
use Tests\TestCase;

class MobileDetectorTest extends TestCase
{
    public function test_phones_and_tablets_are_mobile(): void
    {
        $detector = new MobileDetector;

        $userAgents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
            'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        ];

        foreach ($userAgents as $userAgent) {
            $request = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => $userAgent]);

            $this->assertTrue($detector->isMobileUserAgent($request), $userAgent);
        }
    }

    public function test_desktop_user_agents_are_not_mobile(): void
    {
        $detector = new MobileDetector;

        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0',
        ];

        foreach ($userAgents as $userAgent) {
            $request = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => $userAgent]);

            $this->assertFalse($detector->isMobileUserAgent($request), $userAgent);
        }
    }

    public function test_desktop_cookie_overrides_mobile_user_agent(): void
    {
        $request = Request::create('/', 'GET', [], [MobileDetector::COOKIE => 'desktop'], [], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        ]);

        $this->assertFalse((new MobileDetector)->shouldServeMobile($request));
    }
}
