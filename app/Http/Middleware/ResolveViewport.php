<?php

namespace App\Http\Middleware;

use App\Support\MobileDetector;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class ResolveViewport
{
    /**
     * Tentukan viewport (mobile/desktop) dari User-Agent dan cookie override,
     * lalu simpan di atribut request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $detector = app(MobileDetector::class);

        if ($request->query('desktop') === '1') {
            Cookie::queue(MobileDetector::COOKIE, 'desktop', 60 * 24 * 365);
            $viewport = 'desktop';
        } elseif ($request->query('mobile') === '1') {
            Cookie::queue(Cookie::forget(MobileDetector::COOKIE));
            $viewport = $detector->isMobileUserAgent($request) ? 'mobile' : 'desktop';
        } else {
            $viewport = $detector->shouldServeMobile($request) ? 'mobile' : 'desktop';
        }

        $request->attributes->set('viewport', $viewport);

        return $next($request);
    }
}
