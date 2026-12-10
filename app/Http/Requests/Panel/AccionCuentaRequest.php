<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Acciones sobre una cuenta que llevan un motivo opcional (desactivar, reactivar, restablecer 2FA).
 */
class AccionCuentaRequest extends FormRequest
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
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
