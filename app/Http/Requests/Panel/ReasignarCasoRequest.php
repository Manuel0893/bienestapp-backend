<?php

namespace App\Http\Requests\Panel;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pasar un caso a otro profesional. Solo supervisores (CasoPolicy::reasignar).
 * `profesional_id` es el id del User del profesional (el mismo de `casos.asignado_a`).
 */
class ReasignarCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reasignar', $this->route('caso')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'profesional_id' => ['required', 'integer', 'exists:profesionales,user_id'],
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
