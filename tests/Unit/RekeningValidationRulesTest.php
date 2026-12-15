<?php

namespace Tests\Unit;

use App\Concerns\RekeningValidationRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RekeningValidationRulesTest extends TestCase
{
    public function test_rules_cover_all_fifteen_fields_and_image_key(): void
    {
        $helper = $this->helper();

        $fields = [
            'jenis_rekening',
            'bank',
            'nama_nasabah',
            'nomor_rekening',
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
        ];

        $rules = $helper->rules('images');

        foreach ($fields as $field) {
            $this->assertArrayHasKey($field, $rules);
        }

        $this->assertArrayHasKey('images', $rules);
        $this->assertArrayHasKey('images.*', $rules);

        $defaultRules = $helper->rules();

        $this->assertArrayHasKey('newImages', $defaultRules);
        $this->assertArrayHasKey('newImages.*', $defaultRules);
    }

    public function test_empty_strings_become_null_for_nullable_fields(): void
    {
        $attributes = $this->helper()->attrs([
            'jenis_rekening' => 'personal',
            'bank' => 'BCA',
            'nama_nasabah' => 'Budi',
            'nomor_rekening' => '1234567890',
            'no_grup' => '',
            'sub_agent' => '',
            'nomor_handphone' => '',
            'nomor_kartu_atm' => '',
            'valid_thru' => '',
            'jenis_kartu_atm' => '',
            'cabang_bank' => '',
            'alamat_email' => '',
            'password_email' => '',
            'username_mbanking' => '',
            'ibu_kandung' => '',
        ]);

        $this->assertSame('personal', $attributes['jenis_rekening']);
        $this->assertSame('BCA', $attributes['bank']);
        $this->assertSame('Budi', $attributes['nama_nasabah']);
        $this->assertSame('1234567890', $attributes['nomor_rekening']);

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
            $this->assertNull($attributes[$field], $field);
        }
    }

    public function test_valid_thru_must_match_month_slash_year(): void
    {
        $rules = $this->helper()->rules();
        $payload = [
            'jenis_rekening' => 'personal',
            'bank' => 'BCA',
            'nama_nasabah' => 'Budi',
            'nomor_rekening' => '1234567890',
        ];

        $this->assertTrue(Validator::make([...$payload, 'valid_thru' => '13/2028'], $rules)->fails());
        $this->assertFalse(Validator::make([...$payload, 'valid_thru' => '12/28'], $rules)->fails());
    }

    private function helper(): object
    {
        return new class
        {
            use RekeningValidationRules;

            /**
             * @return array<string, mixed>
             */
            public function rules(string $imageKey = 'newImages'): array
            {
                return $this->rekeningRules($imageKey);
            }

            /**
             * @param  array<string, mixed>  $validated
             * @return array<string, string|null>
             */
            public function attrs(array $validated): array
            {
                return $this->rekeningAttributes($validated);
            }
        };
    }
}
