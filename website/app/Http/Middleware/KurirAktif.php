<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API Kurir: token harus milik akun berperan kurir yang masih aktif. */
class KurirAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->peran !== 'kurir') {
            return response()->json(['message' => 'Hanya untuk akun kurir.'], 403);
        }

        if (! $user->aktif) {
            return response()->json(['message' => 'Akun kurir nonaktif.'], 403);
        }

        return $next($request);
    }
}
