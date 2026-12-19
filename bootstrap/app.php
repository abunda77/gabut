<?php

use App\Http\Middleware\BlockIpAddress;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\ResolveViewport;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header X-Forwarded-* dari proxy/CDN (mis. Cloudflare) supaya
        // $request->ip() berisi IP klien asli, bukan IP edge proxy.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            ResolveViewport::class,
            BlockIpAddress::class,
        ]);

        $middleware->api(append: [
            BlockIpAddress::class,
        ]);

        // LogActivity global & paling luar: 404 route tidak ditemukan pun tercatat,
        // dan penolakan 403 dari BlockIpAddress tetap terekam.
        $middleware->prepend(LogActivity::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
