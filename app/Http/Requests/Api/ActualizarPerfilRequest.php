<?php

namespace App\Http\Requests\Api;

use App\Enums\RangoEdad;
use App\Services\JornadaLaboral;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cambios parciales al perfil seudónimo (`sometimes`: solo se valida lo que llega).
 */
class ActualizarPerfilRequest extends FormRequest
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
            'alias' => ['sometimes', 'required', 'string', 'max:50'],
            'comuna_id' => ['sometimes', 'required', 'integer', 'exists:comunas,id'],
            'rubro_id' => ['sometimes', 'nullable', 'integer', 'exists:rubros,id'],
            'rango_edad' => ['sometimes', 'required', Rule::enum(RangoEdad::class)],
            'hora_checkin' => ['sometimes', 'required', 'date_format:H:i'],
            'jornada_dias' => ['sometimes', 'array', 'min:1'],
            'jornada_dias.*' => ['integer', 'between:1,7', 'distinct'],
            'jornada_inicio' => ['sometimes', 'required', 'date_format:H:i'],
            'jornada_fin' => ['sometimes', 'required', 'date_format:H:i'],
            // Pausar la app hasta una fecha futura; null la reanuda.
            'pausado_hasta' => ['sometimes', 'nullable', 'date', 'after:today'],
        ];
    }

    /**
     * Si cambia la jornada o la hora del check-in, se valida la combinación final (lo enviado más lo ya guardado):
     * la jornada debe durar al menos una hora y la hora del check-in debe caer dentro de ella.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()
                    || ! $this->hasAny(['jornada_dias', 'jornada_inicio', 'jornada_fin', 'hora_checkin'])) {
                    return;
                }

                $actual = JornadaLaboral::de($this->user('app'));
                $hora = $this->input('hora_checkin') ?? substr((string) $this->user('app')->hora_checkin, 0, 5);

                $errores = JornadaLaboral::errores(
                    $this->input('jornada_dias') ?? $actual->dias,
                    $this->input('jornada_inicio') ?? $actual->inicio,
                    $this->input('jornada_fin') ?? $actual->fin,
                    $hora,
                );

                foreach ($errores as $campo => $mensaje) {
                    $validator->errors()->add($campo, $mensaje);
                }
            },
        ];
    }
}
