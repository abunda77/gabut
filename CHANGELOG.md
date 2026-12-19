# Changelog

Semua perubahan penting pada proyek ini dicatat di file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/),
dan penomoran versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

Rentang commit: `c26d818` → `f22aba8` (2026-12-15).

### Added

#### Dasar aplikasi
- Baseline Laravel + Livewire starter kit: autentikasi (login, register, lupa password, verifikasi email), two-factor authentication, passkey, serta halaman pengaturan profil, password, tampilan, dan recovery code (`c26d818`).

#### Peran & izin (role permission)
- Model `Role` dan `Permission` beserta tabel `roles`, `permissions`, dan tabel pivot `role_permission` (`ac9ea49`).
- `RolePermissionSeeder`: izin `admin.access`, `users.manage`, `roles.manage`, `permissions.manage`, `rekening.manage`, peran `super_admin`, dan promosi otomatis pengguna pertama menjadi super admin.
- Halaman admin berbasis Livewire: kelola pengguna, peran, dan izin di `/admin/users`, `/admin/roles`, `/admin/permissions` dengan gate `can:admin.access`.

#### Menu Rekening (desktop)
- Model `Rekening` dan `RekeningImage` + migration `rekenings` dan `rekening_images` (relasi cascade delete) (`c137676`).
- Halaman Livewire `pages::rekening` di `/rekening`: daftar dengan pencarian, detail, tambah, ubah, hapus, serta unggah gambar rekening. Dilindungi gate `can:rekening.manage`.
- Aturan validasi bersama di `app/Concerns/RekeningValidationRules` dan penanganan gambar di `app/Actions/RekeningImages` agar desktop dan mobile memakai logika yang sama (`bf91929`).

#### Dashboard desktop baru
- Ringkasan dashboard via `App\Support\DashboardSummary`: sapaan + nama depan, kesiapan keamanan akun (email terverifikasi, 2FA aktif, passkey terpasang), jumlah passkey dan terakhir dipakai, serta status instalasi Octane (`034935b`, `9c40ee9`).
- Sidebar dan menu pengguna desktop diperbarui, styling dashboard di `resources/css/app.css`.
- Laravel Octane ditambahkan (`laravel/octane` + `config/octane.php`) (`034935b`, `fe0f33c`).

#### Versi mobile
- Deteksi viewport: middleware `ResolveViewport` dan `ServeMobilePage`, `App\Support\MobileDetector` (deteksi User-Agent + cookie `gabut_view` untuk paksa tampilan desktop), layout `layouts/mobile`, `resources/css/mobile.css`, dan `resources/js/mobile.js` (`c631a6e`).
- Halaman landing mobile (`c631a6e`) dan halaman login mobile (`4a3584b`).
- Dashboard mobile dengan bottom navigation (`components/mobile/bottom-bar`, `components/mobile/icon`) memakai `DashboardSummary` yang sama dengan desktop (`9c40ee9`).
- Rekening versi mobile: daftar + pencarian, detail, tambah, ubah, hapus, unggah dan hapus gambar; route di `routes/mobile.php`, validasi di `App\Http\Requests\Mobile\RekeningRequest` (`38383a3`, `f073acf`).
- Halaman profil mobile: ubah profil dan kirim ulang email verifikasi (`c5f8ed5`).

#### PWA mobile
- `public/manifest.webmanifest` (nama GABUT, mode `standalone`, `start_url: /dashboard`).
- Service worker `public/sw.js` dengan precache dan halaman offline `/offline` (`mobile.offline`).
- Ikon aplikasi 192/512 dan varian maskable di `public/icons/`.
- Dua spec + plan pendukung di `docs/superpowers/`.

