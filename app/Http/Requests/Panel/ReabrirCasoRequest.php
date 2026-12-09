<?php

namespace App\Http\Requests\Panel;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reabrir un caso cerrado. Solo supervisores (CasoPolicy::reabrir).
 */
class ReabrirCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reabrir', $this->route('caso')) ?? false;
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
