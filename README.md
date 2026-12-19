# GABUT

Aplikasi manajemen data rekening nasabah berbasis Laravel + Livewire, dengan panel admin
(peran & izin, log aktivitas, blokir IP) serta versi mobile yang bisa dipasang sebagai PWA.

## Fitur

### Autentikasi & akun
- Login, registrasi, lupa password, verifikasi email (Laravel Fortify).
- Two-factor authentication (TOTP + recovery code) dan passkey/WebAuthn.
- Pengaturan profil, password, tampilan, dan keamanan akun.

### Dashboard
- Versi desktop dan mobile memakai ringkasan yang sama (`App\Support\DashboardSummary`):
  sapaan, kesiapan keamanan akun (email, 2FA, passkey), jumlah passkey, status instalasi Octane.

### Peran & izin
- Model `Role` dan `Permission` dengan relasi many-to-many ke `User`.
- Halaman admin Livewire: `/admin/users`, `/admin/roles`, `/admin/permissions` (gate `admin.access`).
- Super admin otomatis lolos semua gate (`Gate::before` di `AppServiceProvider`).

### Rekening nasabah
- `/rekening` versi desktop dan versi mobile: daftar + pencarian, detail, tambah, ubah, hapus,
  serta unggah/hapus gambar pendukung (`rekenings`, `rekening_images`).
- Validasi bersama di `App\Concerns\RekeningValidationRules`, penanganan gambar di `App\Actions\RekeningImages`.

### Activity Log
- Middleware `LogActivity` mencatat setiap request: method, status, URL, route, IP, user + guard,
  user agent, referer, durasi, error, dan session. Request 404 dan penolakan 403 ikut tercatat.
- Menu `/admin/activities`: filter method & kelompok status (2xx–5xx), pencarian URL/route/IP/user,
  urut berdasarkan waktu, pilih jumlah baris per halaman, modal detail request, tombol blokir IP,
  dan **Clear Activity Log** berkonfirmasi.

### Blocked IPs
- Middleware `BlockIpAddress` menolak request dari IP terblokir dengan `403` dan menambah
  counter `hits` + `last_hit_at`.
- Menu `/admin/blocked-ips`: panel **Kandidat Blokir** (IP dengan response 4xx/5xx terbanyak
  dalam `candidate_window_hours`, tanpa blokir otomatis), daftar blokir dengan filter status,
  blokir permanen atau sementara (`blocked_until`), aktif/nonaktif tanpa menghapus, detail, hapus.
- Tombol blokir di halaman Activity membuka `/admin/blocked-ips?ip=...`; IP baru membuka form
  terisi, IP terdaftar membuka mode ubah.
- Pengaman: IP yang sedang dipakai admin tidak dapat diblokir, loopback/whitelist selalu lolos.

### Backup Database
- Menu `/admin/backups` (izin `backup.manage`): tombol **Backup Sekarang**, pencarian nama file,
  urut tanggal, pilih banyak baris untuk hapus sekaligus, unduh `.sql`, dan hapus dengan konfirmasi.
- Menjalankan `mysqldump` di server Linux (`--single-transaction --quick --routines --no-tablespaces`),
  password dikirim lewat env `MYSQL_PWD` sehingga tidak muncul di daftar proses.
- File disimpan di `storage/app/private/backups/backup_YYYY-MM-DD_HH-mm-ss.sql`; setiap eksekusi
  tercatat di tabel `database_backups` (ukuran, tipe Manual/Otomatis, status Sukses/Gagal, pesan error).
- Backup terjadwal lewat artisan: `php artisan backup:database` (tercatat sebagai tipe Otomatis).
  Contoh cron: `0 1 * * * cd /path/app && php artisan backup:database`.

### Mobile & PWA
- Deteksi viewport via User-Agent + middleware `ResolveViewport` / `ServeMobilePage`
  (`App\Support\MobileDetector`). Cookie `gabut_view=desktop` memaksa tampilan desktop di ponsel.
- Halaman mobile: landing, login, dashboard dengan bottom navigation, profil, rekening lengkap.
- `public/manifest.webmanifest`, service worker `public/sw.js`, halaman offline `/offline`,
  ikon 192/512 + maskable.

## Teknologi

| Komponen | Versi |
| --- | --- |
| PHP | 8.3+ |
| Laravel | 13 |
| Livewire | 4 |
| Flux UI | 2 |
| Laravel Fortify | 1.45 |
| Laravel Octane | 2.27 |
| Tailwind CSS + Vite | 4 / vite-plus |
| PHPUnit | 12 |
| Larastan, Pint | 3 / 1.32 |

## Persyaratan

- PHP 8.3 dengan ekstensi standar Laravel (`pdo`, `mbstring`, `openssl`, `fileinfo`, ...)
- Composer 2
- Node.js 20+ dan npm
- Database: MySQL/MariaDB (default `.env` lokal) atau SQLite

## Instalasi

Cara cepat:

```bash
composer setup
```

Atau langkah manual:

```bash
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan kredensial DB di .env
php artisan migrate
php artisan db:seed
npm install
npm run build
```

