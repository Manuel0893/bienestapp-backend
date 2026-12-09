<?php

namespace App\Http\Resources;

use App\Models\LlamadaCaso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Llamada de un caso rojo. Solo se entrega al profesional asignado (el texto es sensible).
 *
 * @mixin LlamadaCaso
 */
class LlamadaCasoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'destinatario' => $this->destinatario->value,
            'destinatario_etiqueta' => $this->destinatario->etiqueta(),
            'telefono' => $this->destinatario->telefono(),
            'detalle' => $this->detalle,
            'autor' => $this->user?->name,
            'creado_at' => $this->created_at->toIso8601String(),
        ];
    }
}
