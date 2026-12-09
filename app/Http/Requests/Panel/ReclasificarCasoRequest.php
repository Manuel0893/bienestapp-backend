<?php

namespace App\Http\Requests\Panel;

use App\Enums\NivelCaso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambiar el nivel (amarillo o rojo) de un caso. Solo su profesional asignado.
 */
class ReclasificarCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('caso')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nivel' => ['required', Rule::enum(NivelCaso::class)],
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
