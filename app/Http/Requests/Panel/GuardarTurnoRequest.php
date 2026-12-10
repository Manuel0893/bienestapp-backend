<?php

namespace App\Http\Requests\Panel;

use App\Enums\RolTurno;
use App\Models\Turno;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos para crear o editar un turno. La autorización la decide TurnoPolicy:
 * al editar usa el turno de la ruta; al crear, `create`.
 */
class GuardarTurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Turno|null $turno */
        $turno = $this->route('turno');

        return $turno !== null
            ? $this->user('web')->can('update', $turno)
            : $this->user('web')->can('create', Turno::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'inicio' => ['required', 'date'],
            'fin' => ['required', 'date', 'after:inicio', 'after:now'],
            'profesionales' => ['required', 'array', 'min:1'],
            // `*` valida cada elemento del arreglo; `distinct` impide repetir al mismo profesional.
            'profesionales.*.profesional_id' => ['required', 'integer', 'distinct', 'exists:profesionales,id'],
            'profesionales.*.rol' => ['required', Rule::enum(RolTurno::class)],
        ];
    }

    /**
     * Cada turno necesita al menos un titular.
     */
    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hayTitular = $this->collect('profesionales')
                    ->contains(fn ($p): bool => ($p['rol'] ?? null) === RolTurno::Titular->value);

                if (! $hayTitular) {
                    $validator->errors()->add('profesionales', 'El turno necesita al menos un titular.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fin.after' => 'El fin debe ser posterior al inicio.',
            'profesionales.required' => 'Asigna al menos un profesional.',
            'profesionales.*.profesional_id.distinct' => 'Un profesional no puede repetirse en el mismo turno.',
        ];
    }
}
