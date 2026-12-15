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
     * Route yang punya versi mobile: nama route => [controller, method].
     *
     * @var array<string, array{0: class-string, 1: string}>
     */
    private const PAGES = [
        'home' => [LandingController::class, '__invoke'],
        'dashboard' => [DashboardController::class, '__invoke'],
        'rekening.index' => [RekeningController::class, 'index'],
        'profile.edit' => [ProfileController::class, 'edit'],
    ];

    /**
     * Delegasikan request GET mobile ke controller mobile; selain itu lanjut ke handler desktop.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->attributes->get('viewport') !== 'mobile') {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $target = $routeName === null ? null : (self::PAGES[$routeName] ?? null);

        if ($target === null) {
            return $next($request);
        }

        [$controller, $method] = $target;
        $result = app()->call([app($controller), $method], ['request' => $request]);

        return $result instanceof View ? response($result) : $result;
    }
}
