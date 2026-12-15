<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Support\DashboardSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Halaman dashboard versi mobile.
     */
    public function __invoke(Request $request, DashboardSummary $summary): View
    {
        $user = $request->user();

        return view('mobile.dashboard', [
            ...$summary->for($user),
            'user' => $user,
        ]);
    }
}
