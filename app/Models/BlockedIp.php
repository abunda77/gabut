<?php

namespace App\Models;

use Database\Factories\BlockedIpFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Daftar alamat IP yang ditolak middleware BlockIpAddress.
 *
 * @property string $id
 * @property string $ip_address
 * @property string|null $reason
 * @property int|null $blocked_by
 * @property string|null $blocked_by_name
 * @property Carbon|null $blocked_until
 * @property bool $is_active
 * @property int $hits
 * @property Carbon|null $last_hit_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BlockedIp extends Model
{
    /** @use HasFactory<BlockedIpFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ip_address',
        'reason',
        'blocked_by',
        'blocked_by_name',
        'blocked_until',
        'is_active',
        'hits',
        'last_hit_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hits' => 'integer',
            'blocked_until' => 'datetime',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /**
     * Hanya entri yang benar-benar menolak request saat ini.
     * Satu-satunya definisi "sedang diblokir" untuk middleware, filter, dan kandidat.
     *
     * @param  Builder<BlockedIp>  $query
     * @return Builder<BlockedIp>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('blocked_until')
                    ->orWhere('blocked_until', '>', now());
            });
    }

    /**
     * @param  Builder<BlockedIp>  $query
     * @return Builder<BlockedIp>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query->where('ip_address', 'like', $like)
                ->orWhere('reason', 'like', $like)
                ->orWhere('blocked_by_name', 'like', $like);
        });
    }

    /**
     * Filter dropdown: active / expired / inactive.
     *
     * @param  Builder<BlockedIp>  $query
     * @return Builder<BlockedIp>
     */
    public function scopeFilterState(Builder $query, ?string $state): Builder
    {
        return match ($state) {
            'active' => $query->active(),
            'expired' => $query->where('is_active', true)
                ->whereNotNull('blocked_until')
                ->where('blocked_until', '<=', now()),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }

    public function isExpired(): bool
    {
        return $this->blocked_until !== null && $this->blocked_until->isPast();
    }

    public function isCurrentlyBlocking(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    public function statusLabel(): string
    {
        return match (true) {
            ! $this->is_active => 'Nonaktif',
            $this->isExpired() => 'Kedaluwarsa',
            $this->blocked_until !== null => 'Aktif (sementara)',
            default => 'Aktif (permanen)',
        };
    }

    public function statusColor(): string
    {
        return match (true) {
            ! $this->is_active => 'zinc',
            $this->isExpired() => 'amber',
            $this->blocked_until !== null => 'sky',
            default => 'rose',
        };
    }

    /**
     * Dipanggil middleware setiap kali request ditolak.
     */
    public function registerHit(): void
    {
        $this->increment('hits', 1, ['last_hit_at' => now()]);
    }
}
