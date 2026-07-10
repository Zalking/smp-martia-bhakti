<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scanner Secret
    |--------------------------------------------------------------------------
    | Header X-Scanner-Secret wajib dikirim oleh halaman scanner.
    | Set di .env: ATTENDANCE_SCANNER_SECRET=your_secret_here
    | Kosongkan untuk disable validasi secret.
    */
    'scanner_secret' => env('ATTENDANCE_SCANNER_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Default Attendance Times
    |--------------------------------------------------------------------------
    | Ini adalah fallback jika pengaturan di database belum ada.
    | Pengaturan utama dikelola melalui tabel attendance_settings.
    */
    'default_open_time'  => env('ATTENDANCE_OPEN_TIME', '05:30'),
    'default_deadline'   => env('ATTENDANCE_DEADLINE', '06:30'),
    'default_close_time' => env('ATTENDANCE_CLOSE_TIME', '09:00'),
    'alpha_time'         => env('ATTENDANCE_ALPHA_TIME', '06:31'),

    /*
    |--------------------------------------------------------------------------
    | School Holidays
    |--------------------------------------------------------------------------
    | Daftar tanggal libur dipisahkan koma, contoh:
    | ATTENDANCE_HOLIDAYS=2026-01-01,2026-08-17,2026-12-25
    */
    'holidays' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ATTENDANCE_HOLIDAYS', ''))
    ))),
];
