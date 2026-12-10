<?php

use App\Http\Middleware\CabecerasDeSeguridad;
use App\Http\Middleware\EnsureCuentaActiva;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequiereDosFactores;
use App\Http\Middleware\SoloAdministradores;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Detrás de un proxy o balanceador (Nginx, Cloudflare...) hay que indicar en el .env cuáles son
        // de confianza (TRUSTED_PROXIES, separados por coma, o `*` si solo el proxy llega al servidor);
        // así Laravel sabe que la petición original fue por HTTPS y ve la IP real del visitante.
        $proxies = env('TRUSTED_PROXIES');
        if (is_string($proxies) && $proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Cabeceras de seguridad en el panel y en la API.
        $middleware->append(CabecerasDeSeguridad::class);

        $middleware->alias([
            'dos-factores' => RequiereDosFactores::class,
            'administrador' => SoloAdministradores::class,
        ]);

        $middleware->web(append: [
            EnsureCuentaActiva::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
