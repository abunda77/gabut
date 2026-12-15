# Mobile PWA Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Lima layar mobile tipis (landing, login, dashboard, rekening CRUD penuh, profil) yang disajikan ke perangkat mobile lewat deteksi User-Agent dan bisa dipasang sebagai PWA, tanpa mengubah tampilan desktop.

**Architecture:** Dua middleware dipisah: `ResolveViewport` (grup `web`) menentukan viewport dari UA + cookie override, `ServeMobilePage` (route middleware paling akhir, setelah `auth`/`can`) mendelegasikan request GET mobile ke controller Blade biasa tanpa Flux/Livewire. Aturan validasi dan penanganan gambar Rekening diangkat ke kelas bersama yang dipakai komponen Livewire desktop dan controller mobile. PWA memakai file statis: manifest, ikon PNG, service worker.

**Tech Stack:** Laravel 13, PHP 8.3, Livewire 4, Flux 2, Fortify, Tailwind 4 via vite-plus, PHPUnit + SQLite in-memory.

**Spec:** `docs/superpowers/specs/2026-12-15-mobile-pwa-design.md`

## Global Constraints

- PHP 8.3, Laravel 13, Livewire 4, Flux 2 — **jangan tambah dependency apa pun** (deteksi UA pakai regex sendiri, PWA pakai file statis).
- Tanpa Flux dan tanpa Livewire di lima layar mobile; CSS mobile (`resources/css/mobile.css`) ditulis tangan (tanpa `@import 'tailwindcss'`, tanpa `flux.css`), tanpa web font (monospace sistem), ikon SVG inline.
- Teks UI mobile berbahasa Indonesia. Nuansa gelap phosphor misterius: `--term-bg: #05070a`, `--term-panel: #0b0f14`, `--term-ink: #f4fbff`; tanpa noise/scanline/flicker/vignette; hormat `prefers-reduced-motion`.
- Kurung kurawal untuk semua kontrol struktur; return type & type hint eksplisit; PHP 8 constructor property promotion; PHPDoc untuk tipe array.
- Aturan route desktop tidak berubah perilakunya; `auth`, `verified`, `can:rekening.manage` tetap berlaku sebelum versi mobile dipilih.
- Service worker tidak pernah menyimpan respons HTML; halaman ber-auth tidak di-cache.
- Setelah perubahan frontend: `npm run build` (manifest Vite wajib memuat entri mobile sebelum test `@vite` bisa jalan; `public/build` di-gitignore).
- Setelah perubahan PHP: `vendor/bin/pint --dirty --format agent`.
- Aksesibilitas: setiap input berlabel (`<label for>`), target sentuh ≥ 44px, focus ring terlihat, kontras teks memadai di atas latar gelap.
- Test: `php artisan test --compact` (PHPUnit, `RefreshDatabase`). Baseline sebelum pekerjaan: 72 test, 69 lulus, 2 skip, **1 gagal yang sudah ada sebelumnya** — `Tests\Feature\Auth\EmailVerificationTest::test_unverified_users_are_redirected_to_the_email_verification_prompt` (karena `User` tidak mengimplementasikan `MustVerifyEmail`). Jangan diperbaiki di plan ini.
- Karena `User` bukan `MustVerifyEmail`, middleware `verified` tidak mengalihkan user belum terverifikasi; jangan menulis test yang mengandaikan pengalihan itu.
- Target berat: CSS + JS mobile ≤ 30 KB sebelum gzip.

## Review Focus

1. Edit rekening tanpa memilih gambar baru tidak boleh menghapus gambar yang sudah tersimpan (dan menghapus satu gambar tersimpan tidak boleh menyentuh yang lain).
2. `valid_thru` tidak valid (`13/2028`) ditolak di mobile dengan aturan yang sama seperti desktop; string kosong pada field nullable disimpan sebagai `null`.
3. `?desktop=1` bertahan lewat cookie di request-request berikutnya untuk semua halaman bercakupan; `?mobile=1` menghapusnya.
4. Upload gambar melebihi 5 MB ditolak (`images.*` `max:5120`).
5. Service worker tidak pernah menyimpan HTML terautentikasi: navigasi network-only, fallback `/offline`.

---

### Task 1: Detektor mobile, middleware viewport, shell mobile, halaman landing

**Files:**
- Create: `app/Support/MobileDetector.php`
- Create: `app/Http/Middleware/ResolveViewport.php`
- Create: `app/Http/Middleware/ServeMobilePage.php`
- Create: `app/Http/Controllers/Mobile/LandingController.php`
- Create: `resources/views/layouts/mobile.blade.php`
- Create: `resources/views/mobile/landing.blade.php`
- Create: `resources/css/mobile.css`
- Create: `resources/js/mobile.js`
- Modify: `bootstrap/app.php` (append `ResolveViewport` ke grup `web`)
- Modify: `vite.config.js` (entri `resources/css/mobile.css`, `resources/js/mobile.js`)
- Modify: `routes/web.php` (route `home` diberi middleware `ServeMobilePage::class`)
- Create: `tests/Feature/Mobile/MobileTestCase.php`
- Test: `tests/Unit/MobileDetectorTest.php`, `tests/Feature/Mobile/MobileLandingTest.php`

**Interfaces:**
- `App\Support\MobileDetector`:
  - `public const COOKIE = 'gabut_view'`
  - `public function isMobileUserAgent(Request $request): bool` — regex `/Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Windows Phone|Silk|Kindle|PlayBook|webOS/i` atas `$request->userAgent() ?? ''`; tablet (iPad) dihitung mobile.
  - `public function shouldServeMobile(Request $request): bool` — `isMobileUserAgent()` dan cookie `COOKIE` bukan `'desktop'`.
