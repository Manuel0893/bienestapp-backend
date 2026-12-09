<?php

namespace App\Services;

use App\Models\AppUser;

/**
 * Decide si el botón de ayuda de la app está disponible para una persona en este momento.
 *
 * Está disponible si se cumple alguna de estas condiciones:
 *  1. `seguimiento.ayuda_solo_en_jornada` está apagado (funciona a toda hora).
 *  2. La persona está dentro de su jornada laboral.
 *  3. Tiene un caso abierto (una eventualidad que ya requiere asistencia).
 *  4. Su profesional asignado la habilitó a mano y la habilitación sigue vigente.
 */
class AyudaService
{
    public function estaDisponible(AppUser $appUser): bool
    {
        if (! config('seguimiento.ayuda_solo_en_jornada')) {
            return true;
        }

        return JornadaLaboral::de($appUser)->estaEnHorario(now())
            || $this->tieneCasoAbierto($appUser)
            || $this->habilitadaManualmente($appUser);
    }

    public function tieneCasoAbierto(AppUser $appUser): bool
    {
        return $appUser->casos()->abiertos()->exists();
    }

    /**
     * `?->` devuelve null si la fecha es null; `isFuture()` es de Carbon (como una fecha con métodos).
     */
    public function habilitadaManualmente(AppUser $appUser): bool
    {
        return $appUser->ayuda_habilitada_hasta?->isFuture() ?? false;
    }
}
