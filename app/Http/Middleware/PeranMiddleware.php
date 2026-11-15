<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian di route: ->middleware(PeranMiddleware::class . ':manajer')
 * atau beberapa peran: PeranMiddleware::class . ':admin,manajer'
 */
class PeranMiddleware
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        abort_unless($user && $user->aktif && $user->adalah(...$peran), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
