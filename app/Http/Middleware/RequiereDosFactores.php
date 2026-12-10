<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administradores y supervisores no entran al panel hasta confirmar el segundo factor (2FA).
 * Los ajustes de la cuenta quedan fuera de este filtro para que puedan activarlo.
 */
class RequiereDosFactores
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user('web');

        if ($usuario !== null && $usuario->requiereDosFactores() && $usuario->two_factor_confirmed_at === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Tu rol exige verificación en dos pasos. Actívala para continuar.']);

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
