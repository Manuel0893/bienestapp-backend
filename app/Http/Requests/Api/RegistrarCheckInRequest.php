<?php

namespace App\Http\Requests\Api;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Respuesta del check-in diario. "Omitido" y "cansado" no se aceptan (ver `EstadoCheckIn::ofrecidos`).
 * El motivo es obligatorio cuando el estado no es «bien» y no se acepta cuando sí lo es.
 * Con el motivo «otro» la nota (la explicación) también es obligatoria.
 */
class RegistrarCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Verdadero si el estado enviado es uno de los que piden motivo.
     */
    private function estadoPideMotivo(): bool
    {
        $estado = EstadoCheckIn::tryFrom((string) $this->input('estado'));

        return $estado !== null && in_array($estado, MotivoCheckIn::estadosQueLoPiden(), true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nota.required' => 'Cuéntanos cuál es el motivo.',
            'nota.min' => 'Cuéntanos un poco más sobre el motivo.',
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // `only` limita el enum a los valores que se ofrecen, como `Extract<EstadoCheckIn, 'bien' | ...>` en TypeScript.
            // Quedan fuera «omitido» (lo registra el sistema) y «cansado» (retirado de la app).
            'estado' => ['required', Rule::enum(EstadoCheckIn::class)->only(EstadoCheckIn::ofrecidos())],
            // `Rule::requiredIf` y `Rule::prohibitedIf` reciben una función que decide si la regla aplica,
            // como un `if` dentro de un validador de Zod en TypeScript.
            'motivo' => [
                Rule::requiredIf(fn (): bool => $this->estadoPideMotivo()),
                Rule::prohibitedIf(fn (): bool => $this->input('estado') === EstadoCheckIn::Bien->value),
                'nullable',
                Rule::enum(MotivoCheckIn::class),
            ],
            // Subopción que especifica el motivo: opcional, y debe pertenecer al motivo elegido.
            'submotivo' => [
                'nullable',
                'string',
                Rule::in(array_keys(MotivoCheckIn::tryFrom((string) $this->input('motivo'))?->subopciones() ?? [])),
            ],
            // La nota es la descripción del motivo: opcional, salvo con «otro», que obliga a explicar cuál es.
            'nota' => [
                Rule::requiredIf(fn (): bool => $this->input('motivo') === MotivoCheckIn::Otro->value),
                'nullable',
                'string',
                'max:500',
                Rule::when($this->input('motivo') === MotivoCheckIn::Otro->value, ['min:3']),
            ],
        ];
    }
}