- `App\Http\Middleware\ResolveViewport::handle(Request $request, Closure $next): Response` — `?desktop=1` → `Cookie::queue(MobileDetector::COOKIE, 'desktop', 60 * 24 * 365)` dan viewport `desktop`; `?mobile=1` → `Cookie::queue(Cookie::forget(MobileDetector::COOKIE))` dan viewport dari `isMobileUserAgent()`; selain itu `shouldServeMobile()`. Simpan `$request->attributes->set('viewport', 'mobile'|'desktop')`.
- `App\Http\Middleware\ServeMobilePage::handle(Request $request, Closure $next): Response` — hanya GET dan `viewport === 'mobile'`; peta `private const PAGES = ['home' => [Controllers\Mobile\LandingController::class, '__invoke']]` (task berikut menambah entri); panggil `app()->call([app($controller), $method], ['request' => $request])`, hasil `View` dikonversi `->toResponse($request)`; tanpa entri → `$next($request)`.
- `App\Http\Controllers\Mobile\LandingController::__invoke(Request $request): View` → `view('mobile.landing')`.
- `tests/Feature/Mobile/MobileTestCase.php` (abstract, extends `Tests\TestCase`, `use RefreshDatabase`): `protected const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'`, `protected const IPAD = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'`, dan `protected function operator(): User` (salinan helper dari `tests/Feature/RekeningManagementTest.php`: user + permission `rekening.manage` via role `customer_service`). Semua test mobile memakai kelas ini, bukan `Tests\TestCase` langsung.
- Layout `x-layouts::mobile` menerima prop `title` (default null); `<html lang="id" class="dark" data-view="mobile">`, `viewport-fit=cover`, `<meta name="theme-color" content="#05070a">`, ikon yang sama dengan desktop, `@vite(['resources/css/mobile.css', 'resources/js/mobile.js'])`, tidak memakai `@fonts`. Slot di dalam `<div class="m-shell">`. Footer layout memuat tautan kecil `versi desktop` → `request()->fullUrlWithQuery(['desktop' => 1])` (berlaku di semua halaman mobile).

- [ ] **Step 1: Buat file lewat artisan**

```bash
php artisan make:class Support/MobileDetector --no-interaction
php artisan make:middleware ResolveViewport --no-interaction
php artisan make:middleware ServeMobilePage --no-interaction
php artisan make:controller Mobile/LandingController --invokable --no-interaction
```

- [ ] **Step 2: Daftarkan `ResolveViewport` di grup `web`** (`bootstrap/app.php` → `$middleware->web(append: [\App\Http\Middleware\ResolveViewport::class]);`), tambahkan entri `resources/css/mobile.css` dan `resources/js/mobile.js` di array `input` `vite.config.js`, dan pasang `->middleware(\App\Http\Middleware\ServeMobilePage::class)` pada route `home`.

- [ ] **Step 3: Tulis test yang gagal**

```php
// tests/Unit/MobileDetectorTest.php
public function test_phones_and_tablets_are_mobile(): void   // iPhone, Android phone, iPad UA → isMobileUserAgent true
public function test_desktop_user_agents_are_not_mobile(): void  // Chrome Windows & Firefox Linux UA → false
public function test_desktop_cookie_overrides_mobile_user_agent(): void  // UA iPhone + cookie gabut_view=desktop → shouldServeMobile false
```

```php
// tests/Feature/Mobile/MobileLandingTest.php
public function test_mobile_user_agent_gets_mobile_landing(): void
{
    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1')
        ->get('/')
        ->assertOk()
        ->assertSee('data-view="mobile"', false)
        ->assertDontSee('term-shell', false);
}
public function test_desktop_user_agent_gets_desktop_landing(): void
{
    $this->get('/')->assertOk()->assertSee('term-shell', false)->assertDontSee('data-view="mobile"', false);
}
public function test_desktop_query_override_serves_desktop_to_mobile_user_agent(): void
{
    $this->withHeader('User-Agent', self::IPHONE)
        ->get('/?desktop=1')
        ->assertSee('term-shell', false)
        ->assertCookie(\App\Support\MobileDetector::COOKIE, 'desktop');
}
public function test_desktop_cookie_persists_on_subsequent_pages(): void
{
    $this->withHeader('User-Agent', self::IPHONE)
        ->withCookie(\App\Support\MobileDetector::COOKIE, 'desktop')
        ->get('/')
        ->assertSee('term-shell', false);
}
public function test_mobile_query_override_clears_desktop_cookie(): void
{
    $this->withHeader('User-Agent', self::IPHONE)
        ->withCookie(\App\Support\MobileDetector::COOKIE, 'desktop')
        ->get('/?mobile=1')
        ->assertSee('data-view="mobile"', false)
        ->assertCookieExpired(\App\Support\MobileDetector::COOKIE);
}
public function test_tablet_ipad_user_agent_gets_mobile_landing(): void
```

