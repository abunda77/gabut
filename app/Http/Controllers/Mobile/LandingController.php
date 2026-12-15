<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Halaman depan versi mobile.
     */
    public function __invoke(Request $request): View
    {
        return view('mobile.landing');
    }
}
