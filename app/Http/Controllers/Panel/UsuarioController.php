<?php

namespace App\Http\Controllers\Panel;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AccionCuentaRequest;
use App\Http\Requests\Panel\CrearUsuarioRequest;
use App\Models\User;
use App\Services\CuentaService;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestión de cuentas del panel (solo administradores; la ruta usa el middleware `administrador`).
 * Controlador delgado: las reglas y la auditoría viven en CuentaService.
 */
class UsuarioController extends Controller
{
    public function __construct(private CuentaService $cuentas) {}

    public function index(Request $request): Response
    {
        $usuarios = User::query()
            ->with('fichaProfesional')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'nombre' => $u->name,
                'email' => $u->email,
                'rol' => $u->rol->value,
                'rol_etiqueta' => $u->rol->etiqueta(),
                'es_supervisor' => $u->fichaProfesional?->es_supervisor === true,
                'titulo' => $u->fichaProfesional?->titulo,
                'registro_sis' => $u->fichaProfesional?->registro_sis,
                'activa' => $u->estaActiva(),
                'dos_factores' => $u->two_factor_confirmed_at !== null,
                'soy_yo' => $u->is($request->user('web')),
            ])
            ->all();

        return Inertia::render('panel/usuarios/index', [
            'usuarios' => $usuarios,
            'roles' => array_map(
                fn (RolUsuario $r): array => ['valor' => $r->value, 'etiqueta' => $r->etiqueta()],
                RolUsuario::cases(),
            ),
        ]);
    }

    public function store(CrearUsuarioRequest $request): RedirectResponse
    {
        $this->cuentas->crear($request->user('web'), $request->validated());

        return back();
    }

    public function desactivar(AccionCuentaRequest $request, User $usuario): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->cuentas->desactivar($request->user('web'), $usuario, $request->validated('detalle')));
    }

    public function reactivar(AccionCuentaRequest $request, User $usuario): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->cuentas->reactivar($request->user('web'), $usuario, $request->validated('detalle')));
    }

    public function otorgarSupervisor(AccionCuentaRequest $request, User $usuario): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->cuentas->cambiarSupervisor($request->user('web'), $usuario, true));
    }

    public function retirarSupervisor(AccionCuentaRequest $request, User $usuario): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->cuentas->cambiarSupervisor($request->user('web'), $usuario, false));
    }

    public function restablecerDosFactores(AccionCuentaRequest $request, User $usuario): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->cuentas->restablecerDosFactores($request->user('web'), $usuario, $request->validated('detalle')));
    }

    public function reenviarInvitacion(AccionCuentaRequest $request, User $usuario): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->cuentas->reenviarInvitacion($request->user('web'), $usuario));
    }

    /**
     * Corre la acción y convierte una regla de negocio incumplida en un error visible.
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
