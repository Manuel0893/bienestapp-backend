<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoRevisionOrientacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Revisión de una orientación de la IA: el profesional la confirma o la descarta.
 */
class RevisarOrientacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('revisar', $this->route('orientacion')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([
                EstadoRevisionOrientacion::Confirmada->value,
                EstadoRevisionOrientacion::Descartada->value,
            ])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['decision.required' => 'Indica si confirmas o descartas la orientación.'];
    }
}