- [ ] **Step 4: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Unit/MobileDetectorTest.php tests/Feature/Mobile/MobileLandingTest.php`
Expected: FAIL (kelas/middleware belum ada).

- [ ] **Step 5: Implementasi**

- `MobileDetector`, `ResolveViewport`, `ServeMobilePage` sesuai Interfaces.
- `resources/views/layouts/mobile.blade.php` (`@props(['title' => null])`), `resources/views/mobile/landing.blade.php`: terminal sempit — prompt `root@gabut:~$`, judul `GABUT` + caret berkedip CSS, lede, CTA `masuk ke sistem` (`route('login')`) atau `buka dashboard` (`route('dashboard')`) bila `@auth`, tiga nilai manifesto ringkas, ASCII skull statis (pakai dua frame yang sudah ada di `welcome.blade.php`, hanya frame `open`).
- `resources/css/mobile.css`: custom properties (`--m-bg: #05070a`, `--m-panel: #0b0f14`, `--m-ink: #f4fbff`, `--m-soft: rgba(238,250,255,.62)`, `--m-rule: rgba(214,240,255,.16)`, aksen jade `#5eead4`/amber `#fcd34d`/rose `#fb7185`/sky `#7dd3fc`), font monospace sistem, kelas dasar `.m-body`, `.m-shell`, `.m-screen`, `.m-kicker`, `.m-title`, `.m-carets`, tombol `.m-btn`, `.m-input`, `.m-card`, `.m-chip`, `.m-meta`, animasi caret + `@media (prefers-reduced-motion: reduce)`.
- `resources/js/mobile.js`: untuk sekarang hanya komentar header (entri Vite valid).

- [ ] **Step 6: Build + jalankan test**

Run: `npm run build && php artisan test --compact tests/Unit/MobileDetectorTest.php tests/Feature/Mobile/MobileLandingTest.php`
Expected: PASS semua.

- [ ] **Step 7: Commit**

```bash
git add app/Support/MobileDetector.php app/Http/Middleware app/Http/Controllers/Mobile resources/views/layouts/mobile.blade.php resources/views/mobile resources/css/mobile.css resources/js/mobile.js bootstrap/app.php vite.config.js routes/web.php tests/Unit/MobileDetectorTest.php tests/Feature/Mobile
git commit -m "feat: mobile viewport detection and mobile landing shell"
```

---

### Task 2: Halaman login mobile

**Files:**
- Create: `resources/views/mobile/login.blade.php`
- Modify: `app/Providers/FortifyServiceProvider.php:61` (callback `loginView`)
- Test: `tests/Feature/Mobile/MobileLoginTest.php`

**Interfaces:**
- Consumes: `MobileDetector::shouldServeMobile()`.
- `Fortify::loginView(fn () => app(MobileDetector::class)->shouldServeMobile(request()) ? view('mobile.login') : view('pages::auth.login'))`.
- Form mobile: `POST route('login.store')` dengan `@csrf`, input `email` (`type=email`, `required`, `autocomplete=email`), input `password` (`type=password`, `required`, `autocomplete=current-password`), checkbox `remember`, tombol submit `masuk`, daftar galat `@error`/`$errors->any()`, status sesi, tautan `Lupa kata sandi?` → `route('password.request')` (halaman desktop). Tanpa komponen passkey dan tanpa atribut `wire:`.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Mobile/MobileLoginTest.php
public function test_mobile_device_gets_mobile_login_screen(): void   // iPhone UA → 200, assertSee('data-view="mobile"', false), assertDontSee('wire:', false)
public function test_desktop_login_unchanged(): void                 // default UA → assertDontSee('data-view="mobile"', false)
public function test_mobile_login_form_authenticates_user(): void    // iPhone UA POST route('login.store') → redirect route('dashboard', false), assertAuthenticated
public function test_mobile_login_shows_error_for_invalid_credentials(): void  // password salah → assertSessionHasErrors
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Mobile/MobileLoginTest.php`
Expected: FAIL (view `mobile.login` belum ada).

- [ ] **Step 3: Implementasi** view login mobile (pakai `x-layouts::mobile`, gaya terminal phosphor: `.m-screen`, kicker `// autentikasi diperlukan`, heading, skull statis kecil, form) dan ubah callback `Fortify::loginView`.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --compact tests/Feature/Mobile/MobileLoginTest.php tests/Feature/Auth/AuthenticationTest.php`
Expected: PASS (kecuali kegagalan baseline yang sudah ada).

- [ ] **Step 5: Commit**

```bash
git add resources/views/mobile/login.blade.php app/Providers/FortifyServiceProvider.php tests/Feature/Mobile/MobileLoginTest.php
git commit -m "feat: mobile login page"
```

---

### Task 3: Dashboard mobile, ringkasan bersama, bottom bar, ikon

**Files:**
- Create: `app/Support/DashboardSummary.php`
- Create: `app/Http/Controllers/Mobile/DashboardController.php`
- Create: `resources/views/mobile/dashboard.blade.php`
- Create: `resources/views/components/mobile/bottom-bar.blade.php`
- Create: `resources/views/components/mobile/icon.blade.php`
- Modify: `resources/views/dashboard.blade.php` (blok `@php` atas → `DashboardSummary`)
- Modify: `app/Http/Middleware/ServeMobilePage.php` (tambah entri `dashboard`)
- Modify: `routes/web.php` (tambah `ServeMobilePage::class` di middleware grup `dashboard`, paling akhir)
- Test: `tests/Feature/Mobile/MobileDashboardTest.php`

