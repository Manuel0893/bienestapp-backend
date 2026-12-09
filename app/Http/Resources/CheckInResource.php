<?php

namespace App\Http\Resources;

use App\Models\CheckIn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un check-in del propio usuario. No revela nada del triaje.
 *
 * @mixin CheckIn
 */
class CheckInResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'estado' => $this->estado->value,
            'etiqueta' => $this->estado->etiqueta(),
            'motivo' => $this->motivo?->value,
            'motivo_etiqueta' => $this->motivo?->etiqueta(),
            'submotivo_etiqueta' => $this->submotivo ? ($this->motivo?->subopciones()[$this->submotivo] ?? null) : null,
            'nota' => $this->nota,
            'registrado_at' => $this->registrado_at->toIso8601String(),
        ];
    }
}
