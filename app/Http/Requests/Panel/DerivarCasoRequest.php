<?php

namespace App\Http\Requests\Panel;

use App\Models\Caso;
use App\Services\DerivacionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Derivar un caso a un destino (Mutual, red pública o línea de ayuda).
 * Solo su profesional asignado, y solo a destinos que DerivacionService sugiere para ese caso.
 */
class DerivarCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('caso')) ?? false;
    }

    /**
     * `Rule::in` acepta solo los ids de los destinos sugeridos para la comuna del usuario.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Caso $caso */
        $caso = $this->route('caso');

        $permitidos = app(DerivacionService::class)
            ->destinosSugeridos($caso)
            ->pluck('id')
            ->all();

        return [
            'destino_id' => ['required', 'integer', Rule::in($permitidos)],
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destino_id.required' => 'Elige un destino de derivación.',
            'destino_id.in' => 'Ese destino no está disponible para este caso.',
        ];
    }
}
