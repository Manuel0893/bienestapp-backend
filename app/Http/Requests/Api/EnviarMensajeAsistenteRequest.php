<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Mensaje que la persona le escribe al asistente.
 */
class EnviarMensajeAsistenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mensaje' => ['required', 'string', 'max:'.config('asistente.chat.maximo_caracteres')],
        ];
    }
}
