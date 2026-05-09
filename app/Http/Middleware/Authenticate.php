<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Redirect ke halaman login jika belum autentikasi.
     * Untuk API: kembalikan 401 JSON, bukan redirect.
     */
    protected function redirectTo(Request $request): ?string
    {
        if (! $request->expectsJson()) {
            return null; // API only — tidak ada halaman login
        }
        return null;
    }

    /**
     * Override untuk kirim JSON 401 alih-alih redirect.
     */
    protected function unauthenticated($request, array $guards): never
    {
        abort(response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
        ], 401));
    }
}