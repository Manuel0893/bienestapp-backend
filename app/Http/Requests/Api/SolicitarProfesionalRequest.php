<?php

namespace App\Http\Requests\Api;

use App\Enums\ModalidadAtencion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La persona pide hablar con un profesional, en línea o de forma presencial.
 */
class SolicitarProfesionalRequest extends FormRequest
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
            'modalidad' => ['required', Rule::enum(ModalidadAtencion::class)],
        ];
    }
}
