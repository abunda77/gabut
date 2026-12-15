<?php

namespace App\Support;

use Illuminate\Http\Request;

final class MobileDetector
{
    public const COOKIE = 'gabut_view';

    private const PATTERN = '/Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Windows Phone|Silk|Kindle|PlayBook|webOS/i';

    /**
     * Perangkat mobile atau tablet berdasarkan User-Agent.
     */
    public function isMobileUserAgent(Request $request): bool
    {
        return preg_match(self::PATTERN, $request->userAgent() ?? '') === 1;
    }

    /**
     * Apakah request ini harus dilayani versi mobile (UA mobile dan tanpa override desktop).
     */
    public function shouldServeMobile(Request $request): bool
    {
        if (! $this->isMobileUserAgent($request)) {
            return false;
        }

        return $request->cookie(self::COOKIE) !== 'desktop';
    }
}
