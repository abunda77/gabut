<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pencatatan aktivitas request
    |--------------------------------------------------------------------------
    |
    | Saklar utama middleware LogActivity. Matikan saat import data besar atau
    | investigasi insiden agar tidak ada penulisan log selama request.
    |
    */

    'enabled' => (bool) env('ACTIVITY_LOG_ENABLED', true),

    /*
    | Method yang tidak perlu dicatat karena bukan aksi pengguna.
    */

    'ignore_methods' => ['HEAD', 'OPTIONS'],

    /*
    | Path yang dikecualikan dari pencatatan: endpoint health check, request
    | Livewire, aset statis, dan halaman admin Activity/Blocked IPs sendiri
    | supaya membuka halaman admin tidak menambah ribuan baris log.
    */

    'ignore_paths' => [
        'up',
        'livewire/*',
        'admin/activities*',
        'admin/blocked-ips*',
        'admin/backups',
        'build/*',
        'storage/*',
        'favicon.ico',
    ],

    /*
    | Umur baris log (hari). Dipakai sebagai acuan pembersihan berkala.
    */

    'keep_days' => (int) env('ACTIVITY_LOG_KEEP_DAYS', 30),

];
