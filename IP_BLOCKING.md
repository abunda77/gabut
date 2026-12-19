# IP Blocking — Panduan Implementasi di Project Laravel Lain

Dokumentasi ini menjelaskan cara kerja menu **Blocked IPs** (`/rekening/blocked-ips`) yang bersinergi dengan menu **Activity** (`/rekening/activities`), lalu memandu penerapannya di project Laravel lain dari nol.

Semua path, nama kelas, dan config key di bawah mengikuti implementasi referensi di repository ini, sehingga bisa disalin langsung. Bagian **[Adaptasi](#21-adaptasi-untuk-project-lain)** menjelaskan cara menyesuaikannya bila project tujuan tidak memakai Livewire, tidak memakai Flux UI, atau memakai paket activity log pihak ketiga.

Daftar isi:

1. [Ringkasan](#1-ringkasan)
2. [Konsep sinergi Activity → Blocked IPs](#2-konsep-sinergi-activity--blocked-ips)
3. [Prasyarat & kompatibilitas](#3-prasyarat--kompatibilitas)
4. [Peta file](#4-peta-file)
5. [Langkah 1 — Activity log sebagai sumber data](#5-langkah-1--activity-log-sebagai-sumber-data)
6. [Langkah 2 — Config `ip-blocking`](#6-langkah-2--config-ip-blocking)
7. [Langkah 3 — Migration `blocked_ips`](#7-langkah-3--migration-blocked_ips)
8. [Langkah 4 — Model `BlockedIp`](#8-langkah-4--model-blockedip)
9. [Langkah 5 — Middleware `BlockIpAddress`](#9-langkah-5--middleware-blockipaddress)
10. [Langkah 6 — Registrasi middleware (urutan krusial)](#10-langkah-6--registrasi-middleware-urutan-krusial)
11. [Langkah 7 — Livewire component](#11-langkah-7--livewire-component)
12. [Langkah 8 — View Blade](#12-langkah-8--view-blade)
13. [Langkah 9 — Route dan menu](#13-langkah-9--route-dan-menu)
14. [Langkah 10 — Tombol blokir di halaman Activity](#14-langkah-10--tombol-blokir-di-halaman-activity)
15. [Langkah 11 — Kecualikan halaman admin dari log](#15-langkah-11--kecualikan-halaman-admin-dari-log)
16. [Query kandidat: cara kerja & tuning](#16-query-kandidat-cara-kerja--tuning)
17. [Test](#17-test)
18. [Checklist verifikasi manual](#18-checklist-verifikasi-manual)
19. [Keamanan & jebakan](#19-keamanan--jebakan)
20. [Operasional harian](#20-operasional-harian)
21. [Adaptasi untuk project lain](#21-adaptasi-untuk-project-lain)
22. [Troubleshooting](#22-troubleshooting)

---

## 1. Ringkasan

Dua menu yang saling melengkapi:

| Menu | Route | Fungsi |
| --- | --- | --- |
| **Activity** | `/rekening/activities` | Merekam **setiap** request (method, status, URL, IP, user agent, durasi). Menjadi *sumber informasi* dan *audit trail*. |
| **Blocked IPs** | `/rekening/blocked-ips` | Mengelola daftar IP yang **ditolak** middleware. Menampilkan *kandidat* yang diambil dari data Activity. |

Alurnya:

- Activity **mengumpulkan** siapa mengakses apa dan berakhir dengan status berapa.
- Blocked IPs **membaca** data itu, mengelompokkan IP dengan response gagal (4xx/5xx) terbanyak, lalu menawarkannya sebagai kandidat blokir. Keputusan blokir tetap di tangan admin — tidak ada pemblokiran otomatis.
- Middleware `BlockIpAddress` **menegakkan** daftar blokir dan setiap penolakan **tercatat kembali** ke Activity sebagai response `403`, sehingga jejaknya tetap terlihat dan tidak hilang dari audit.

Prinsip desain yang dipakai:

- **Manual dengan bantuan data.** Deteksi kandidat hanya saran; tidak pernah memblokir sendiri. Ini menghindari salah blokir IP kantor/NAT bersama.
- **Blokir bertingkat waktu.** Permanen atau sementara (`blocked_until`), dan bisa dinonaktifkan tanpa dihapus.
- **Tidak bisa mengunci diri sendiri.** IP pemakai saat ini tidak boleh diblokir lewat form, dan loopback selalu diizinkan.
- **Penolakan tetap terekam.** Middleware blokir dipasang *di dalam* middleware logger.

---

## 2. Konsep sinergi Activity → Blocked IPs

```
                       ┌──────────────────────────────────────────┐
   request masuk  ───► │ Middleware grup web/api                  │
                       │                                          │
                       │  1. LogActivity     (mencatat request)   │
                       │  2. BlockIpAddress  (menolak bila diblokir) │
                       └───────────────┬──────────────────────────┘
                                       │
             ┌─────────────────────────┴──────────────────────────┐
             │                                                    │
   200/302/404/500 (lolos / error biasa)              403 (IP diblokir)
             │                                                    │
             ▼                                                    │
     ┌───────────────┐  ditolak juga dicatat (403) ────────────────┘
     │ activity_logs │ ─────────────────────────────┐
     └───────┬───────┘                              │
             │                                      │
             │  agregasi: IP + count(status>=400)   │  hits++ / last_hit_at
             │  dalam N jam terakhir               │
             ▼                                      ▼
     ┌─────────────────────┐                 ┌───────────────┐
     │ Panel "Kandidat"    │  admin klik  ─► │  blocked_ips  │
     │ di /blocked-ips     │  "Blokir"       └───────┬───────┘
     └─────────────────────┘  atau lewat form        │
                                     ▲                │
                                     │  tombol blokir │
                              /activities ────────────┘
```

Poin penting yang membuat sinergi ini bekerja:

1. **Satu sumber kebenaran untuk IP.** `activity_logs.ip_address` dipakai sebagai dasar deteksi, jadi tidak ada tabel tambahan untuk melacak “siapa dari mana”.
2. **Urutan middleware menentukan audit.** `BlockIpAddress` berada di dalam `LogActivity`; kalau dibalik, request yang ditolak 403 tidak akan pernah tercatat.
3. **Kandidat mengecualikan IP yang sudah diblokir**, supaya daftar saran tidak penuh oleh IP yang sudah ditangani.
4. **ID saling melengkapi:** Activity menjawab “apa yang terjadi”, Blocked IPs menjawab “apa yang harus/telah dihentikan”.

---

## 3. Prasyarat & kompatibilitas

Implementasi referensi memakai:

- PHP 8.2+ dan Laravel 12 (struktur `bootstrap/app.php`, tanpa `Http/Kernel.php`)
- Livewire 4 (`WithPagination`, atribut `#[Layout]`, `#[Title]`)
- Flux UI 2 (`flux:*` component) — opsional, lihat bagian adaptasi
- spatie/laravel-permission (route middleware `role:...`) — opsional
- Pest 4 untuk test — opsional (bisa diganti PHPUnit)

Yang **wajib** ada di project tujuan:

- Tabel + model activity log yang menyimpan minimal: `ip_address`, `status_code`, `created_at` (dan idealnya `method`, `url`, `user_name`, `guard`, `user_agent`).
- Middleware yang mencatat request tersebut (bagian [Langkah 1](#5-langkah-1--activity-log-sebagai-sumber-data)).

Untuk Laravel 10 atau lebih lama, ganti registrasi middleware gaya `bootstrap/app.php` dengan `app/Http/Kernel.php` pada `$middlewareGroups['web']`/`['api']` — lihat catatan di [Langkah 6](#10-langkah-6--registrasi-middleware-urutan-krusial).

---

## 4. Peta file

| File | Peran |
| --- | --- |
| `config/ip-blocking.php` | Saklar fitur, whitelist, ambang deteksi kandidat |
| `config/activity-log.php` | Konfigurasi logger (path dikecualikan, retensi) |
| `database/migrations/xxxx_create_activity_logs_table.php` | Tabel sumber data |
| `database/migrations/xxxx_create_blocked_ips_table.php` | Tabel daftar blokir |
| `app/Models/ActivityLog.php` | Model log + scope pencarian/filter |
| `app/Models/BlockedIp.php` | Model blokir + scope `active()` / `filterState()` |
| `app/Http/Middleware/LogActivity.php` | Mencatat request |
| `app/Http/Middleware/BlockIpAddress.php` | Menegakkan blokir |
| `bootstrap/app.php` | Registrasi kedua middleware (urutan penting) |
| `app/Livewire/Rekening/BlockedIpCrud.php` | Layar daftar blokir + kandidat |
| `resources/views/livewire/rekening/blocked-ip-crud.blade.php` | Tampilan layar |
| `resources/views/livewire/rekening/activity-log-crud.blade.php` | Tampilan Activity + tombol blokir |
| `routes/web.php` | Dua route admin |
| `tests/Feature/Rekening/BlockedIpTest.php` | Test middleware + CRUD + kandidat |

---

## 5. Langkah 1 — Activity log sebagai sumber data

Kalau project tujuan **sudah** punya activity log yang menyimpan IP dan status code, lewati bagian ini. Kalau belum, ini versi minimal yang kompatibel.

### 5.1 Migration `activity_logs`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 36)->nullable()->index();
            $table->string('user_name')->nullable();
            $table->string('guard', 20)->nullable();
            $table->string('method', 10);
            $table->text('url');
            $table->string('route_name')->nullable();
            $table->unsignedSmallInteger('status_code')->index();
            $table->string('ip_address', 45)->index();   // IPv6 muat di 45 karakter
            $table->text('user_agent')->nullable();
            $table->text('referer')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('payload')->nullable();
            $table->string('error')->nullable();
            $table->string('session_id')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
```

Indeks yang **wajib** untuk fitur ini: `ip_address` dan `status_code`, plus `created_at` untuk filter rentang waktu kandidat.

### 5.2 Model minimal

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    // Log bersifat append-only.
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_name', 'guard', 'method', 'url', 'route_name',
        'status_code', 'ip_address', 'user_agent', 'referer', 'duration_ms',
        'payload', 'error', 'session_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
```

### 5.3 Middleware `LogActivity`

Bentuk ringkasnya (versi lengkap ada di `app/Http/Middleware/LogActivity.php`):

```php
<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->record(
                $request,
                $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500,
                (int) ((microtime(true) - $startedAt) * 1000),
                $exception,
            );

            throw $exception;
        }

        $this->record($request, $response->getStatusCode(), (int) ((microtime(true) - $startedAt) * 1000));

        return $response;
    }

    protected function record(Request $request, int $statusCode, int $durationMs, ?Throwable $exception = null): void
    {
        if (! $this->shouldLog($request)) {
            return;
        }

        try {
            ActivityLog::create([
                'user_id' => $request->user()?->getAuthIdentifier(),
                'user_name' => $request->user()?->name,
                'method' => strtoupper($request->method()),
                'url' => $request->fullUrl(),
                'route_name' => $request->route()?->getName(),
                'status_code' => $statusCode,
                'ip_address' => (string) ($request->ip() ?? 'unknown'),
                'user_agent' => (string) $request->userAgent(),
                'referer' => (string) $request->headers->get('referer'),
                'duration_ms' => $durationMs,
                'error' => $exception ? $exception::class.': '.$exception->getMessage() : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $error) {
            report($error);   // logging tidak boleh menggagalkan request
        }
    }

    /** Request plumbing UI, health check, dan aset statis tidak perlu dicatat. */
    protected function shouldLog(Request $request): bool
    {
        if (! config('activity-log.enabled')) {
            return false;
        }

        if (in_array($request->method(), config('activity-log.ignore_methods', []), true)) {
            return false;
        }

        foreach (config('activity-log.ignore_paths', []) as $pattern) {
            if ($request->is($pattern)) {
                return false;
            }
        }

        return true;
    }
}
```

Dua hal yang tidak boleh dihilangkan: `try/catch` di sekitar penulisan log, dan pencatatan status dari exception (agar 403/404/500 tetap tercatat).

---

## 6. Langkah 2 — Config `ip-blocking`

`config/ip-blocking.php`:

```php
<?php

return [

    // Saklar utama. Matikan saat import data besar atau investigasi insiden.
    'enabled' => env('IP_BLOCKING_ENABLED', true),

    // Alamat yang tidak pernah diblokir walau ada di tabel blocked_ips.
    // Loopback wajib ada agar akses lokal & health check tidak ikut terkunci.
    'whitelist' => array_filter(array_map('trim', explode(',', (string) env(
        'IP_BLOCKING_WHITELIST',
        '127.0.0.1,::1',
    )))),

    // Deteksi kandidat dari activity_logs (saran saja, bukan auto-block).
    'candidate_window_hours' => env('IP_BLOCKING_CANDIDATE_HOURS', 24),
    'candidate_min_failures' => env('IP_BLOCKING_CANDIDATE_MIN_FAILURES', 5),
    'candidate_limit' => env('IP_BLOCKING_CANDIDATE_LIMIT', 10),
];
```

Nilai default yang masuk akal untuk produksi kecil/menengah: `min_failures` 5–20 dalam 24 jam. Terlalu rendah membuat crawler biasa ikut muncul sebagai kandidat; terlalu tinggi membuat brute force tidak terdeteksi.

---

## 7. Langkah 3 — Migration `blocked_ips`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->uuid('id')->primary();                        // atau $table->id()
            $table->string('ip_address', 45)->unique();           // satu baris per IP
            $table->string('reason')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('blocked_by_name')->nullable();        // snapshot nama admin
            $table->timestamp('blocked_until')->nullable()->index(); // NULL = permanen
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('hits')->default(0);          // jumlah request ditolak
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_ips');
    }
};
```

Alasan tiap kolom:

- `ip_address` **unique** — mencegah duplikat dan sekaligus jadi jalur lookup tercepat di middleware.
- `blocked_until` NULL = permanen; ada nilai = blokir sementara yang kedaluwarsa sendiri tanpa cron.
- `blocked_by_name` disimpan sebagai snapshot agar riwayat tetap terbaca walau user admin dihapus (`nullOnDelete` pada FK).
- `hits` + `last_hit_at` memberi bukti apakah blokir benar-benar menahan trafik.
- UUID dipakai karena konvensi internal project ini; `$table->id()` juga sah.

---

## 8. Langkah 4 — Model `BlockedIp`

`app/Models/BlockedIp.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedIp extends Model
{
    use HasUuids;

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

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hits' => 'integer',
            'blocked_until' => 'datetime',
            'last_hit_at' => 'datetime',
        ];
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /** Hanya entri yang benar-benar menolak request saat ini. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $query) {
                $query->whereNull('blocked_until')
                    ->orWhere('blocked_until', '>', now());
            });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('ip_address', 'like', "%{$term}%")
                ->orWhere('reason', 'like', "%{$term}%")
                ->orWhere('blocked_by_name', 'like', "%{$term}%");
        });
    }

    /** Filter dropdown: active / expired / inactive. */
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
            $this->blocked_until !== null => 'blue',
            default => 'red',
        };
    }

    /** Dipanggil middleware setiap kali request ditolak. */
    public function registerHit(): void
    {
        $this->increment('hits', 1, ['last_hit_at' => now()]);
    }
}
```

`scopeActive()` adalah satu-satunya definisi “sedang diblokir”. Middleware, filter tabel, dan kandidat semuanya memakai scope ini supaya tidak ada perbedaan tafsir antara tampilan dan penegakan.

---

## 9. Langkah 5 — Middleware `BlockIpAddress`

`app/Http/Middleware/BlockIpAddress.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockIpAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('ip-blocking.enabled')) {
            return $next($request);
        }

        $ip = (string) ($request->ip() ?? '');

        if ($ip === '' || $this->isWhitelisted($ip)) {
            return $next($request);
        }

        $blocked = BlockedIp::query()
            ->active()                    // is_active + belum kedaluwarsa
            ->where('ip_address', $ip)     // kolom unique -> indeks dipakai
            ->first();

        if (! $blocked) {
            return $next($request);
        }

        $blocked->registerHit();           // bukti trafik yang tertahan

        abort(403, 'Akses dari alamat IP Anda diblokir. Hubungi administrator.');
    }

    protected function isWhitelisted(string $ip): bool
    {
        return in_array($ip, (array) config('ip-blocking.whitelist', []), true);
    }
}
```

Catatan implementasi:

- Middleware ini **tidak** memeriksa user. Blokir berlaku untuk guest maupun user login; kalau hanya ingin memblokir guest, tambahkan `if ($request->user()) { return $next($request); }` — tapi konsekuensinya IP penyerang yang sudah punya akun tetap lolos.
- `abort(403)` dipilih (bukan 429/444) agar tercatat sebagai 4xx oleh Activity dan tampil sebagai halaman error standar Laravel.
- `registerHit()` memakai `increment()` sehingga hanya menulis satu kolom, bukan menyimpan ulang seluruh model.

---

## 10. Langkah 6 — Registrasi middleware (urutan krusial)

`bootstrap/app.php` (Laravel 11/12):

```php
use App\Http\Middleware\BlockIpAddress;
use App\Http\Middleware\LogActivity;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(/* ... */)
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        // LogActivity LEBIH DULU, BlockIpAddress di dalamnya.
        // Dengan urutan ini, request yang ditolak 403 tetap tercatat di Activity.
        $middleware->web(append: [LogActivity::class, BlockIpAddress::class]);
        $middleware->api(append: [LogActivity::class, BlockIpAddress::class]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            // ...
        ]);
    })
```

Aturan mainnya:

- **Jangan** `prepend()` `BlockIpAddress`. `prepend` menempatkannya paling luar, sehingga `abort(403)` terjadi sebelum `LogActivity` sempat membungkus request → penolakan tidak tercatat.
- `append()` menaruh middleware di ujung grup. Urutan di dalam array = urutan eksekusi: yang pertama membungkus yang berikutnya.
- Daftarkan di grup `web` **dan** `api`. Livewire melakukan POST ke `/livewire/update` yang termasuk grup `web`, jadi interaksi Livewire ikut tertolak tanpa konfigurasi tambahan.
- Kalau project memakai CDN/load balancer, `trustProxies()` wajib benar. Tanpa itu `$request->ip()` berisi IP proxy, dan memblokirnya akan memutus seluruh trafik.

Untuk **Laravel 10 ke bawah** (`app/Http/Kernel.php`):

```php
protected $middlewareGroups = [
    'web' => [
        // ... middleware bawaan ...
        \App\Http\Middleware\LogActivity::class,
        \App\Http\Middleware\BlockIpAddress::class,
    ],
    'api' => [
        // ... middleware bawaan ...
        \App\Http\Middleware\LogActivity::class,
        \App\Http\Middleware\BlockIpAddress::class,
    ],
];
```

---

## 11. Langkah 7 — Livewire component

`app/Livewire/Rekening/BlockedIpCrud.php` — satu layar penuh untuk daftar blokir **dan** panel kandidat.

```php
<?php

namespace App\Livewire\Rekening;

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
#[Title('Blocked IPs')]
class BlockedIpCrud extends Component
{
    use WithPagination;

    private const SORTABLE = ['ip_address', 'hits', 'blocked_until', 'last_hit_at', 'created_at'];

    public string $search = '';
    public string $filterState = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public int $perPage = 15;

    // Form
    public ?string $editId = null;
    public string $ipAddress = '';
    public string $reason = '';
    public string $blockedUntil = '';
    public bool $permanent = true;
    public bool $showModal = false;

    // Konfirmasi hapus & modal detail
    public bool $showDeleteModal = false;
    public ?string $deleteId = null;
    public bool $showViewModal = false;
    public ?BlockedIp $viewingBlock = null;

    /**
     * Halaman Activity menautkan ke sini dengan ?ip=... untuk mengisi form.
     */
    public function mount(): void
    {
        $this->authorizeAccess();

        $ip = trim((string) request()->query('ip', ''));

        if ($ip === '') {
            return;
        }

        $existing = BlockedIp::query()->where('ip_address', $ip)->first();

        if ($existing) {
            $this->openModal($existing->getKey());

            return;
        }

        $this->openModal();
        $this->ipAddress = $ip;
        $this->reason = 'Diblokir dari menu Activity.';
    }

    protected function rules(): array
    {
        return [
            'ipAddress' => [
                'required', 'string', 'max:45', 'ip',
                Rule::unique('blocked_ips', 'ip_address')->ignore($this->editId),
            ],
            'reason' => ['nullable', 'string', 'max:255'],
            'blockedUntil' => $this->permanent
                ? ['nullable', 'date', 'after:now']
                : ['required', 'date', 'after:now'],
        ];
    }

    protected function messages(): array
    {
        return [
            'ipAddress.required' => 'Alamat IP wajib diisi.',
            'ipAddress.ip' => 'Format alamat IP tidak valid.',
            'ipAddress.max' => 'Alamat IP maksimal 45 karakter.',
            'ipAddress.unique' => 'Alamat IP ini sudah ada pada daftar blokir.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
            'blockedUntil.required' => 'Tanggal berakhir wajib diisi untuk blokir sementara.',
            'blockedUntil.date' => 'Tanggal berakhir tidak valid.',
            'blockedUntil.after' => 'Tanggal berakhir harus setelah waktu sekarang.',
        ];
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedFilterState(): void { $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'desc';
        }
    }

    public function openModal(?string $id = null): void
    {
        $this->authorizeAccess();
        $this->resetValidation();
        $this->editId = $id;

        if ($id) {
            $blocked = BlockedIp::findOrFail($id);

            $this->ipAddress = $blocked->ip_address;
            $this->reason = $blocked->reason ?? '';
            $this->permanent = $blocked->blocked_until === null;
            $this->blockedUntil = $blocked->blocked_until?->format('Y-m-d\TH:i') ?? '';
        } else {
            $this->reset(['ipAddress', 'reason', 'blockedUntil']);
            $this->permanent = true;
        }

        $this->showModal = true;
    }

    /** Isi form dari kandidat yang disarankan. */
    public function blockCandidate(string $ip): void
    {
        $this->authorizeAccess();
        $this->openModal();
        $this->ipAddress = $ip;
        $this->reason = 'Terlalu banyak permintaan gagal pada menu Activity.';
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editId', 'ipAddress', 'reason', 'blockedUntil']);
        $this->permanent = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeAccess();
        $this->validate();

        // Pengaman: jangan sampai admin mengunci dirinya sendiri.
        if (trim($this->ipAddress) === (string) request()->ip()) {
            $this->addError('ipAddress', 'Anda tidak dapat memblokir alamat IP yang sedang Anda gunakan.');

            return;
        }

        $data = [
            'ip_address' => trim($this->ipAddress),
            'reason' => $this->reason !== '' ? $this->reason : null,
            'blocked_until' => $this->permanent || $this->blockedUntil === ''
                ? null
                : Carbon::parse($this->blockedUntil),
        ];

        if ($this->editId) {
            BlockedIp::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Daftar blokir IP berhasil diperbarui.');
        } else {
            $data['blocked_by'] = auth()->id();
            $data['blocked_by_name'] = auth()->user()?->name;
            BlockedIp::create($data);
            session()->flash('success', 'Alamat IP berhasil diblokir.');
        }

        $this->closeModal();
    }

    /** Aktif/nonaktifkan tanpa menghapus riwayat. */
    public function toggleActive(string $id): void
    {
        $this->authorizeAccess();

        $blocked = BlockedIp::findOrFail($id);
        $blocked->update(['is_active' => ! $blocked->is_active]);

        session()->flash('success', $blocked->is_active
            ? 'Blokir IP diaktifkan kembali.'
            : 'Blokir IP dinonaktifkan.');
    }

    public function confirmDelete(string $id): void
    {
        $this->authorizeAccess();

        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function delete(): void
    {
        $this->authorizeAccess();

        if ($this->deleteId) {
            BlockedIp::findOrFail($this->deleteId)->delete();
            session()->flash('success', 'Entri blokir IP berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function view(string $id): void
    {
        $this->authorizeAccess();

        $this->viewingBlock = BlockedIp::with('blocker')->findOrFail($id);
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingBlock = null;
    }

    public function getRowsQuery()
    {
        return BlockedIp::query()
            ->with('blocker')
            ->search($this->search)
            ->filterState($this->filterState)
            ->orderBy($this->sortField, $this->sortDirection);
    }

    /**
     * Kandidat blokir: IP dengan response 4xx/5xx terbanyak pada rentang waktu.
     * Hanya saran; tidak pernah memblokir otomatis.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function candidates()
    {
        $hours = (int) config('ip-blocking.candidate_window_hours', 24);
        $minimum = (int) config('ip-blocking.candidate_min_failures', 5);

        return ActivityLog::query()
            ->select('ip_address', DB::raw('count(*) as failures'), DB::raw('max(created_at) as last_seen'))
            ->where('status_code', '>=', 400)
            ->where('created_at', '>=', now()->subHours($hours))
            ->whereNotIn('ip_address', BlockedIp::query()->select('ip_address'))
            ->groupBy('ip_address')
            ->havingRaw('count(*) >= ?', [$minimum])
            ->orderByDesc('failures')
            ->limit((int) config('ip-blocking.candidate_limit', 10))
            ->get()
            ->each(function ($row) {
                $row->last_seen = Carbon::parse($row->last_seen);
            });
    }

    /**
     * Route middleware TIDAK melindungi action Livewire; guard harus diulang.
     */
    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);
    }

    public function render()
    {
        return view('livewire.rekening.blocked-ip-crud', [
            'blockedIps' => $this->getRowsQuery()->paginate($this->perPage),
            'candidates' => $this->candidates(),
            'windowHours' => (int) config('ip-blocking.candidate_window_hours', 24),
            'minFailures' => (int) config('ip-blocking.candidate_min_failures', 5),
        ]);
    }
}
```

Tiga detail yang mudah terlewat saat diporting:

1. `authorizeAccess()` dipanggil di **setiap** action publik. `mount()` saja tidak cukup karena action Livewire datang lewat request terpisah yang tidak melewati route middleware.
2. `Rule::unique(...)->ignore($this->editId)` memakai primary key; kalau project memakai `$table->id()`, tipenya harus `int` (ganti `?string $editId` menjadi `?int`).
3. `blockedUntil` disimpan sebagai string format `Y-m-d\TH:i` (format `datetime-local`), lalu di-parse saat simpan. Jangan bind langsung ke `Carbon` — input HTML tidak bisa menampilkan objek Carbon.

---

## 12. Langkah 8 — View Blade

`resources/views/livewire/rekening/blocked-ip-crud.blade.php` memakai Flux UI. Bagian yang wajib ada (potongan penting, bukan file penuh):

**Panel kandidat — penghubung ke menu Activity:**

```blade
<div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-800/60 dark:bg-amber-950/20">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <flux:heading size="sm">Kandidat Blokir</flux:heading>
            <flux:text class="text-xs text-zinc-600 dark:text-zinc-400">
                IP dengan minimal {{ $minFailures }} response gagal (4xx/5xx) dalam {{ $windowHours }} jam terakhir.
                Kandidat tidak diblokir otomatis.
            </flux:text>
        </div>
        <flux:badge size="sm" color="amber">{{ $candidates->count() }} kandidat</flux:badge>
    </div>

    @if($candidates->isEmpty())
        <flux:text class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">
            Belum ada IP yang mencurigakan pada periode ini.
        </flux:text>
    @else
        <table class="mt-3 w-full text-left text-sm">
            <thead class="text-xs uppercase text-zinc-500 dark:text-zinc-400">
                <tr>
                    <th class="px-3 py-2 font-semibold">IP Address</th>
                    <th class="px-3 py-2 font-semibold">Kegagalan</th>
                    <th class="px-3 py-2 font-semibold">Terakhir</th>
                    <th class="px-3 py-2 text-center font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-amber-200/70 dark:divide-amber-800/50">
                @foreach($candidates as $candidate)
                    <tr wire:key="candidate-{{ $candidate->ip_address }}">
                        <td class="px-3 py-2 font-mono text-xs">{{ $candidate->ip_address }}</td>
                        <td class="px-3 py-2">
                            <flux:badge size="sm" color="amber">{{ $candidate->failures }}x</flux:badge>
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $candidate->last_seen->format('d M Y H:i') }}</td>
                        <td class="px-3 py-2 text-center">
                            <flux:button wire:click="blockCandidate('{{ $candidate->ip_address }}')"
                                size="sm" variant="filled">
                                Blokir
                            </flux:button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
```

**Tabel utama** menampilkan kolom: IP, status badge (`statusLabel()`/`statusColor()`), alasan, pemblokir + tanggal dibuat, `Berakhir` (`blocked_until` atau “Permanen”), `Ditolak (hits)`, `Terakhir Ditolak` (`last_hit_at?->diffForHumans()`), dan aksi (detail, edit, aktif/nonaktif, hapus):

```blade
<tr wire:key="blocked-ip-{{ $blocked->id }}">
    <td class="font-mono text-xs">{{ $blocked->ip_address }}</td>
    <td><flux:badge size="sm" :color="$blocked->statusColor()">{{ $blocked->statusLabel() }}</flux:badge></td>
    <td>{{ $blocked->reason ?: '—' }}</td>
    <td>
        {{ $blocked->blocked_by_name ?? $blocked->blocker?->name ?? 'System' }}
        <div class="text-xs">{{ $blocked->created_at->format('d M Y H:i') }}</div>
    </td>
    <td>{{ $blocked->blocked_until?->format('d M Y H:i') ?? 'Permanen' }}</td>
    <td><flux:badge size="sm" :color="$blocked->hits > 0 ? 'red' : 'zinc'">{{ $blocked->hits }}x</flux:badge></td>
    <td>{{ $blocked->last_hit_at?->diffForHumans() ?? '—' }}</td>
    <td>
        <flux:button wire:click="view('{{ $blocked->id }}')" size="sm" variant="ghost" icon="eye" />
        <flux:button wire:click="openModal('{{ $blocked->id }}')" size="sm" variant="ghost" icon="pencil" />
        <flux:button wire:click="toggleActive('{{ $blocked->id }}')" size="sm" variant="ghost"
            :icon="$blocked->is_active ? 'pause' : 'play'" />
        <flux:button wire:click="confirmDelete('{{ $blocked->id }}')" size="sm" variant="ghost" icon="trash" />
    </td>
</tr>
```

**Form blokir** (`flux:modal`) berisi: input IP, textarea alasan, checkbox `permanent`, dan field tanggal yang hanya tampil saat blokir sementara:

```blade
<form wire:submit="save" class="space-y-4">
    <flux:field>
        <flux:label>Alamat IP</flux:label>
        <flux:input wire:model="ipAddress" placeholder="contoh: 203.0.113.9" />
        <flux:error name="ipAddress" />
    </flux:field>

    <flux:field>
        <flux:label>Alasan</flux:label>
        <flux:textarea wire:model="reason" rows="3" placeholder="Alasan pemblokiran..." />
        <flux:error name="reason" />
    </flux:field>

    <flux:checkbox wire:model.live="permanent" label="Blokir permanen" />

    @if(! $permanent)
        <flux:field>
            <flux:label>Berakhir Pada</flux:label>
            <flux:input type="datetime-local" wire:model="blockedUntil" />
            <flux:error name="blockedUntil" />
        </flux:field>
    @endif

    <div class="flex justify-end gap-3 pt-4">
        <flux:button wire:click="closeModal" variant="ghost">Batal</flux:button>
        <flux:button type="submit" variant="primary">
            {{ $editId ? 'Simpan Perubahan' : 'Blokir IP' }}
        </flux:button>
    </div>
</form>
```

`wire:model.live` pada checkbox `permanent` penting: perubahan itu harus segera me-render ulang field `blockedUntil` yang bersifat kondisional.

---

## 13. Langkah 9 — Route dan menu

`routes/web.php`:

```php
Route::middleware(['auth', 'verified'])->prefix('rekening')->group(function () {
    // ... route lain ...

    Route::get('/blocked-ips', BlockedIpCrud::class)
        ->name('rekening.blocked-ips')
        ->middleware(['role:Super Admin']);

    Route::get('/activities', ActivityLogCrud::class)
        ->name('rekening.activities')
        ->middleware(['role:Super Admin']);
});
```

Menu sidebar (grup Administration, sejajar dengan Activity):

```blade
<flux:sidebar.item :href="route('rekening.blocked-ips')"
    :current="request()->routeIs('rekening.blocked-ips')" wire:navigate>
    <x-slot:icon>
        <div class="sidebar-icon-wrapper {{ request()->routeIs('rekening.blocked-ips') ? 'active' : '' }}">
            @include('flux::icon.no-symbol')
        </div>
    </x-slot:icon>
    <span class="nav-item-text">{{ __('Blocked IPs') }}</span>
</flux:sidebar.item>
```

Taruh tepat setelah item Activity: secara informasi keduanya satu rangkaian (melihat aktivitas → menindaklanjutinya).

---

## 14. Langkah 10 — Tombol blokir di halaman Activity

Ini penghubung utama kedua menu: dari baris log mana pun, admin bisa langsung memblokir IP-nya.

`resources/views/livewire/rekening/activity-log-crud.blade.php`, kolom aksi:

```blade
<td class="px-4 py-3 text-center">
    <div class="flex items-center justify-center gap-2">
        <flux:button wire:click="view({{ $log->id }})" size="sm" variant="ghost" icon="eye" />

        {{-- Kirim IP baris ini ke halaman Blocked IPs lewat query string --}}
        <flux:button :href="route('rekening.blocked-ips', ['ip' => $log->ip_address])"
            size="sm" variant="ghost" icon="no-symbol"
            class="text-red-500 hover:text-red-700" />
    </div>
</td>
```

Kontrak antar-halaman:

- `route('rekening.blocked-ips', ['ip' => $ip])` menghasilkan `/rekening/blocked-ips?ip=203.0.113.9` (parameter yang bukan route parameter otomatis jadi query string).
- `BlockedIpCrud::mount()` membaca `request()->query('ip')`. Kalau IP **belum** ada, form terbuka dengan IP dan alasan terisi. Kalau **sudah** ada, form membuka entri lama dalam mode edit — jadi tidak pernah muncul error “duplikat” saat admin mengklik ulang.

Alternatif tanpa query string: tambahkan action `blockIp(string $ip)` di `ActivityLogCrud` yang memanggil `$this->redirectRoute('rekening.blocked-ips', ['ip' => $ip])`, atau memanggil service `BlockedIp::create()` langsung dan memberi flash message. Cara query string dipilih karena form tetap memberi kesempatan admin menulis alasan dan masa berlaku.

---

## 15. Langkah 11 — Kecualikan halaman admin dari log

Halaman Activity dan Blocked IPs dikecualikan dari pencatatan supaya membuka halaman admin tidak menambah ribuan baris log yang tidak berguna:

`config/activity-log.php`:

```php
'ignore_paths' => [
    'up',
    'livewire/*',
    'rekening/activities*',
    'rekening/blocked-ips*',
    'build/*',
    'storage/*',
    'favicon.ico',
],

'ignore_methods' => ['HEAD', 'OPTIONS'],
```

Konsekuensi yang perlu disadari: request yang **ditolak** middleware blokir tetap dicatat, karena penolakan terjadi pada request ke halaman aplikasi (`/`, `/dashboard`, `/login`, `/api/...`), bukan ke halaman admin.

---

## 16. Query kandidat: cara kerja & tuning

Inti deteksinya satu query agregasi ke `activity_logs`:

```sql
SELECT ip_address,
       count(*)        AS failures,
       max(created_at) AS last_seen
FROM activity_logs
WHERE status_code >= 400
  AND created_at >= now() - interval '24 hours'      -- candidate_window_hours
  AND ip_address NOT IN (SELECT ip_address FROM blocked_ips)
GROUP BY ip_address
HAVING count(*) >= 5                                 -- candidate_min_failures
ORDER BY failures DESC
LIMIT 10;                                            -- candidate_limit
```

Yang perlu diperhatikan saat menaikkan skala:

- **`status_code >= 400`** mencakup 404 (crawler, URL salah) dan 403 (percobaan yang sudah diblokir). Karena itu `NOT IN (blocked_ips)` wajib ada, kalau tidak daftar kandidat dipenuhi IP yang sudah ditangani.
- Hasil query dihitung ulang setiap render komponen. Untuk tabel log puluhan juta baris, tambahkan indeks komposit `(created_at, status_code)` atau pindahkan agregasi ke tabel ringkasan/cache 5 menit:

  ```php
  return cache()->remember('blocked-ip-candidates', now()->addMinutes(5), fn () => /* query di atas */);
  ```
- **Jangan** memakai `DISTINCT` pada seluruh kolom log; agregasi `GROUP BY ip_address` sudah benar dan jauh lebih murah.
- Kalau butuh menangani pemindaian dari satu subnet, tambahkan dukungan CIDR di middleware (bukan di kandidat): simpan `ip_address` sebagai `203.0.113.0/24` dan cocokkan dengan `IpUtils::checkIp()` dari `symfony/http-foundation`.

---

## 17. Test

`tests/Feature/Rekening/BlockedIpTest.php` (Pest). Ringkasan cakupan:

```php
beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Super Admin');

    $this->regularUser = User::factory()->create();
    $this->regularUser->assignRole('User');
});

function createBlockedIp(string $ip, array $overrides = []): BlockedIp
{
    return BlockedIp::create(array_merge([
        'ip_address' => $ip,
        'reason' => 'Percobaan login berulang',
        'blocked_by_name' => 'Admin User',
        'is_active' => true,
    ], $overrides));
}

function createFailureLog(string $ip, int $statusCode = 404, int $total = 1): void
{
    for ($i = 0; $i < $total; $i++) {
        ActivityLog::create([
            'user_name' => 'Guest',
            'method' => 'GET',
            'url' => 'http://localhost/rekening/accounts',
            'route_name' => 'rekening.accounts',
            'status_code' => $statusCode,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }
}

it('rejects requests from a blocked ip address', function () {
    createBlockedIp('203.0.113.9');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/')->assertForbidden();

    expect(BlockedIp::where('ip_address', '203.0.113.9')->first()->hits)->toBe(1);
});

it('records refused requests on the activity log', function () {
    createBlockedIp('203.0.113.9');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/')->assertForbidden();

    expect(ActivityLog::where('ip_address', '203.0.113.9')->where('status_code', 403)->exists())->toBeTrue();
});

it('never blocks whitelisted or loopback addresses', function () {
    createBlockedIp('127.0.0.1');

    $this->get('/')->assertOk();

    expect(BlockedIp::where('ip_address', '127.0.0.1')->first()->hits)->toBe(0);
});

it('ignores inactive and expired entries', function () {
    createBlockedIp('203.0.113.11', ['is_active' => false]);
    createBlockedIp('203.0.113.12', ['blocked_until' => now()->subMinute()]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])->get('/')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])->get('/')->assertOk();
});

it('suggests ips with repeated failures from the activity log', function () {
    createFailureLog('198.51.100.20', 404, 5);

    $candidates = Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)->instance()->candidates();

    expect($candidates->pluck('ip_address')->all())->toContain('198.51.100.20');
});

it('refuses to block the address of the current request', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '127.0.0.1')
        ->call('save')
        ->assertHasErrors(['ipAddress']);

    expect(BlockedIp::count())->toBe(0);
});
```

Daftar test lengkap di repository ini (20 test) mencakup: penolakan & pencatatan hits, request yang tercatat sebagai 403, whitelist/loopback, entri nonaktif & kedaluwarsa, config `enabled=false`, akses halaman untuk Super Admin dan penolakan untuk role lain, tambah/edit/hapus/toggle, validasi (IP tidak valid, duplikat, tanggal wajib untuk blokir sementara), kandidat di atas/bawah ambang, pengecualian IP yang sudah diblokir, prefill dari kandidat, dan prefill dari `?ip=`.

**Kunci penulisan test middleware:** IP request palsu disetel dengan

```php
$this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/');
```

Jangan mengandalkan `127.0.0.1` bawaan test — alamat itu ada di whitelist sehingga tidak akan pernah diblokir.

---

## 18. Checklist verifikasi manual

Setelah implementasi:

- [ ] `php artisan migrate` sukses; tabel `blocked_ips` dan `activity_logs` ada beserta indeksnya.
- [ ] Buka menu Activity, klik tombol blokir pada satu baris → halaman Blocked IPs terbuka dengan IP dan alasan terisi.
- [ ] Simpan → entri muncul di tabel dengan status “Aktif (permanen)”.
- [ ] Dari perangkat/koneksi lain (atau `curl` dari IP lain), akses `/` → 403 dengan pesan yang benar.
- [ ] Kembali ke Activity → request tadi muncul sebagai `403`, dan kolom IP-nya sama.
- [ ] Di Blocked IPs, kolom “Ditolak” bertambah dan “Terakhir Ditolak” terisi.
- [ ] Blokir sementara dengan waktu 1 menit lalu tunggu → status berubah “Kedaluwarsa” dan akses kembali normal tanpa harus menghapus entri.
- [ ] Nonaktifkan entri (`pause`) → akses langsung normal, `hits` tidak bertambah.
- [ ] Coba blokir IP yang sedang dipakai → ditolak dengan pesan “tidak dapat memblokir alamat IP yang sedang Anda gunakan”.
- [ ] Set `IP_BLOCKING_ENABLED=false` → seluruh blokir diabaikan.
- [ ] User non-Super Admin membuka `/rekening/blocked-ips` → 403.

---

## 19. Keamanan & jebakan

| Risiko | Pencegahan yang sudah ada | Yang perlu ditambahkan bila perlu |
| --- | --- | --- |
| Admin mengunci dirinya sendiri | Validasi IP pemakai saat ini + whitelist loopback | Tambahkan IP kantor/VPN ke `ip-blocking.whitelist` |
| Seluruh kantor terkunci karena NAT bersama | — | Deteksi login user (bukan hanya IP) atau ubah ke blokir sementara + whitelist subnet |
| IP di belakang proxy/CDN | `trustProxies(at: '*')` pada project ini | Sesuaikan daftar proxy tepercaya; verifikasi header `X-Forwarded-For` |
| Penolakan tidak terekam | Urutan `LogActivity` → `BlockIpAddress` | — |
| Action Livewire melewati route middleware | `authorizeAccess()` di setiap action | — |
| Blokir hanya di UI, tidak di API | Middleware didaftarkan di grup `web` **dan** `api` | Pertimbangkan juga grup `sanctum`/`passport` |
| Penyerang ganti IP | Kandidat memunculkan IP baru berulang | Tambahkan rate limiting (429) atau blokir CIDR |
| Data log membengkak | `ignore_paths`, `keep_days` | Jadwalkan pembersihan `activity_logs` + arsipkan `blocked_ips` lama |

Catatan tambahan:

- **Blokir 403 vs 429.** 403 berarti “dilarang permanen sampai dicabut”, 429 berarti “terlalu banyak permintaan, coba lagi nanti”. Untuk serangan volume, rate limiting lebih tepat; tabel `blocked_ips` untuk keputusan administratif yang disengaja.
- **Jangan menaruh logika blokir di dalam `LogActivity`.** Pemisahan dua middleware membuat masing-masing mudah dites dan dimatikan secara independen.
- **`hits` bisa menipiskan performa** pada serangan sangat besar (satu UPDATE per request ditolak), tapi request tersebut sudah menulis satu baris `activity_logs`, jadi biaya tambahannya kecil.
- **Jangan simpan password/token di payload log.** Implementasi referensi meredaksi key sensitif (`password`, `token`, `secret`, `cvv`, `card_number`, `otp`, …) — lihat `config/activity-log.php`.
- **Snapshot nama admin** (`blocked_by_name`) membuat audit tetap terbaca walau user dihapus.

---

## 20. Operasional harian

- **Meninjau kandidat:** buka Blocked IPs; kalau kandidat berisi IP crawler yang sah (Googlebot, monitoring), jangan diblokir — atau turunkan prioritasnya dengan menaikkan `candidate_min_failures`.
- **Memblokir:** selalu isi alasan yang bisa dibaca orang lain (mis. “brute force login 120x dalam 10 menit”), dan pilih blokir sementara bila belum yakin.
- **Mencabut:** nonaktifkan (`pause`) bila ingin menyimpan riwayat; hapus hanya untuk entri uji atau salah input.
- **Investigasi insiden:** urutannya Activity (filter IP) → detail request (URL, user agent, payload) → Blocked IPs (blokir + pantau `hits`).
- **Pemeliharaan:** bersihkan `activity_logs` lama sesuai `activity-log.keep_days`; entri `blocked_ips` yang kedaluwarsa boleh diarsipkan/dihapus berkala.

---

## 21. Adaptasi untuk project lain

### 21.1 Tanpa Livewire (Controller + Blade klasik)

- Ganti `BlockedIpCrud` menjadi resource controller `BlockedIpController` dengan action `index`, `store`, `update`, `destroy`, `toggle`.
- Query kandidat pindahkan ke method model atau service, misal `BlockedIp::candidates()`, lalu kirim ke view lewat controller.
- Prefill `?ip=` ditangani di `create()`: `$request->query('ip')`.
- Otorisasi memakai policy/gate, tidak lagi `authorizeAccess()`.

### 21.2 Tanpa Flux UI

Semua `flux:*` diganti HTML/Tailwind biasa:

| Flux | Padanan |
| --- | --- |
| `flux:input` | `<input>` + `<x-input-error>` |
| `flux:select` | `<select>` |
| `flux:checkbox` | `<input type="checkbox">` |
| `flux:modal` | `<dialog>`/Alpine, tetap `wire:model` pada wrapper |
| `flux:badge` | `<span class="rounded px-2 py-0.5 text-xs ...">` — `statusColor()` bisa dipetakan ke kelas Tailwind |

`statusLabel()`/`statusColor()` sengaja mengembalikan string netral supaya mudah dipetakan ke sistem komponen apa pun.

### 21.3 Memakai spatie/laravel-activitylog

Tabel bawaan paket (`activity_log`) **tidak** menyimpan IP. Yang perlu dilakukan:

1. Log IP saat mencatat aktivitas:

   ```php
   activity()->withProperties(['ip' => request()->ip()])->log('request');
   ```

   atau buat kolom sendiri lewat migration tambahan (`$table->string('ip_address', 45)->nullable()->index()`) pada tabel `activity_log`.
2. Sesuaikan query kandidat ke model `Spatie\Activitylog\Models\Activity`, dan pastikan kolom status tersedia (paket ini tidak menyimpan status code HTTP). Bila tidak ada, deteksinya bergeser ke “jumlah event gagal per IP” (mis. event `login_failed`) alih-alih status 4xx/5xx.
3. Middleware blokir tidak perlu berubah — ia hanya membaca tabel `blocked_ips`.

### 21.4 Sudah punya tabel blacklist

Kalau project sudah punya tabel blokir, cukup:

- tambahkan kolom yang belum ada (`blocked_until`, `is_active`, `hits`, `last_hit_at`),
- buat scope `active()` sebagai satu-satunya definisi “diblokir”,
- pasang `BlockIpAddress` di grup `web`/`api` tepat setelah middleware logger.

Panel kandidat tetap bisa dipakai apa adanya selama tersedia data IP + status gagal.

### 21.5 Multi-tenant

Tambahkan `tenant_id` pada `blocked_ips`, filter lookup di middleware (`->where('tenant_id', $request->tenant()?->id)` atau cocokkan host), dan sertakan `tenant_id` pada `NOT IN` di query kandidat agar kandidat tidak bocor antar tenant.

---

## 22. Troubleshooting

| Gejala | Kemungkinan penyebab | Perbaikan |
| --- | --- | --- |
| IP diblokir tapi masih bisa akses | Middleware tidak terdaftar di grup yang dipakai, atau `ip-blocking.enabled` false | Cek `bootstrap/app.php`/`Kernel.php` dan config |
| Semua orang kena 403 setelah satu IP diblokir | IP proxy yang tercatat, bukan IP klien (`trustProxies` salah) | Perbaiki konfigurasi proxy, hapus entri bermasalah dari DB |
| Request 403 tidak muncul di Activity | Urutan middleware terbalik (`prepend`) atau path masuk `ignore_paths` | Pindahkan `BlockIpAddress` setelah `LogActivity` |
| Kandidat selalu kosong | `min_failures` terlalu tinggi, atau log tidak mencatat status 4xx/5xx | Turunkan ambang, cek isi `activity_logs.status_code` |
| IP yang sudah diblokir tetap muncul sebagai kandidat | Query kehilangan klausa `NOT IN (blocked_ips)` | Tambahkan kembali klausa tersebut |
| Blokir sementara tidak berakhir | `blocked_until` tersimpan sebagai string kosong, bukan NULL | Pastikan konversi `NULL`/`Carbon::parse()` di `save()` |
| Error “duplikat IP” saat klik tombol dari Activity | `mount()` tidak memeriksa entri yang sudah ada | Buat `mount()` membuka mode edit bila IP sudah terdaftar |
| Admin bisa memblokir dirinya sendiri | Validasi IP pemakai terlewat | Tambahkan pengecekan `trim($ip) === request()->ip()` |
| Halaman admin dipenuhi log sendiri | `rekening/blocked-ips*` belum ada di `ignore_paths` | Tambahkan pola path tersebut |
| Kandidat lambat pada data besar | Agregasi penuh tiap render | Indeks `(created_at, status_code)` + cache 5 menit |

---

## Lampiran — Daftar file referensi di repository ini

```
app/Http/Middleware/BlockIpAddress.php
app/Http/Middleware/LogActivity.php
app/Livewire/Rekening/BlockedIpCrud.php
app/Livewire/Rekening/ActivityLogCrud.php
app/Models/BlockedIp.php
app/Models/ActivityLog.php
config/ip-blocking.php
config/activity-log.php
database/migrations/2026_11_21_000000_create_activity_logs_table.php
database/migrations/2026_11_24_000000_create_blocked_ips_table.php
resources/views/livewire/rekening/blocked-ip-crud.blade.php
resources/views/livewire/rekening/activity-log-crud.blade.php
resources/views/layouts/app/sidebar.blade.php
resources/views/flux/icon/no-symbol.blade.php
routes/web.php
bootstrap/app.php
tests/Feature/Rekening/BlockedIpTest.php
tests/Feature/Rekening/ActivityLogTest.php
```
