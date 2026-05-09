<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * URI yang dikecualikan dari verifikasi CSRF.
     * Semua API route dikecualikan karena menggunakan token Sanctum.
     */
    protected $except = [
        'api/*',
    ];
}