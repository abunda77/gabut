<?php

namespace App\Models;

use Database\Factories\RekeningFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $jenis_rekening
 * @property string|null $no_grup
 * @property string $bank
 * @property string $nama_nasabah
 * @property string|null $sub_agent
 * @property string|null $nomor_handphone
 * @property string $nomor_rekening
 * @property string|null $nomor_kartu_atm
 * @property string|null $valid_thru
 * @property string|null $jenis_kartu_atm
 * @property string|null $cabang_bank
 * @property string|null $alamat_email
 * @property string|null $password_email
 * @property string|null $username_mbanking
 * @property string|null $ibu_kandung
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection<int, RekeningImage> $images
 */
class Rekening extends Model
{
    /** @use HasFactory<RekeningFactory> */
    use HasFactory;

    public const JENIS_PERSONAL = 'personal';

    public const JENIS_PT = 'pt';

    /**
     * Daftar bank yang tersedia pada pilihan formulir rekening.
     *
     * @var list<string>
     */
    public const BANKS = [
        'BCA',
        'BRI',
        'BNI',
        'Mandiri',
        'BSI',
        'BTN',
        'CIMB Niaga',
        'Permata',
        'Danamon',
        'OCBC',
        'Panin',
        'Mega',
        'BTPN',
        'Muamalat',
        'Bukopin',
        'BJB',
        'Bank DKI',
        'Bank Jateng',
        'Bank Jatim',
        'Bank Sumut',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'jenis_rekening',
        'no_grup',
        'bank',
        'nama_nasabah',
        'sub_agent',
        'nomor_handphone',
        'nomor_rekening',
        'nomor_kartu_atm',
        'valid_thru',
        'jenis_kartu_atm',
        'cabang_bank',
        'alamat_email',
        'password_email',
        'username_mbanking',
        'ibu_kandung',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_email' => 'encrypted',
        ];
    }

    /**
     * @return HasMany<RekeningImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(RekeningImage::class);
    }
}
