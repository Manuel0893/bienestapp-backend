<?php

namespace App\Http\Requests\Panel;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Habilitar el botón de ayuda de la persona fuera de su jornada. Solo el profesional asignado
 * (CasoPolicy::habilitarAyuda), por una de las duraciones de `seguimiento.ayuda_horas_habilitacion`.
 */
class HabilitarAyudaCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('habilitarAyuda', $this->route('caso')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'horas' => ['required', 'integer', Rule::in(config('seguimiento.ayuda_horas_habilitacion'))],
        ];
    }
}
