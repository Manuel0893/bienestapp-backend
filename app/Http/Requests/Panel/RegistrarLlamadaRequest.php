<?php

namespace App\Http\Requests\Panel;

use App\Enums\DestinatarioLlamada;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Constancia de una llamada en un caso rojo. Solo el profesional asignado (CasoPolicy::registrarLlamada).
 */
class RegistrarLlamadaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('registrarLlamada', $this->route('caso')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'destinatario' => ['required', Rule::enum(DestinatarioLlamada::class)],
            // Qué se habló, con quién (nombre del operador, folio, etc.). Obligatorio: es la constancia.
            'detalle' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destinatario.required' => 'Indica a quién se llamó.',
            'detalle.required' => 'Describe la llamada: con quién se habló y qué se acordó.',
            'detalle.min' => 'Describe la llamada con un poco más de detalle.',
        ];
    }
}
