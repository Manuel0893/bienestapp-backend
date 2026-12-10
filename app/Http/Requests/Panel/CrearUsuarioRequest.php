<?php

namespace App\Http\Requests\Panel;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos para crear una cuenta del panel. Solo administradores (la ruta ya lo exige; aquí se repite).
 */
class CrearUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->esAdministrador() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'rol' => ['required', Rule::enum(RolUsuario::class)],
            // Los datos de la ficha solo se piden si la cuenta es de profesional.
            'titulo' => ['nullable', 'string', 'max:120'],
            'registro_sis' => ['required_if:rol,profesional', 'nullable', 'string', 'max:60'],
            'limite_casos' => ['nullable', 'integer', 'between:1,50'],
            'es_supervisor' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Indica el nombre.',
            'email.required' => 'Indica el correo.',
            'email.email' => 'El correo no es válido.',
            'email.unique' => 'Ya existe una cuenta con ese correo.',
            'rol.required' => 'Elige un rol.',
            'registro_sis.required_if' => 'Indica el registro de la Superintendencia de Salud.',
        ];
    }
}
