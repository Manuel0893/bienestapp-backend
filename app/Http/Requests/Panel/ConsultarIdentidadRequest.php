<?php

namespace App\Http\Requests\Panel;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Consultar la identidad real de una persona en una emergencia. Exige un motivo,
 * que queda en la línea de tiempo del caso como registro de auditoría.
 */
class ConsultarIdentidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verIdentidadEmergencia', $this->route('caso')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Indica el motivo de la consulta.',
            'motivo.min' => 'Describe el motivo con al menos 10 caracteres.',
        ];
    }
}
