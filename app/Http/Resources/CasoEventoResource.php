<?php

namespace App\Http\Resources;

use App\Models\CasoEvento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una entrada de la línea de tiempo de un caso. Requiere cargar `user` y `destino`.
 *
 * @mixin CasoEvento
 */
class CasoEventoResource extends JsonResource
{
    /**
     * Convierte el evento en el arreglo que recibe el frontend.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'tipo_etiqueta' => $this->tipo->etiqueta(),
            'detalle' => $this->detalle,
            // `user_id` nulo significa que el evento lo generó el sistema (triaje automático).
            'autor' => $this->user_id === null ? 'Sistema' : $this->user->name,
            'destino' => $this->destino?->nombre,
            'creado_at' => $this->created_at->toIso8601String(),
        ];
    }
}
