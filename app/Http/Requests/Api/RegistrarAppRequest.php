<?php

namespace App\Http\Requests\Api;

use App\Enums\RangoEdad;
use App\Models\Cargo;
use App\Models\Organizacion;
use App\Rules\RutChileno;
use App\Services\JornadaLaboral;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos del registro: correo verificado con código, datos personales obligatorios (nombre, RUT, teléfono),
 * perfil seudónimo y consentimientos.
 * No valida si el teléfono ya existe (eso revelaría quién tiene cuenta): lo decide el servicio.
 */
class RegistrarAppRequest extends FormRequest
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
            'correo' => ['required', 'string', 'email:rfc', 'max:150'],
            'telefono' => ['required', 'string', 'regex:/^\+?[\d\s-]{8,20}$/'],
            'codigo' => ['required', 'string', 'digits:'.config('otp.longitud')],
            // Datos personales obligatorios: evitan fichas vacías y permiten el protocolo de emergencia.
            // `new RutChileno` crea la regla propia (en TS sería pasar una función validadora).
            'nombre_completo' => ['required', 'string', 'min:3', 'max:150'],
            'rut' => ['required', 'string', 'max:12', new RutChileno],
            'alias' => ['required', 'string', 'max:50'],
            'comuna_id' => ['required', 'integer', 'exists:comunas,id'],
            'rubro_id' => ['nullable', 'integer', 'exists:rubros,id'],
            // Organización: se une con el código de invitación que entrega la empresa o escuela. El cargo debe ser del tipo de esa organización.
            'codigo_organizacion' => ['nullable', 'string', 'max:20'],
            'cargo_id' => ['nullable', 'integer', 'exists:cargos,id'],
            'rango_edad' => ['required', Rule::enum(RangoEdad::class)],
            'hora_checkin' => ['nullable', 'date_format:H:i'],
            // Jornada laboral: el seguimiento solo cubre lo que ocurre dentro de ella (ISO: 1 = lunes ... 7 = domingo).
            'jornada_dias' => ['nullable', 'array', 'min:1'],
            'jornada_dias.*' => ['integer', 'between:1,7', 'distinct'],
            'jornada_inicio' => ['nullable', 'date_format:H:i'],
            'jornada_fin' => ['nullable', 'date_format:H:i'],
            'consentimientos' => ['nullable', 'array'],
            'consentimientos.*' => ['string', 'distinct', 'exists:tipos_consentimiento,codigo'],
            // Aceptación de la política de privacidad: debe ser la versión vigente.
            'politica_version' => ['required', 'string', Rule::in([config('privacidad.version')])],
            'dispositivo_id' => ['required', 'string', 'max:100'],
            'dispositivo_nombre' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'politica_version.required' => 'Debes aceptar la política de privacidad para crear tu cuenta.',
            'politica_version.in' => 'La política de privacidad cambió. Vuelve a leerla y acéptala para continuar.',
        ];
    }

    /**
     * El código debe ser de una organización activa y el cargo, de su mismo tipo. Un cargo sin organización no se acepta.
     */
    private function validarOrganizacionYCargo(Validator $validator): void
    {
        $codigo = $this->input('codigo_organizacion');
        $cargoId = $this->input('cargo_id');
        $organizacion = filled($codigo) ? Organizacion::activaPorCodigo((string) $codigo) : null;

        if (filled($codigo) && $organizacion === null) {
            $validator->errors()->add('codigo_organizacion', 'No encontramos ese código. Revísalo o pídelo a tu organización.');

            return;
        }

        if (filled($cargoId)) {
            $cargo = Cargo::query()->find((int) $cargoId);

            if ($organizacion === null || $cargo === null || $cargo->tipo_organizacion !== $organizacion->tipo) {
                $validator->errors()->add('cargo_id', 'Elige un cargo de la lista de tu organización.');
            }
        }
    }

    /**
     * La jornada debe durar al menos una hora y la hora del check-in debe caer dentro de ella.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validarOrganizacionYCargo($validator);

                $errores = JornadaLaboral::errores(
                    $this->input('jornada_dias') ?? JornadaLaboral::DIAS_POR_DEFECTO,
                    $this->input('jornada_inicio') ?? JornadaLaboral::INICIO_POR_DEFECTO,
                    $this->input('jornada_fin') ?? JornadaLaboral::FIN_POR_DEFECTO,
                    $this->input('hora_checkin'),
                );

                foreach ($errores as $campo => $mensaje) {
                    $validator->errors()->add($campo, $mensaje);
                }
            },
        ];
    }
}
