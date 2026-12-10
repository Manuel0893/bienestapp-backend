<?php

namespace App\Http\Resources;

use App\Models\Caso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación de un caso para el panel. El usuario de la app se identifica solo por
 * su alias: nunca se expone `codigo_interno`, teléfono, nombre ni RUT.
 *
 * Requiere cargar `appUser.comuna` (y opcionalmente `profesional` y `motivos`).
 *
 * @mixin Caso
 */
class CasoResource extends JsonResource
{
    /**
     * Convierte el caso en el arreglo que recibe el frontend.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $usuario = $request->user('web');

        return [
            'id' => $this->id,
            'nivel' => $this->nivel->value,
            'nivel_etiqueta' => $this->nivel->etiqueta(),
            'estado' => $this->estado->value,
            'estado_etiqueta' => $this->estado->etiqueta(),
            'alias' => $this->appUser->alias,
            'comuna' => $this->appUser->comuna?->nombre,
            // La persona eliminó su cuenta: el caso se conserva pero ya no se puede contactar ni consultar su identidad.
            'cuenta_eliminada' => $this->appUser->trashed(),
            // whenLoaded omite la clave si la relación no se cargó, y evita consultas extra.
            'profesional' => $this->whenLoaded('profesional', fn () => $this->profesional?->name),
            'motivos' => $this->whenLoaded('motivos', fn () => $this->motivos->pluck('nombre')->all()),
            'creado_at' => $this->created_at->toIso8601String(),
            'cerrado_at' => $this->cerrado_at?->toIso8601String(),
            // Permisos ya calculados con la política, para que el frontend muestre u oculte botones.
            'puede_tomar' => $usuario->can('tomar', $this->resource),
            'puede_gestionar' => $usuario->can('update', $this->resource),
            'puede_iniciar_seguimiento' => $usuario->can('iniciarSeguimiento', $this->resource),
            'puede_registrar_llamada' => $usuario->can('registrarLlamada', $this->resource),
            'puede_habilitar_ayuda' => $usuario->can('habilitarAyuda', $this->resource),
            'puede_reabrir' => $usuario->can('reabrir', $this->resource),
            'puede_reasignar' => $usuario->can('reasignar', $this->resource),
        ];
    }
}
