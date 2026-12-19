<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Catatan request yang bersifat append-only (tanpa updated_at).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $user_name
 * @property string|null $guard
 * @property string $method
 * @property string $url
 * @property string|null $route_name
 * @property int $status_code
 * @property string $ip_address
 * @property string|null $user_agent
 * @property string|null $referer
 * @property int|null $duration_ms
 * @property string|null $error
 * @property string|null $session_id
 * @property Carbon $created_at
 */
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'user_name',
        'guard',
        'method',
        'url',
        'route_name',
        'status_code',
        'ip_address',
        'user_agent',
        'referer',
        'duration_ms',
        'error',
        'session_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Pencarian bebas pada URL, route, IP, dan nama pengguna.
     *
     * @param  Builder<ActivityLog>  $query
     * @return Builder<ActivityLog>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query->where('url', 'like', $like)
                ->orWhere('route_name', 'like', $like)
                ->orWhere('ip_address', 'like', $like)
                ->orWhere('user_name', 'like', $like);
        });
    }

    /**
     * Filter method HTTP, misal "GET".
     *
     * @param  Builder<ActivityLog>  $query
     * @return Builder<ActivityLog>
     */
    public function scopeFilterMethod(Builder $query, ?string $method): Builder
    {
        $method = strtoupper(trim((string) $method));

        return $method === '' ? $query : $query->where('method', $method);
    }

    /**
     * Filter kelompok status: 2xx, 3xx, 4xx, atau 5xx.
     *
     * @param  Builder<ActivityLog>  $query
     * @return Builder<ActivityLog>
     */
    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        $status = strtolower(trim((string) $status));

        if (preg_match('/^([1-5])xx$/', $status, $matches) !== 1) {
            return $query;
        }

        $class = (int) $matches[1];

        return $query->whereBetween('status_code', [$class * 100, $class * 100 + 99]);
    }

    /**
     * Warna badge method HTTP pada tampilan.
     */
    public function methodColor(): string
    {
        return match ($this->method) {
            'POST' => 'green',
            'PUT', 'PATCH' => 'amber',
            'DELETE' => 'rose',
            default => 'zinc',
        };
    }

    /**
     * Warna badge status pada tampilan.
     */
    public function statusColor(): string
    {
        return match (true) {
            $this->status_code >= 500 => 'rose',
            $this->status_code >= 400 => 'amber',
            $this->status_code >= 300 => 'sky',
            default => 'green',
        };
    }
}
