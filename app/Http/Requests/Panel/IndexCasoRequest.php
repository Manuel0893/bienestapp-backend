<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\Caso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de la bandeja de casos (query string: ?nivel=rojo&estado=nuevo&asignacion=mios).
 */
class IndexCasoRequest extends FormRequest
{
    /**
     * Solo los profesionales pueden abrir la bandeja (ver CasoPolicy::viewAny).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Caso::class) ?? false;
    }

    /**
     * Reglas de validación. Rule::enum acepta solo los valores del enum de PHP.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nivel' => ['nullable', Rule::enum(NivelCaso::class)],
            'estado' => ['nullable', Rule::enum(EstadoCaso::class)],
            'asignacion' => ['nullable', Rule::in(['mios', 'sin_asignar'])],
        ];
    }
}