#### Activity Log & Blocked IPs
- Middleware `LogActivity` (global, paling luar) mencatat setiap request: method, status, URL, route, IP, user + guard, user agent, referer, durasi, error, session; request 404 dan penolakan 403 ikut tercatat. Daftar path yang dikecualikan diatur di `config/activity-log.php` (health check, `livewire/*`, aset statis, halaman admin Activity/Blocked IPs).
- Tabel `activity_logs` + model `App\Models\ActivityLog` dengan scope `search`, `filterMethod`, `filterStatus` (kelompok 2xx–5xx).
- Middleware `BlockIpAddress` (grup `web` dan `api`) menolak request dari IP terblokir dengan 403, menambah counter `hits` + `last_hit_at`; daftar whitelist default `127.0.0.1,::1`.
- Tabel `blocked_ips` (UUID) + model `App\Models\BlockedIp` dengan scope `active()`, `search()`, `filterState()`, dukungan blokir permanen atau sementara (`blocked_until`), serta status Aktif/Kedaluwarsa/Nonaktif.
- Halaman menu **Activity** (`/admin/activities`, izin `activities.manage`): filter method + kelompok status, pencarian URL/route/IP/user, urut berdasarkan waktu, pilih jumlah baris per halaman, 15 baris default, modal detail request, tombol blokir IP per baris, dan Clear Activity Log berkonfirmasi.
- Halaman menu **Blocked IPs** (`/admin/blocked-ips`, izin `ip-blocking.manage`): panel Kandidat Blokir (agregasi IP dengan response 4xx/5xx terbanyak dari `activity_logs`, tanpa blokir otomatis), daftar blokir dengan filter status, form blokir/ubah (permanen atau sampai waktu tertentu), aktif/nonaktif tanpa hapus, detail, dan hapus dengan konfirmasi.
- Penghubung dua menu: tombol blokir di Activity menautkan ke `/admin/blocked-ips?ip=...`; IP baru membuka form terisi, IP yang sudah terdaftar membuka mode ubah sehingga tidak ada error duplikat.
- Pengaman: IP yang sedang dipakai admin tidak dapat diblokir, loopback/whitelist selalu lolos, saklar `IP_BLOCKING_ENABLED`/`ACTIVITY_LOG_ENABLED` bisa mematikan fitur.
- Konfigurasi `config/activity-log.php`, `config/ip-blocking.php`, variabel `.env` terkait di `.env.example`, izin `activities.manage` dan `ip-blocking.manage` di `RolePermissionSeeder`, serta menu grup **Keamanan** di sidebar.
- Pengujian: `tests/Feature/Admin/ActivityLogTest.php` dan `tests/Feature/Admin/BlockedIpTest.php` (33 test).

#### Backup Database
- Halaman `/admin/backups` (izin `backup.manage`): tombol **Backup Sekarang**, pencarian nama file, urut tanggal, pilih banyak baris untuk hapus sekaligus, unduh `.sql`, dan hapus dengan konfirmasi.
- Aksi `App\Actions\RunDatabaseBackup` menjalankan `mysqldump` (`--single-transaction --quick --routines --no-tablespaces --skip-lock-tables`), mendukung koneksi via host/port atau unix socket, dan mengirim password lewat env `MYSQL_PWD` agar tidak terlihat di daftar proses.
- Tabel `database_backups` + model `App\Models\DatabaseBackup`: menyimpan nama file, path, ukuran, tipe (Manual/Otomatis), status (Sukses/Gagal), pesan error, pembuat, dan waktu; file disimpan di `storage/app/private/backups/`.
- Kegagalan `mysqldump` (biner tidak ada, akses ditolak, timeout, file kosong) dicatat sebagai baris berstatus Gagal beserta pesannya, file setengah jadi dihapus.
- Perintah artisan `backup:database` untuk backup terjadwal (tercatat tipe Otomatis); exit code non-zero saat gagal.
- Route unduh `admin.backups.download`, konfigurasi `config/backup.php` (disk, direktori, biner mysqldump, koneksi, timeout), variabel `.env` terkait, izin `backup.manage` di `RolePermissionSeeder`, dan menu grup **Sistem** di sidebar.
- Pengujian: `tests/Feature/Admin/DatabaseBackupTest.php` (13 test, `Process::fake`).

#### Pengujian
- Feature test admin: `tests/Feature/Admin/{UserManagementTest,RoleManagementTest,PermissionManagementTest}.php`.
- Feature test rekening: `RekeningManagementTest`, `RekeningModelTest`.
- Feature test mobile: `tests/Feature/Mobile/*` (landing, login, dashboard, rekening list, rekening write, profile, PWA).
- Unit test: `MobileDetectorTest`, `RekeningValidationRulesTest`.
- Factory baru: `RoleFactory`, `PermissionFactory`, `RekeningFactory`.

### Changed
- Validasi dan penanganan gambar rekening diekstrak ke class bersama sehingga alur desktop dan mobile tidak duplikat (`bf91929`).
- Dashboard desktop dirombak tampilannya dan kini mengambil data dari `DashboardSummary` (`034935b`, `9c40ee9`).
- `routes/web.php` memakai middleware `ServeMobilePage` pada route yang punya versi mobile.

### Fixed
- Gambar rekening yang tersimpan bisa dihapus dari form, termasuk penghapusan berkas di storage; gambar milik rekening lain ditolak (`49acb5c`).
- Upload gambar rekening diperbaiki (`c137676`).
- Target sentuh (touch target) mobile dinaikkan agar memenuhi minimal 44px (`e2478c1`).
- `.gitignore` diperbarui: artefak Octane, log workspace lokal `.superpowers/` (`097d7a6`, `f58ca7e`, `fe0f33c`, `8e5bfca`, `f22aba8`).

### Catatan
- Belum ada tag rilis; seluruh perubahan di atas masih berstatus `Unreleased`.
- Versi mobile dipilih otomatis dari User-Agent. Cookie `gabut_view=desktop` memaksa tampilan desktop di perangkat mobile.
