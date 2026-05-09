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
    'default_open_time'  => env('ATTENDANCE_OPEN_TIME', '06:00'),
    'default_deadline'   => env('ATTENDANCE_DEADLINE', '08:00'),
    'default_close_time' => env('ATTENDANCE_CLOSE_TIME', '09:00'),
];