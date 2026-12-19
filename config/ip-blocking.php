<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Saklar utama
    |--------------------------------------------------------------------------
    |
    | Matikan saat import data besar atau investigasi insiden. Saat false,
    | middleware BlockIpAddress meloloskan semua request.
    |
    */

    'enabled' => (bool) env('IP_BLOCKING_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Whitelist
    |--------------------------------------------------------------------------
    |
    | Alamat yang tidak pernah diblokir walau tercatat di tabel blocked_ips.
    | Loopback wajib ada agar akses lokal & health check tidak ikut terkunci.
    |
    */

    'whitelist' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'IP_BLOCKING_WHITELIST',
        '127.0.0.1,::1',
    ))))),

    /*
    |--------------------------------------------------------------------------
    | Deteksi kandidat dari activity_logs
    |--------------------------------------------------------------------------
    |
    | Kandidat hanya saran; tidak pernah memblokir otomatis. Nilai default yang
    | masuk akal untuk produksi kecil/menengah: 5 kegagalan dalam 24 jam.
    |
    */

    'candidate_window_hours' => (int) env('IP_BLOCKING_CANDIDATE_HOURS', 24),
    'candidate_min_failures' => (int) env('IP_BLOCKING_CANDIDATE_MIN_FAILURES', 5),
    'candidate_limit' => (int) env('IP_BLOCKING_CANDIDATE_LIMIT', 10),

];
