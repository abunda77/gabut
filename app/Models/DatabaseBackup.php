<?php

namespace App\Models;

use Database\Factories\DatabaseBackupFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * Riwayat file backup database MySQL beserta hasilnya.
 *
 * @property int $id
 * @property string $filename
 * @property string $path
 * @property int $size_bytes
 * @property string $type
 * @property string $status
 * @property string|null $error
 * @property int|null $created_by
 * @property string|null $created_by_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DatabaseBackup extends Model
{
    /** @use HasFactory<DatabaseBackupFactory> */
    use HasFactory;

    public const TYPE_MANUAL = 'manual';

    public const TYPE_AUTO = 'auto';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'filename',
        'path',
        'size_bytes',
        'type',
        'status',
        'error',
        'created_by',
        'created_by_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<DatabaseBackup>  $query
     * @return Builder<DatabaseBackup>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query->where('filename', 'like', $like)
                ->orWhere('created_by_name', 'like', $like);
        });
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    /**
     * Ukuran file dalam satuan terbaca, misal "1.66 MB".
     */
    public function humanSize(): string
    {
        return $this->isSuccessful()
            ? Number::fileSize($this->size_bytes, precision: 2)
            : '—';
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_AUTO ? 'Otomatis' : 'Manual';
    }

    public function typeColor(): string
    {
        return $this->type === self::TYPE_AUTO ? 'zinc' : 'sky';
    }

    public function statusLabel(): string
    {
        return $this->isSuccessful() ? 'Sukses' : 'Gagal';
    }

    public function statusColor(): string
    {
        return $this->isSuccessful() ? 'green' : 'rose';
    }
}
