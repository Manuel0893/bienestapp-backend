<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a cuentas de administración (los demás reciben 403).
 */
class SoloAdministradores
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user('web')?->esAdministrador(), 403);

        return $next($request);
    }
}
