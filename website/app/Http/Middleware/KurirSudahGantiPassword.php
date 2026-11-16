<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API Kurir: selama wajib ganti password, endpoint lain (tugas, status, COD) diblokir. */
class KurirSudahGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ganti_password) {
            return response()->json([
                'message' => 'Anda wajib mengganti password terlebih dahulu.',
                'must_change_password' => true,
            ], 403);
        }

        return $next($request);
    }
}
