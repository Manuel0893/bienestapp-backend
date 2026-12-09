<?php

namespace App\Http\Resources;

use App\Enums\NivelOrientacion;
use App\Models\OrientacionIa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Orientación de la IA para el profesional asignado (resumen cifrado en base de datos).
 *
 * @mixin OrientacionIa
 */
class OrientacionIaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $nivelDelCaso = NivelOrientacion::desdeCaso($this->caso->nivel);

        return [
            'id' => $this->id,
            'nivel_sugerido' => $this->nivel_sugerido->value,
            'nivel_sugerido_etiqueta' => $this->nivel_sugerido->etiqueta(),
            // La IA sugiere un nivel más grave que el del caso: el profesional decide si reclasifica.
            'sugiere_subir' => $this->nivel_sugerido->peso() > $nivelDelCaso->peso(),
            'resumen' => $this->resumen,
            'senales' => $this->senales,
            'estado_revision' => $this->estado_revision->value,
            'estado_revision_etiqueta' => $this->estado_revision->etiqueta(),
            'revisada_por' => $this->revisadaPor?->name,
            'revisada_at' => $this->revisada_at?->toIso8601String(),
            'check_in_estado' => $this->checkIn?->estado->value,
            'creado_at' => $this->created_at->toIso8601String(),
        ];
    }
}
