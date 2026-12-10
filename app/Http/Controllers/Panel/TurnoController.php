<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarTurnoRequest;
use App\Models\Profesional;
use App\Models\Turno;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Guardia y turnos (solo lectura): quién está de guardia ahora y los turnos que vienen.
 * Crear, editar y borrar turnos es solo para supervisores (ver TurnoPolicy).
 */
class TurnoController extends Controller
{
    /** Cuántos turnos se listan como máximo. */
    private const LIMITE = 30;

    public function index(Request $request): Response
    {
        $usuario = $request->user('web');

        // Solo el personal con ficha profesional ve la guardia (como la bandeja de casos).
        Gate::authorize('viewAny', Turno::class);

        $turnos = Turno::query()
            ->with('profesionales.user')
            ->where('fin', '>=', now())
            ->orderBy('inicio')
            ->limit(self::LIMITE)
            ->get()
            ->map(fn (Turno $turno): array => [
                'id' => $turno->id,
                'inicio' => $turno->inicio->toIso8601String(),
                'fin' => $turno->fin->toIso8601String(),
                // Un turno ya iniciado y no terminado es el vigente.
                'vigente' => $turno->inicio->lte(now()),
                'editable' => $usuario->can('update', $turno),
                'profesionales' => $turno->profesionales
                    // `pivot` es la fila de la tabla intermedia (profesional_turno); trae la columna `rol`.
                    // `sortBy` ordena por rol: "respaldo" < "titular", por eso se invierte.
                    ->sortByDesc(fn (Profesional $p): string => $p->getRelation('pivot')->rol)
                    ->map(fn (Profesional $p): array => [
                        'id' => $p->id,
                        'nombre' => $p->user->name,
                        'rol' => $p->getRelation('pivot')->rol,
                        'soy_yo' => $p->user_id === $usuario->id,
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();

        $puedeGestionar = $usuario->can('create', Turno::class);

        return Inertia::render('panel/turnos/index', [
            'turnos' => $turnos,
            'puede_gestionar' => $puedeGestionar,
            // Lista para el formulario: solo se calcula para supervisores.
            'profesionales' => $puedeGestionar
                ? Profesional::query()->with('user')->get()
                    ->map(fn (Profesional $p): array => ['id' => $p->id, 'nombre' => $p->user->name])
                    ->sortBy('nombre')->values()->all()
                : [],
        ]);
    }

    /**
     * Crea un turno con sus profesionales.
     */
    public function store(GuardarTurnoRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $turno = Turno::create($request->safe()->only(['inicio', 'fin']));
            $this->asignarProfesionales($turno, $request->validated('profesionales'));
        });

        return back();
    }

    /**
     * Edita fechas y profesionales de un turno que no terminó.
     */
    public function update(GuardarTurnoRequest $request, Turno $turno): RedirectResponse
    {
        DB::transaction(function () use ($request, $turno): void {
            $turno->update($request->safe()->only(['inicio', 'fin']));
            $this->asignarProfesionales($turno, $request->validated('profesionales'));
        });

        return back();
    }

    /**
     * Borra un turno que no terminó (la tabla intermedia se limpia en cascada).
     */
    public function destroy(Turno $turno): RedirectResponse
    {
        Gate::authorize('delete', $turno);

        $turno->delete();

        return back();
    }

    /**
     * Reemplaza los profesionales del turno por la lista recibida.
     *
     * @param  list<array{profesional_id: int, rol: string}>  $profesionales
     */
    private function asignarProfesionales(Turno $turno, array $profesionales): void
    {
        // `sync` recibe [id => [datos de la intermedia]] y deja exactamente esas filas.
        $turno->profesionales()->sync(
            collect($profesionales)->mapWithKeys(fn (array $p): array => [
                $p['profesional_id'] => ['rol' => $p['rol']],
            ])->all(),
        );
    }
}
