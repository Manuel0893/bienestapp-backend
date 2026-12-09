<?php

namespace App\Http\Requests\Panel;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Iniciar el seguimiento de un caso. Solo su profesional asignado, con el caso
 * en contacto o derivado (CasoPolicy::iniciarSeguimiento).
 */
class SeguimientoCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('iniciarSeguimiento', $this->route('caso')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
