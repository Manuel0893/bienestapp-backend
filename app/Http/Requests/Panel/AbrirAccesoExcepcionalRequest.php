<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Motivo para abrir el acceso excepcional a casos. Solo administradores.
 */
class AbrirAccesoExcepcionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->esAdministrador() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:20', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Indica el motivo del acceso.',
            'motivo.min' => 'Explica el motivo con más detalle (mínimo 20 caracteres).',
        ];
    }
}
