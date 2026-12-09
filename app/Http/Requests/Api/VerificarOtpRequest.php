<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Correo, código recibido y datos del dispositivo desde el que se inicia sesión.
 */
class VerificarOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'correo' => ['required', 'string', 'email:rfc', 'max:150'],
            'codigo' => ['required', 'string', 'digits:'.config('otp.longitud')],
            // Identificador estable del dispositivo (lo genera la app); se guarda hasheado.
            'dispositivo_id' => ['required', 'string', 'max:100'],
            'dispositivo_nombre' => ['required', 'string', 'max:100'],
        ];
    }
}
