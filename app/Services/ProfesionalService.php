<?php

namespace App\Services;

use App\Enums\RolTurno;
use App\Models\Profesional;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consultas sobre profesionales: quién está de guardia y quién tiene cupo para más casos.
 */
class ProfesionalService
{
    /**
     * Profesionales con un turno vigente en `$momento` y el rol indicado.
     *
     * @return Collection<int, Profesional>
     */
    // `RolTurno $rol = RolTurno::Titular` es un valor por defecto, igual que en TypeScript.
    // `?CarbonInterface` significa "CarbonInterface o null" (en TS: `momento?: Date | null`).
    public function enGuardia(RolTurno $rol = RolTurno::Titular, ?CarbonInterface $momento = null): Collection
    {
        // `??=` asigna solo si la variable es null: `momento ??= new Date()` en TS.
        $momento ??= now();

        return Profesional::query()
            ->whereHas('turnos', function (Builder $turnos) use ($rol, $momento): void {
                $turnos
                    ->where('inicio', '<=', $momento)
                    ->where('fin', '>=', $momento)
                    ->where('profesional_turno.rol', $rol);
            })
            ->get();
    }

    /**
     * Casos no cerrados que el usuario tiene asignados.
     */
    public function casosAbiertos(User $user): int
    {
        return $user->casosAsignados()->abiertos()->count();
    }

    /**
     * Un usuario tiene cupo si tiene ficha profesional y no alcanzó su `limite_casos`.
     */
    public function tieneCupo(User $user): bool
    {
        $profesional = $user->profesional;

        if ($profesional === null) {
            return false;
        }

        return $this->casosAbiertos($user) < $profesional->limite_casos;
    }
}
