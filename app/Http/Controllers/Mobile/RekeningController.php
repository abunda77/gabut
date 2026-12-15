<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Rekening;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekeningController extends Controller
{
    /**
     * Daftar rekening versi mobile dengan pencarian dan paginasi.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $rekenings = Rekening::query()
            ->withCount('images')
            ->when($q !== '', function ($query) use ($q): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('nama_nasabah', 'like', $term)
                        ->orWhere('nomor_rekening', 'like', $term)
                        ->orWhere('bank', 'like', $term)
                        ->orWhere('no_grup', 'like', $term);
                });
            })
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('mobile.rekening.index', [
            'rekenings' => $rekenings,
            'q' => $q,
        ]);
    }

    /**
     * Detail satu rekening versi mobile.
     */
    public function show(Request $request, Rekening $rekening): View
    {
        $rekening->load('images');

        return view('mobile.rekening.show', [
            'rekening' => $rekening,
        ]);
    }
}