`db:seed` menjalankan `DatabaseSeeder`: membuat user contoh (`test@example.com`) lalu
`RolePermissionSeeder`, yang mengisi izin berikut dan memberikan semuanya ke peran `super_admin`:

| Izin | Fungsi |
| --- | --- |
| `admin.access` | Membuka menu Pengguna, Peran, dan Izin |
| `users.manage` | Kelola pengguna |
| `roles.manage` | Kelola peran |
| `permissions.manage` | Kelola izin |
| `rekening.manage` | Kelola data rekening nasabah |
| `activities.manage` | Membuka menu Activity dan membersihkan log |
| `ip-blocking.manage` | Mengelola daftar blokir IP |
| `backup.manage` | Membuat, mengunduh, dan menghapus file backup database |

Pengguna pertama yang terdaftar otomatis mendapat peran `super_admin` sehingga panel admin
langsung bisa diakses.

## Menjalankan

```bash
composer dev      # php artisan dev: server + queue + log + Vite sekaligus
npm run build     # build aset untuk produksi
```

Jika tampilan tidak berubah setelah mengubah Blade/CSS, jalankan `npm run build`
(atau `npm run dev`) karena kelas Tailwind dihasilkan saat build.

## Variabel lingkungan penting

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `ACTIVITY_LOG_ENABLED` | `true` | Saklar pencatatan request |
| `ACTIVITY_LOG_KEEP_DAYS` | `30` | Acuan umur baris log |
| `IP_BLOCKING_ENABLED` | `true` | Saklar penegakan blokir IP |
| `IP_BLOCKING_WHITELIST` | `127.0.0.1,::1` | Alamat yang tidak pernah diblokir |
| `IP_BLOCKING_CANDIDATE_HOURS` | `24` | Rentang waktu deteksi kandidat |
| `IP_BLOCKING_CANDIDATE_MIN_FAILURES` | `5` | Ambang jumlah kegagalan |
| `IP_BLOCKING_CANDIDATE_LIMIT` | `10` | Maksimum kandidat yang ditampilkan |
| `BACKUP_DISK` | `local` | Disk penyimpanan file backup (harus driver `local`) |
| `BACKUP_DIRECTORY` | `backups` | Folder backup di dalam disk |
| `BACKUP_DB_CONNECTION` | `mysql` | Nama koneksi database yang dibackup (driver mysql/mariadb) |
| `BACKUP_MYSQLDUMP` | `mysqldump` | Path biner mysqldump, misal `/usr/bin/mysqldump` |
| `BACKUP_TIMEOUT` | `600` | Batas waktu proses mysqldump (detik) |

Path yang tidak dicatat oleh Activity diatur di `config/activity-log.php`
(`up`, `livewire/*`, `admin/activities*`, `admin/blocked-ips*`, aset statis).

Catatan deployment: kalau aplikasi berada di belakang proxy/CDN, atur `trustProxies` di
`bootstrap/app.php` agar `$request->ip()` berisi IP klien, bukan IP proxy. Fitur backup
membutuhkan biner `mysqldump` di server Linux (paket `mysql-client`/`mariadb-client`) dan
`exec` tidak dinonaktifkan di `php.ini`.

## Pengujian & pemeriksaan

```bash
php artisan test                # seluruh test (PHPUnit)
php artisan test --compact tests/Feature/Admin/BlockedIpTest.php
vendor/bin/pint --dirty         # rapikan format file yang diubah
vendor/bin/phpstan analyse      # analisis statis (level 7)
composer test                   # config:clear + lint:check + types:check + test
```

Test terkait Activity dan blokir IP: `tests/Feature/Admin/ActivityLogTest.php`,
`tests/Feature/Admin/BlockedIpTest.php`. Test backup (memakai `Process::fake`):
`tests/Feature/Admin/DatabaseBackupTest.php`.

## Struktur penting

```
app/
  Actions/            penanganan gambar rekening, RunDatabaseBackup
  Concerns/           aturan validasi rekening
  Console/Commands/   backup:database
  Http/Controllers/Admin/  unduh file backup
  Http/Controllers/Mobile/   controller versi mobile
  Http/Middleware/    ResolveViewport, ServeMobilePage, LogActivity, BlockIpAddress
  Models/             User, Role, Permission, Rekening, RekeningImage, ActivityLog, BlockedIp, DatabaseBackup
  Support/            MobileDetector, DashboardSummary
config/               activity-log.php, ip-blocking.php, backup.php, octane.php, fortify.php
database/migrations/  users, passkeys, 2FA, roles/permissions, rekenings, activity_logs, blocked_ips, database_backups
resources/views/pages/     komponen Livewire satu file (⚡rekening, ⚡activities, ⚡blocked-ips, ⚡backups, admin/*)
resources/views/mobile/    tampilan versi mobile
routes/               web.php, mobile.php, settings.php
```

## Dokumentasi lain

- `CHANGELOG.md` — riwayat perubahan per fitur.
- `IP_BLOCKING.md` — panduan lengkap Activity → Blocked IPs dan cara mengadaptasinya.
- `docs/superpowers/` — spec dan rencana fitur rekening serta mobile PWA.