**Interfaces:**
- `App\Support\DashboardSummary::for(User $user): array` dengan kunci: `firstName: string`, `greeting: string` (`Good morning/afternoon/evening` berdasarkan jam, sama seperti desktop), `passkeyCount: int`, `lastPasskeyUsed: \Illuminate\Support\Carbon|null`, `checks: array{email: bool, two_factor: bool, passkeys: bool}`, `completed: int`, `total: int`, `pending: int`, `octaneInstalled: bool`. Logikanya disalin apa adanya dari blok `@php` di `resources/views/dashboard.blade.php` saat ini.
- `resources/views/dashboard.blade.php`: pertahankan `$user = auth()->user();`, ganti sisa blok dengan `extract(app(\App\Support\DashboardSummary::class)->for($user));` — tampilan desktop tidak berubah.
- `App\Http\Controllers\Mobile\DashboardController::__invoke(Request $request): View` → `view('mobile.dashboard', app(DashboardSummary::class)->for($request->user()))` (array jadi variabel view).
- `x-mobile.icon` props: `name`; SVG `viewBox="0 0 24 24"` `fill="none"` `stroke="currentColor"` `stroke-width="1.5"` `aria-hidden="true"`, kelas `m-icon`; nama yang didukung: `home`, `card`, `user`, `mail`, `shield`, `key`, `plus`, `search`, `chevron-right`, `arrow-left`, `trash`, `pencil`, `laptop`, `wifi-off`, `download` (path outline gaya Heroicons 24).
- `x-mobile.bottom-bar`: `<nav class="m-bottom-bar" aria-label="Navigasi utama">`, tiga item dengan atribut `data-bottom-item="home|rekening|profil"`, masing-masing `<a>` ikon + label (`Home`, `Rekening`, `Profil`), kelas `is-active` + `aria-current="page"` bila aktif:
  - Home → `route('dashboard')`, aktif `request()->routeIs('dashboard')`
  - Rekening → `route('rekening.index')`, dibungkus `@can('rekening.manage')`, aktif `request()->routeIs('rekening.*')`
  - Profil → `route('profile.edit')`, aktif `request()->routeIs('profile.edit')`
