<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockIpAddress
{
    /**
     * Tolak request dari alamat IP yang sedang diblokir.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('ip-blocking.enabled')) {
            return $next($request);
        }

        $ip = (string) ($request->ip() ?? '');

        if ($ip === '' || $this->isWhitelisted($ip)) {
            return $next($request);
        }

        $blocked = BlockedIp::query()
            ->active()
            ->where('ip_address', $ip)
            ->first();

        if ($blocked === null) {
            return $next($request);
        }

        $blocked->registerHit();

        abort(403, __('Akses dari alamat IP Anda diblokir. Hubungi administrator.'));
    }

    protected function isWhitelisted(string $ip): bool
    {
        return in_array($ip, (array) config('ip-blocking.whitelist', []), true);
    }
}
