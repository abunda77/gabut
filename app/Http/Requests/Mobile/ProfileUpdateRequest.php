<?php

namespace App\Http\Requests\Mobile;

use App\Concerns\ProfileValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Semua pengguna terautentikasi boleh memperbarui profilnya sendiri.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Samakan perilaku dengan desktop: email huruf kecil sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames')) {
            $this->merge(['email' => Str::lower((string) $this->input('email'))]);
        }
    }

    /**
     * Aturan yang sama dengan halaman profil desktop.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->profileRules($this->user()->id);
    }
}