- Tampilan `resources/views/mobile/dashboard.blade.php`: `<x-layouts::mobile title="Dashboard">`, sapaan + nama depan, tanggal, panel kesiapan `{{ $completed }} / {{ $total }}` + segmen, baris cek `data-check="email|two_factor|passkeys"` dengan chip status menaut ke `route('security.edit')`, tautan cepat profil & tampilan, `<x-mobile.bottom-bar />`. Tanpa panel Runtime.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Mobile/MobileDashboardTest.php
public function test_guest_is_redirected_to_login_from_mobile_dashboard(): void  // iPhone UA → redirect route('login')
public function test_mobile_dashboard_shows_readiness_and_checks(): void
{
    $user = User::factory()->create(['name' => 'Andi Pratama', 'two_factor_confirmed_at' => now()]);
    $this->withHeader('User-Agent', self::IPHONE)->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-view="mobile"', false)
        ->assertSee('Andi')
        ->assertSee('2 / 3')
        ->assertSee('data-check="email"', false)
        ->assertDontSee('Runtime');
}
public function test_bottom_bar_always_shows_home_and_profile(): void       // assertSee data-bottom-item="home" & "profil", assertDontSee "rekening"
public function test_bottom_bar_shows_rekening_with_permission(): void      // user operator (punya rekening.manage) → assertSee data-bottom-item="rekening"
public function test_desktop_dashboard_unchanged(): void                    // default UA → assertOk, assertDontSee data-view mobile
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Mobile/MobileDashboardTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasi** `DashboardSummary`, refactor `dashboard.blade.php`, `DashboardController`, dua komponen Blade, view dashboard mobile, tambah entri `dashboard` di peta `ServeMobilePage` + middleware di grup route.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --compact tests/Feature/Mobile/MobileDashboardTest.php tests/Feature/DashboardTest.php`
Expected: PASS semua.

- [ ] **Step 5: Commit**

```bash
git add app/Support/DashboardSummary.php app/Http/Controllers/Mobile/DashboardController.php resources/views/mobile/dashboard.blade.php resources/views/components/mobile resources/views/dashboard.blade.php app/Http/Middleware/ServeMobilePage.php routes/web.php tests/Feature/Mobile/MobileDashboardTest.php
git commit -m "feat: mobile dashboard with bottom navigation"
```

---

### Task 4: Kelas bersama Rekening (validasi + gambar) dan refactor komponen desktop

**Files:**
- Create: `app/Concerns/RekeningValidationRules.php`
- Create: `app/Actions/RekeningImages.php`
- Modify: `resources/views/pages/⚡rekening.blade.php` (pakai trait & action)
- Test: `tests/Unit/RekeningValidationRulesTest.php`

**Interfaces:**
- `App\Concerns\RekeningValidationRules` (trait, pola sama dengan `App\Concerns\ProfileValidationRules`):
  - `protected function rekeningRules(string $imageKey = 'newImages'): array` — 15 aturan field persis seperti di `save()` komponen sekarang, ditambah `$imageKey => ['array']` dan `"{$imageKey}.*" => ['image', 'max:5120']`.
  - `protected function rekeningAttributes(array $validated): array` — 15 field; `jenis_rekening`, `bank`, `nama_nasabah`, `nomor_rekening` diambil apa adanya; sisanya `($validated[$key] ?? null) ?: null`.
- `App\Actions\RekeningImages`:
  - `public function attach(Rekening $rekening, array $files): void` — tiap file `$rekening->images()->create(['path' => $file->store('rekening', 'public')])`.
  - `public function remove(RekeningImage $image): void` — `Storage::disk('public')->delete($image->path)` lalu `$image->delete()`.
  - `public function removeAll(Rekening $rekening): void` — `remove()` untuk setiap `$rekening->images()->get()`.
- Komponen `⚡rekening.blade.php`: `save()` memakai `rekeningRules()` + `rekeningAttributes()` + `app(RekeningImages::class)->attach($rekening, $this->newImages)`; `removeStoredImage()` memakai `remove()`; `delete()` memakai `removeAll($rekening)` sebelum `$rekening->delete()`. Perilaku dan pesan toast tidak berubah.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Unit/RekeningValidationRulesTest.php
public function test_rules_cover_all_fifteen_fields_and_image_key(): void
// pakai kelas anonim `new class { use RekeningValidationRules; public function rules(string $key = 'newImages'): array { return $this->rekeningRules($key); } public function attrs(array $v): array { return $this->rekeningAttributes($v); } }`
// assert array keys memuat 15 field + 'images' + 'images.*' saat rules('images')
public function test_empty_strings_become_null_for_nullable_fields(): void
// attrs(['jenis_rekening' => 'personal', 'bank' => 'BCA', 'nama_nasabah' => 'A', 'nomor_rekening' => '1', 'no_grup' => '', 'email' => 'x', 'alamat_email' => '', 'password_email' => '', 'valid_thru' => '']) → 'no_grup' null, 'bank' tetap 'BCA', field nullable lain null
public function test_valid_thru_must_match_month_slash_year(): void
// Validator::make(payload valid + 'valid_thru' => '13/2028', $rules)->fails() true; '12/28' lolos
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Unit/RekeningValidationRulesTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasi** trait, action, refactor komponen `⚡rekening.blade.php`.

- [ ] **Step 4: Jalankan test regresi**

Run: `php artisan test --compact tests/Unit/RekeningValidationRulesTest.php tests/Feature/RekeningManagementTest.php tests/Feature/RekeningModelTest.php`
Expected: PASS semua (perilaku desktop tidak berubah).

- [ ] **Step 5: Commit**

```bash
git add app/Concerns/RekeningValidationRules.php app/Actions/RekeningImages.php resources/views/pages/⚡rekening.blade.php tests/Unit/RekeningValidationRulesTest.php
git commit -m "refactor: share rekening validation and image handling"
```

---

### Task 5: Rekening mobile — daftar, cari, detail

**Files:**
- Create: `app/Http/Controllers/Mobile/RekeningController.php` (method `index`, `show`)
- Create: `routes/mobile.php` (require dari `routes/web.php`)
- Create: `resources/views/mobile/rekening/index.blade.php`
- Create: `resources/views/mobile/rekening/show.blade.php`
- Modify: `app/Http/Middleware/ServeMobilePage.php` (entri `rekening.index` → `[RekeningController::class, 'index']`)
- Modify: `routes/web.php` (grup `rekening` ditambah `ServeMobilePage::class` paling akhir; `require __DIR__.'/mobile.php'`)
- Test: `tests/Feature/Mobile/MobileRekeningListTest.php`

**Interfaces:**
- `App\Http\Controllers\Mobile\RekeningController`:
  - `public function index(Request $request): View` — `Rekening::query()->withCount('images')->when(trim((string) $request->query('q')) !== '', ...like pada nama_nasabah, nomor_rekening, bank, no_grup...)->orderBy('id')->paginate(10)->withQueryString()`, view `mobile.rekening.index` dengan variabel `rekenings` dan `q`.
  - `public function show(Request $request, Rekening $rekening): View` — `$rekening->load('images')`, view `mobile.rekening.show`.
- `routes/mobile.php` (grup `auth`, `verified`):
  - `Route::get('rekening/{rekening}', ...)->name('mobile.rekening.show')`
  - (task berikut menambah route lain; daftarkan `rekening/create` SEBELUM `rekening/{rekening}`).
- Daftar mobile: form cari `GET route('rekening.index')` input `name="q"` (type search), tombol `Tambah rekening` → `route('mobile.rekening.create')`, kartu per rekening berisi nama nasabah, bank, chip jenis, nomor rekening, jumlah gambar, tautan ke `route('mobile.rekening.show', $rekening)` dan `route('mobile.rekening.edit', $rekening)`; paginasi manual `‹ sebelumnya` / `berikutnya ›` dari `previousPageUrl()`/`nextPageUrl()` (tanpa view paginator Tailwind); pesan kosong bila tidak ada hasil.
- Detail mobile: semua field dalam kartu kelompok; `password_email` di dalam `<details class="m-secret"><summary>tampilkan</summary>…</details>`; galeri gambar (`Storage::disk('public')->url($image->path)`, `loading="lazy"`, `alt` nama nasabah); tombol kembali ke daftar dan tautan `Ubah`.

- [ ] **Step 1: Tulis test yang gagal** (`MobileTestCase` dari Task 1 menyediakan `IPHONE`, `IPAD`, `operator()`)

```php
// tests/Feature/Mobile/MobileRekeningListTest.php
public function test_mobile_list_renders_cards_and_search(): void     // operator + iPhone UA; 1 rekening 'Budi Santoso' → /rekening assertSee Budi; /rekening?q=Budi assertSee Budi; /rekening?q=Tidak Ada assertDontSee Budi
public function test_mobile_list_is_paginated_ten_per_page(): void    // 12 rekening → halaman 1 memuat 10 (assertSee nama ke-1, assertDontSee nama ke-11), ada tautan berikutnya
public function test_mobile_detail_shows_fields_and_collapsed_password(): void  // rekening dengan password_email 'rahasia123' → assertSee('Budi Santoso'), assertSee('<details', false), assertSee('rahasia123') di dalam details
public function test_user_without_permission_gets_forbidden_on_mobile_list(): void  // iPhone UA, user tanpa izin → /rekening 403
public function test_guest_is_redirected_to_login_from_mobile_list(): void // iPhone UA → redirect route('login')
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Mobile/MobileRekeningListTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasi** controller `index`/`show`, `routes/mobile.php`, peta `ServeMobilePage`, dua view mobile.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --compact tests/Feature/Mobile/MobileRekeningListTest.php tests/Feature/RekeningManagementTest.php`
Expected: PASS semua.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Mobile/RekeningController.php routes/mobile.php routes/web.php resources/views/mobile/rekening app/Http/Middleware/ServeMobilePage.php tests/Feature/Mobile/MobileRekeningListTest.php
git commit -m "feat: mobile rekening list, search, and detail"
```

