<?php

namespace App\Concerns;

use App\Models\Rekening;

trait RekeningValidationRules
{
    /**
     * Aturan validasi formulir rekening (dipakai Livewire desktop dan controller mobile).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rekeningRules(string $imageKey = 'newImages'): array
    {
        return [
            'jenis_rekening' => ['required', 'in:'.Rekening::JENIS_PERSONAL.','.Rekening::JENIS_PT],
            'bank' => ['required', 'string', 'max:255'],
            'nama_nasabah' => ['required', 'string', 'max:255'],
            'nomor_rekening' => ['required', 'string', 'max:255'],
            'no_grup' => ['nullable', 'string', 'max:255'],
            'sub_agent' => ['nullable', 'string', 'max:255'],
            'nomor_handphone' => ['nullable', 'string', 'max:255'],
            'nomor_kartu_atm' => ['nullable', 'string', 'max:255'],
            'valid_thru' => ['nullable', 'string', 'regex:/^\d{2}\/\d{2}$/'],
            'jenis_kartu_atm' => ['nullable', 'string', 'max:255'],
            'cabang_bank' => ['nullable', 'string', 'max:255'],
            'alamat_email' => ['nullable', 'string', 'email', 'max:255'],
            'password_email' => ['nullable', 'string', 'max:255'],
            'username_mbanking' => ['nullable', 'string', 'max:255'],
            'ibu_kandung' => ['nullable', 'string', 'max:255'],
            $imageKey => ['array'],
            $imageKey.'.*' => ['image', 'max:5120'],
        ];
    }

    /**
     * Normalisasi atribut rekening dari data tervalidasi (string kosong → null).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, string|null>
     */
    protected function rekeningAttributes(array $validated): array
    {
        $attributes = [
            'jenis_rekening' => $validated['jenis_rekening'],
            'bank' => $validated['bank'],
            'nama_nasabah' => $validated['nama_nasabah'],
            'nomor_rekening' => $validated['nomor_rekening'],
        ];

        foreach ([
            'no_grup',
            'sub_agent',
            'nomor_handphone',
            'nomor_kartu_atm',
            'valid_thru',
            'jenis_kartu_atm',
            'cabang_bank',
            'alamat_email',
            'password_email',
            'username_mbanking',
            'ibu_kandung',
        ] as $field) {
            $attributes[$field] = ($validated[$field] ?? null) ?: null;
        }

        return $attributes;
    }
}
