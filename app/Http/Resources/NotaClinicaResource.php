<?php

namespace App\Http\Resources;

use App\Models\NotaClinica;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Nota clínica de un caso. `contenido` está en `$hidden` del modelo, pero aquí se incluye a
 * propósito: el controlador solo entrega notas al profesional asignado. Requiere cargar `user`.
 *
 * @mixin NotaClinica
 */
class NotaClinicaResource extends JsonResource
{
    /**
     * Convierte la nota en el arreglo que recibe el frontend.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contenido' => $this->contenido,
            'autor' => $this->user?->name,
            'creado_at' => $this->created_at->toIso8601String(),
        ];
    }
}
