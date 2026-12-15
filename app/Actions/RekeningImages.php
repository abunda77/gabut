<?php

namespace App\Actions;

use App\Models\Rekening;
use App\Models\RekeningImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class RekeningImages
{
    /**
     * Simpan file gambar baru untuk sebuah rekening.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function attach(Rekening $rekening, array $files): void
    {
        foreach ($files as $file) {
            $rekening->images()->create([
                'path' => $file->store('rekening', 'public'),
            ]);
        }
    }

    /**
     * Hapus satu gambar beserta file fisiknya.
     */
    public function remove(RekeningImage $image): void
    {
        Storage::disk('public')->delete($image->path);
        $image->delete();
    }

    /**
     * Hapus semua gambar milik rekening beserta file fisiknya.
     */
    public function removeAll(Rekening $rekening): void
    {
        foreach ($rekening->images()->get() as $image) {
            $this->remove($image);
        }
    }
}
