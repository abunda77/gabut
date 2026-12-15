<?php

namespace App\Http\Requests\Mobile;

use App\Concerns\RekeningValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class RekeningRequest extends FormRequest
{
    use RekeningValidationRules;

    /**
     * Hanya pengguna dengan izin rekening.manage yang boleh menyimpan.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('rekening.manage') ?? false;
    }

    /**
     * Aturan validasi yang sama dengan komponen Livewire desktop.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->rekeningRules('images');
    }
}
