<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan hasil backup
    |--------------------------------------------------------------------------
    |
    | Disk dan folder tempat file .sql disimpan. Disk harus memakai driver
    | "local" karena mysqldump menulis file langsung ke path absolut.
    |
    */

    'disk' => env('BACKUP_DISK', 'local'),
    'directory' => env('BACKUP_DIRECTORY', 'backups'),

    /*
    |--------------------------------------------------------------------------
    | Koneksi & biner mysqldump
    |--------------------------------------------------------------------------
    |
    | Koneksi database yang dibackup (harus driver mysql/mariadb) dan lokasi
    | biner mysqldump di server Linux, misal /usr/bin/mysqldump.
    |
    */

    'connection' => env('BACKUP_DB_CONNECTION', 'mysql'),
    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

    /*
    |--------------------------------------------------------------------------
    | Batas waktu proses (detik)
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('BACKUP_TIMEOUT', 600),

];
