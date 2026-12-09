<?php

namespace App\Http\Requests\Panel;

use App\Models\Caso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Consultar las métricas del piloto. Solo supervisores (CasoPolicy::verEquipo): son cifras agregadas del equipo.
 */
class MetricasPilotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verEquipo', Caso::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'invitados' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
