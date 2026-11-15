<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaksaGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->wajib_ganti_password) {
            return redirect()->route('password.ganti')
                ->with('info', 'Anda wajib mengganti password sebelum melanjutkan.');
        }

        return $next($request);
    }
}
