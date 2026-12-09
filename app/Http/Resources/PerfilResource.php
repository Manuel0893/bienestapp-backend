<?php

namespace App\Http\Resources;

use App\Models\AppUser;
use App\Services\AyudaService;
use App\Services\JornadaLaboral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Perfil del usuario de la app. Nunca expone `id`, `codigo_interno` ni datos de identidad.
 *
 * @mixin AppUser
 */
class PerfilResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'alias' => $this->alias,
            'rango_edad' => $this->rango_edad->value,
            'comuna_id' => $this->comuna_id,
            'rubro_id' => $this->rubro_id,
            'organizacion' => $this->organizacion?->nombre,
            'cargo' => $this->cargo?->nombre,
            // La columna `time` llega como "20:00:00"; la app usa "20:00".
            'hora_checkin' => substr((string) $this->hora_checkin, 0, 5),
            // Jornada laboral: el seguimiento (y el botón de ayuda) solo funcionan dentro de ella.
            'jornada_dias' => $this->jornada_dias ?? JornadaLaboral::DIAS_POR_DEFECTO,
            'jornada_inicio' => substr((string) ($this->jornada_inicio ?? '08:00'), 0, 5),
            'jornada_fin' => substr((string) ($this->jornada_fin ?? '18:00'), 0, 5),
            'ayuda_disponible' => app(AyudaService::class)->estaDisponible($this->resource),
            'pausado_hasta' => $this->pausado_hasta?->toDateString(),
        ];
    }
}
