<?php

namespace App\Http\Controllers\Mobile;

use App\Actions\RekeningImages;
use App\Concerns\RekeningValidationRules;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\RekeningRequest;
use App\Models\Rekening;
use App\Models\RekeningImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekeningController extends Controller
{
    use RekeningValidationRules;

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
     * Formulir tambah rekening.
     */
    public function create(Request $request): View
    {
        return view('mobile.rekening.create', [
            'rekening' => null,
        ]);
    }

    /**
     * Simpan rekening baru beserta gambarnya.
     */
    public function store(RekeningRequest $request, RekeningImages $images): RedirectResponse
    {
        $rekening = Rekening::query()->create($this->rekeningAttributes($request->validated()));

        $images->attach($rekening, $request->file('images', []));

        return redirect()
            ->route('mobile.rekening.show', $rekening)
            ->with('status', 'Rekening dibuat.');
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

    /**
     * Formulir ubah rekening.
     */
    public function edit(Request $request, Rekening $rekening): View
    {
        $rekening->load('images');

        return view('mobile.rekening.edit', [
            'rekening' => $rekening,
        ]);
    }

    /**
     * Perbarui rekening dan tambahkan gambar baru bila ada.
     */
    public function update(RekeningRequest $request, Rekening $rekening, RekeningImages $images): RedirectResponse
    {
        $rekening->fill($this->rekeningAttributes($request->validated()))->save();

        $images->attach($rekening, $request->file('images', []));

        return redirect()
            ->route('mobile.rekening.show', $rekening)
            ->with('status', 'Rekening diperbarui.');
    }

    /**
     * Hapus rekening beserta seluruh gambarnya.
     */
    public function destroy(Request $request, Rekening $rekening, RekeningImages $images): RedirectResponse
    {
        $images->removeAll($rekening);
        $rekening->delete();

        return redirect()
            ->route('rekening.index')
            ->with('status', 'Rekening dihapus.');
    }

    /**
     * Hapus satu gambar tersimpan milik rekening.
     */
    public function destroyImage(Request $request, Rekening $rekening, RekeningImage $image, RekeningImages $images): RedirectResponse
    {
        abort_unless($image->rekening_id === $rekening->id, 404);

        $images->remove($image);

        return back()->with('status', 'Gambar dihapus.');
    }
}
