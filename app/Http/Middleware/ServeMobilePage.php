<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Mobile\DashboardController;
use App\Http\Controllers\Mobile\LandingController;
use App\Http\Controllers\Mobile\ProfileController;
use App\Http\Controllers\Mobile\RekeningController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ServeMobilePage
{
    /**
     * Delegasikan request GET mobile ke halaman mobile; selain itu lanjut ke handler desktop.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->attributes->get('viewport') !== 'mobile') {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $handler = $routeName === null ? null : ($this->pages()[$routeName] ?? null);

        if ($handler === null) {
            return $next($request);
        }

        return response($handler($request));
    }

    /**
     * Route yang punya versi mobile: nama route => penghasil view mobile.
     *
     * @return array<string, Closure(Request): View>
     */
    private function pages(): array
    {
        return [
            'home' => fn (Request $request): View => app(LandingController::class)($request),
            'dashboard' => fn (Request $request): View => app(DashboardController::class)($request),
            'rekening.index' => fn (Request $request): View => app(RekeningController::class)->index($request),
            'profile.edit' => fn (Request $request): View => app(ProfileController::class)->edit($request),
        ];
    }
}