---

### Task 6: Rekening mobile — tambah, ubah, hapus, gambar

**Files:**
- Create: `app/Http/Requests/Mobile/RekeningRequest.php`
- Modify: `app/Http/Controllers/Mobile/RekeningController.php` (tambah `create`, `store`, `edit`, `update`, `destroy`, `destroyImage`)
- Modify: `routes/mobile.php` (route aksi, grup `can:rekening.manage`)
- Create: `resources/views/mobile/rekening/create.blade.php`, `edit.blade.php`, `_form.blade.php`
- Test: `tests/Feature/Mobile/MobileRekeningWriteTest.php`

**Interfaces:**
- `App\Http\Requests\Mobile\RekeningRequest` — `authorize(): bool` → `$this->user()?->can('rekening.manage') ?? false`; `rules(): array` → `$this->rekeningRules('images')` (memakai trait `RekeningValidationRules`).
- `RekeningController` (memakai trait `RekeningValidationRules` untuk `rekeningAttributes()`):
  - `public function create(Request $request): View` → `view('mobile.rekening.create')`
  - `public function store(RekeningRequest $request): RedirectResponse` → `Rekening::query()->create($this->rekeningAttributes($request->validated()))`, `app(RekeningImages::class)->attach($rekening, $request->file('images', []))`, `redirect()->route('mobile.rekening.show', $rekening)->with('status', 'Rekening dibuat.')`
  - `public function edit(Request $request, Rekening $rekening): View` → `$rekening->load('images')`, view `mobile.rekening.edit`
  - `public function update(RekeningRequest $request, Rekening $rekening): RedirectResponse` → `$rekening->fill($this->rekeningAttributes($request->validated()))->save()`, attach file baru bila ada, redirect show dengan status `'Rekening diperbarui.'`
  - `public function destroy(Request $request, Rekening $rekening): RedirectResponse` → `app(RekeningImages::class)->removeAll($rekening); $rekening->delete(); redirect()->route('rekening.index')->with('status', 'Rekening dihapus.')`
  - `public function destroyImage(Request $request, Rekening $rekening, RekeningImage $image): RedirectResponse` → `abort_unless($image->rekening_id === $rekening->id, 404)`, `remove($image)`, redirect back dengan status.
- `routes/mobile.php`: `Route::middleware(['auth', 'verified', 'can:rekening.manage'])` untuk `rekening/create` (GET `mobile.rekening.create`), `rekening` (POST `mobile.rekening.store`), `rekening/{rekening}/edit` (GET `mobile.rekening.edit`), `rekening/{rekening}` (PUT `mobile.rekening.update`), `rekening/{rekening}` (DELETE `mobile.rekening.destroy`), `rekening/{rekening}/images/{image}` (DELETE `mobile.rekening.images.destroy`).
- `_form.blade.php` (dipakai create & edit): `<form method="POST" action="{{ $action }}" enctype="multipart/form-data">` + `@csrf` + `@method($method ?? 'POST')`; kelompok field sesuai spec (Identitas: radio segmented `jenis_rekening` Personal/PT, `nama_nasabah`, `bank` dengan `<datalist>` dari `Rekening::BANKS`, `cabang_bank`; Nomor: `nomor_rekening`, `no_grup`, `nomor_handphone` `inputmode="tel"`, `sub_agent`; Kartu ATM: `nomor_kartu_atm` `inputmode="numeric"`, `valid_thru` placeholder `MM/YY`, `jenis_kartu_atm`; Kredensial: `alamat_email` type email, `password_email` type password dengan tombol toggle `data-password-toggle`, `username_mbanking`, `ibu_kandung`; Gambar: `<input type="file" name="images[]" multiple accept="image/*">` + `data-image-preview`). View create mengirim `$action = route('mobile.rekening.store')` dan `$rekening = null`; view edit mengirim `$action = route('mobile.rekening.update', $rekening)` dan `$method = 'PUT'`. Semua input memakai `old($name, $rekening?->{$name} ?? '')` dan `@error($name)`; setiap input berlabel.
- `edit.blade.php`: daftar gambar tersimpan dengan form hapus per gambar (DELETE ke `mobile.rekening.images.destroy`) + tombol hapus rekening (form DELETE ke `mobile.rekening.destroy` dengan `data-confirm="Hapus rekening ini?"`).
- Daftar mobile: tambah tombol/tautan Tambah dan aksi Hapus.

- [ ] **Step 1: Tulis test yang gagal** (helper `operator()`, `Storage::fake('public')`)

```php
// tests/Feature/Mobile/MobileRekeningWriteTest.php
public function test_user_can_create_rekening_with_images_on_mobile(): void
// POST route('mobile.rekening.store') dengan field valid + 2 UploadedFile::fake()->image() → redirect route('mobile.rekening.show', $rekening), 2 baris images, Storage::disk('public')->assertExists tiap path
public function test_create_validates_valid_thru_format(): void
// 'valid_thru' => '13/2028' → assertSessionHasErrors('valid_thru'); tanpa 'bank' → assertSessionHasErrors('bank')
public function test_update_without_new_images_keeps_existing_images(): void
// rekening punya 1 gambar tersimpan; PUT route('mobile.rekening.update') tanpa file → nama berubah, gambar lama tetap ada (1 baris, file ada di storage)
public function test_update_adds_new_images(): void     // PUT + 1 file baru → total 2 gambar
public function test_delete_image_removes_file_and_row(): void   // DELETE route('mobile.rekening.images.destroy', [$rekening, $image]) → baris & file hilang
public function test_delete_rekening_removes_files_and_row(): void  // DELETE route('mobile.rekening.destroy', $rekening) → rekening & baris gambar & file hilang
public function test_oversized_image_is_rejected(): void  // UploadedFile::fake()->image()->size(6000) → assertSessionHasErrors('images.0')
public function test_user_without_permission_cannot_store_rekening(): void  // user biasa → POST store 403
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Mobile/MobileRekeningWriteTest.php`
Expected: FAIL (route belum ada).

