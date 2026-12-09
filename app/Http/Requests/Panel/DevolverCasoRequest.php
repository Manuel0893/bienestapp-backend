<?php

namespace App\Http\Requests\Panel;

use App\Models\Caso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Devolver un caso a la bandeja. Solo su profesional asignado (CasoPolicy::update).
 */
class DevolverCasoRequest extends FormRequest
{
    /**
     * `$this->route('caso')` es el Caso que Laravel ya cargó desde la URL.
     */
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
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
