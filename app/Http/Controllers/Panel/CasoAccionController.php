<?php

namespace App\Http\Controllers\Panel;

use App\Enums\NivelCaso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\CerrarCasoRequest;
use App\Http\Requests\Panel\DerivarCasoRequest;
use App\Http\Requests\Panel\DevolverCasoRequest;
use App\Http\Requests\Panel\HabilitarAyudaCasoRequest;
use App\Http\Requests\Panel\ReabrirCasoRequest;
use App\Http\Requests\Panel\ReasignarCasoRequest;
use App\Http\Requests\Panel\ReclasificarCasoRequest;
use App\Http\Requests\Panel\SeguimientoCasoRequest;
use App\Models\Caso;
use App\Models\DestinoDerivacion;
use App\Models\User;
use App\Services\CasoService;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Acciones de un profesional sobre un caso. Controlador delgado: la autorización la
 * resuelven la política y los Form Requests, y las reglas de negocio, CasoService.
 */
class CasoAccionController extends Controller
{
    public function __construct(private CasoService $casos) {}

    /**
     * Toma un caso nuevo y sin asignar.
     */
    public function tomar(Request $request, Caso $caso): RedirectResponse
    {
        Gate::authorize('tomar', $caso);

        return $this->ejecutar(fn () => $this->casos->tomar($caso, $request->user('web')));
    }

    /**
     * Devuelve el caso a la bandeja.
     */
    public function devolver(DevolverCasoRequest $request, Caso $caso): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->casos->devolver(
            $caso,
            $request->user('web'),
            $request->validated('detalle'),
        ));
    }

    /**
     * Cambia el nivel del caso (amarillo o rojo).
     */
    public function reclasificar(ReclasificarCasoRequest $request, Caso $caso): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->casos->reclasificar(
            $caso,
            $request->user('web'),
            NivelCaso::from($request->validated('nivel')),
            $request->validated('detalle'),
        ));
    }

    /**
     * Deriva el caso a un destino.
     */
    public function derivar(DerivarCasoRequest $request, Caso $caso): RedirectResponse
    {
        $destino = DestinoDerivacion::query()->findOrFail((int) $request->validated('destino_id'));

        return $this->ejecutar(fn () => $this->casos->derivar(
            $caso,
            $request->user('web'),
            $destino,
            $request->validated('detalle'),
        ));
    }

    /**
     * Pasa el caso a "en seguimiento".
     */
    public function seguimiento(SeguimientoCasoRequest $request, Caso $caso): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->casos->iniciarSeguimiento(
            $caso,
            $request->user('web'),
            $request->validated('detalle'),
        ));
    }

    /**
     * Habilita el botón de ayuda de la persona por unas horas, fuera de su jornada.
     */
    public function habilitarAyuda(HabilitarAyudaCasoRequest $request, Caso $caso): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->casos->habilitarAyuda($caso, $request->user('web'), (int) $request->validated('horas')));
    }

    /**
     * Cierra el caso.
     */
    public function cerrar(CerrarCasoRequest $request, Caso $caso): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->casos->cerrar(
            $caso,
            $request->user('web'),
            $request->validated('detalle'),
        ));
    }

    /**
     * Reabre un caso cerrado (supervisor).
     */
    public function reabrir(ReabrirCasoRequest $request, Caso $caso): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->casos->reabrir($caso, $request->user('web'), $request->validated('detalle')));
    }

    /**
     * Pasa el caso a otro profesional (supervisor).
     */
    public function reasignar(ReasignarCasoRequest $request, Caso $caso): RedirectResponse
    {
        $nuevo = User::query()->findOrFail((int) $request->validated('profesional_id'));

        return $this->ejecutar(fn () => $this->casos->reasignar($caso, $request->user('web'), $nuevo, $request->validated('detalle')));
    }

    /**
     * Ejecuta la acción y vuelve a la página anterior. Si el servicio rechaza la operación
     * (DomainException, p. ej. sin cupo), el mensaje llega al frontend como el error `accion`.
     *
     * `Closure` es el tipo de una función anónima, como `() => void` en TypeScript.
     */
    private function ejecutar(Closure $accion): RedirectResponse
    {
        try {
            $accion();
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back();
    }
}