- [ ] **Step 3: Implementasi** FormRequest, method controller, route, view form.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --compact tests/Feature/Mobile/MobileRekeningWriteTest.php tests/Feature/Mobile/MobileRekeningListTest.php tests/Feature/RekeningManagementTest.php`
Expected: PASS semua.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Requests/Mobile/RekeningRequest.php app/Http/Controllers/Mobile/RekeningController.php routes/mobile.php resources/views/mobile/rekening tests/Feature/Mobile/MobileRekeningWriteTest.php
git commit -m "feat: mobile rekening create, edit, delete, and images"
```

---

### Task 7: Profil mobile

**Files:**
- Create: `app/Http/Controllers/Mobile/ProfileController.php`
- Create: `app/Http/Requests/Mobile/ProfileUpdateRequest.php`
- Create: `resources/views/mobile/profile/edit.blade.php`
- Modify: `app/Http/Middleware/ServeMobilePage.php` (entri `profile.edit` → `[ProfileController::class, 'edit']`)
- Modify: `routes/settings.php` (route `profile.edit` ditambah `->middleware(\App\Http\Middleware\ServeMobilePage::class)`)
- Modify: `routes/mobile.php` (route `settings/profile` PUT `mobile.profile.update`, `settings/profile/verification` POST `mobile.profile.verification`, grup `auth`)
- Test: `tests/Feature/Mobile/MobileProfileTest.php`

**Interfaces:**
- `App\Http\Requests\Mobile\ProfileUpdateRequest` — `rules(): array` → `$this->profileRules($this->user()->id)` (trait `ProfileValidationRules`); `authorize(): bool` → `true`.
- `App\Http\Controllers\Mobile\ProfileController`:
  - `public function edit(Request $request): View` → `view('mobile.profile.edit', ['user' => $request->user()])`
  - `public function update(ProfileUpdateRequest $request): RedirectResponse` → samakan dengan desktop: bila `config('fortify.lowercase_usernames')` lowercase email; `$user->fill($request->validated()); if ($user->isDirty('email')) { $user->email_verified_at = null; } $user->save(); return back()->with('status', 'Profil diperbarui.');`
  - `public function resendVerification(Request $request): RedirectResponse` → `if (! $request->user() instanceof MustVerifyEmail) { return back(); }` (`Illuminate\Contracts\Auth\MustVerifyEmail`) lalu `if ($user->hasVerifiedEmail()) { return redirect()->route('dashboard'); } $user->sendEmailVerificationNotification(); return back()->with('status', 'verification-link-sent');`
- View `mobile/profile/edit.blade.php`: `<x-layouts::mobile title="Profil">`, form `PUT route('mobile.profile.update')` + `@csrf` + `@method('PUT')`, input `name` dan `email` (label + `old()`), pesan status, peringatan bila `$user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()` berisi form `POST route('mobile.profile.verification')`, `<x-mobile.bottom-bar />`.
- Bottom bar sudah aktif otomatis lewat `routeIs('profile.edit')`.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Mobile/MobileProfileTest.php
public function test_mobile_profile_page_is_displayed(): void   // iPhone UA, actingAs → GET profile.edit 200, assertSee('data-view="mobile"', false)
public function test_mobile_profile_can_update_name_and_email_and_resets_verification(): void
// PUT route('mobile.profile.update') name/email → redirect, user refresh: name & email baru, email_verified_at null
public function test_mobile_profile_rejects_email_already_taken(): void   // email milik user lain → assertSessionHasErrors('email')
public function test_mobile_profile_resend_verification_is_safe_for_non_must_verify_email_user(): void
// Notification::fake(); POST route('mobile.profile.verification') → redirect (bukan galat); Notification::assertNothingSent()
public function test_bottom_bar_marks_profile_active(): void   // GET profile.edit → assertSee('data-bottom-item="profil"', false) dan kelas is-active pada item itu
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Mobile/MobileProfileTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasi** FormRequest, controller, view, route, peta middleware, middleware di route `profile.edit`.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --compact tests/Feature/Mobile/MobileProfileTest.php tests/Feature/Settings/ProfileUpdateTest.php`
Expected: PASS semua.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Mobile/ProfileController.php app/Http/Requests/Mobile/ProfileUpdateRequest.php resources/views/mobile/profile app/Http/Middleware/ServeMobilePage.php routes/settings.php routes/mobile.php tests/Feature/Mobile/MobileProfileTest.php
git commit -m "feat: mobile profile page"
```

---

### Task 8: PWA — manifest, ikon, service worker, halaman offline, tombol pasang

**Files:**
- Create: `public/manifest.webmanifest`
- Create: `public/icons/icon-192.png`, `icon-512.png`, `icon-maskable-192.png`, `icon-maskable-512.png`
- Create: `public/sw.js`
- Create: `resources/views/mobile/offline.blade.php`
- Modify: `resources/views/layouts/mobile.blade.php` (`<link rel="manifest" href="/manifest.webmanifest">`, tombol pasang `hidden` di top bar dengan `data-install-app`)
- Modify: `resources/js/mobile.js` (registrasi SW, `beforeinstallprompt` → tampilkan tombol, toggle sandi `[data-password-toggle]`, preview gambar `[data-image-preview]`, `data-confirm` pada form)
- Modify: `routes/web.php` (route `GET offline` → `Route::view('offline', 'mobile.offline')->name('mobile.offline')`, tanpa auth)
- Test: `tests/Feature/Mobile/MobilePwaTest.php`

