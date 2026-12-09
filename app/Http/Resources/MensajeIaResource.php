<?php

namespace App\Http\Resources;

use App\Models\MensajeIa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mensaje del chat de apoyo, tal como lo ve la persona.
 *
 * @mixin MensajeIa
 */
class MensajeIaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rol' => $this->rol->value,
            // `contenido` está en $hidden: se entrega solo aquí, descifrado.
            'texto' => $this->contenido,
            'creado_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