**Interfaces:**
- `public/manifest.webmanifest`: `name` & `short_name` `"GABUT"`, `lang` `"id"`, `start_url` `"/dashboard"`, `scope` `"/"`, `display` `"standalone"`, `background_color` `"#05070a"`, `theme_color` `"#05070a"`, `icons`: 4 entri (`192x192` & `512x512` `purpose: "any"`, plus `maskable` untuk keduanya).
- Ikon PNG di-generate sekali dengan PHP GD (skrip sementara, **tidak di-commit**): latar `#05070a`, skull pixel-art dari frame ASCII `open` (blok persegi warna `#f4fbff`, grid 16×12, margin aman untuk maskable). Hanya PNG hasil yang di-commit.
- `public/sw.js`: `const CACHE = 'gabut-mobile-v1'`; `install` precache `['/offline', '/manifest.webmanifest', '/icons/icon-192.png', '/icons/icon-512.png']` + `skipWaiting()`; `activate` hapus cache lama + `clients.claim()`; `fetch`: hanya GET same-origin — `request.mode === 'navigate'` → `fetch` network-only, catch → `caches.match('/offline')`; `pathname` mulai `/build/assets/` atau `/icons/` → cache-first (simpan setelah fetch); selain itu biarkan lewat jaringan tanpa disimpan (HTML tidak pernah di-cache).
- `resources/js/mobile.js`: registrasi SW saat `load` (`navigator.serviceWorker.register('/sw.js', { scope: '/' })`), `beforeinstallprompt` → tampilkan `[data-install-app]`, klik → `prompt()`; toggle input sandi; preview gambar dengan `URL.createObjectURL`; `submit` listener untuk form `[data-confirm]` → `confirm(dataset.confirm)`.
- Layout mobile: `<link rel="manifest" href="/manifest.webmanifest">` dan tombol `<button type="button" data-install-app hidden>pasang aplikasi</button>` (disembunyikan default; hanya muncul lewat JS).

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Mobile/MobilePwaTest.php
public function test_offline_page_is_public(): void   // GET route('mobile.offline') tanpa auth → 200, assertSee('data-view="mobile"', false)
public function test_manifest_is_valid_and_lists_required_icons(): void
// file public_path('manifest.webmanifest') ada; json_decode array; assert name/short_name 'GABUT', start_url '/dashboard', display 'standalone', theme_color '#05070a'; ikon memuat sizes 192x192 & 512x512; ada minimal satu purpose 'maskable'
public function test_icon_files_exist_and_are_png(): void   // untuk 4 ikon: file ada, getimagesize → IMAGETYPE_PNG, dimensi sesuai nama
public function test_service_worker_never_caches_navigation_requests(): void
// isi public/sw.js memuat "request.mode === 'navigate'", memuat "caches.match('/offline')", dan tidak memuat "cache.put(request, response)" di jalur navigasi (assertStringNotContainsString untuk penanda yang ditetapkan: navigasi memakai fetch tanpa cache.put — cek blok navigate memuat 'return fetch' dan tidak memuat 'cache.put')
public function test_mobile_layout_links_manifest_and_install_button(): void
// iPhone UA GET '/' → assertSee('/manifest.webmanifest', false), assertSee('data-install-app', false), assertSee('rel="manifest"', false)
public function test_desktop_layout_does_not_link_manifest(): void
// default UA GET '/' → assertDontSee('manifest.webmanifest', false)
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Mobile/MobilePwaTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasi** manifest, ikon (generate via PHP GD sekali jalan), `sw.js`, view offline, JS, layout head + tombol pasang, route offline.

- [ ] **Step 4: Build + jalankan test**

Run: `npm run build && php artisan test --compact tests/Feature/Mobile/MobilePwaTest.php`
Expected: PASS semua.

- [ ] **Step 5: Commit**

```bash
git add public/manifest.webmanifest public/icons public/sw.js resources/views/mobile/offline.blade.php resources/views/layouts/mobile.blade.php resources/js/mobile.js routes/web.php tests/Feature/Mobile/MobilePwaTest.php
git commit -m "feat: mobile PWA manifest, service worker, offline page"
```

---

### Task 9: Verifikasi akhir, anggaran berat, dan pembersihan

**Files:**
- Modify (bila perlu): file yang dilaporkan Pint/PHPStan.

- [ ] **Step 1: Format & analisis statis**

```bash
vendor/bin/pint --dirty --format agent
composer types:check
```
Expected: Pint bersih; PHPStan tanpa galat.

- [ ] **Step 2: Build dan ukur anggaran berat**

```bash
npm run build
```
Ukur ukuran CSS + JS mobile hasil build di `public/build/assets/` (file `mobile-*.css` + `mobile-*.js`, sebelum gzip) — harus ≤ 30 KB total. Catat angkanya untuk laporan.

- [ ] **Step 3: Jalankan seluruh test suite**

Run: `php artisan test --compact`
Expected: semua lulus kecuali kegagalan baseline `EmailVerificationTest::test_unverified_users_are_redirected_to_the_email_verification_prompt` (2 skip baseline tetap skip). Tidak boleh ada kegagalan baru.

- [ ] **Step 4: Cek daftar route & commit terakhir**

```bash
php artisan route:list --except-vendor | grep -E 'rekening|profile|offline|login|dashboard'
git add -A
git commit -m "chore: final verification for mobile PWA"
```
Expected: route `mobile.*` muncul; route desktop tidak berubah nama/URI.
