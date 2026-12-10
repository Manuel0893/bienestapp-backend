<?php

namespace App\Console\Commands;

use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Crea la primera cuenta de administración (el registro público está cerrado).
 *
 * Solo funciona mientras no exista ningún administrador: las siguientes cuentas las crea un
 * administrador desde el panel. La cuenta nace con una contraseña aleatoria que nadie conoce y se
 * envía un enlace al correo para que la persona elija la suya. El administrador no tiene ficha
 * profesional, así que no ve casos ni datos clínicos.
 */
class CrearAdministrador extends Command
{
    /**
     * @var string
     */
    protected $signature = 'panel:crear-administrador
        {email : Correo de la persona}
        {nombre : Nombre completo}';

    /**
     * @var string
     */
    protected $description = 'Crea la primera cuenta de administración y le envía el enlace para elegir su contraseña';

    public function handle(): int
    {
        $correo = Str::lower(trim((string) $this->argument('email')));

        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        if (User::query()->where('rol', RolUsuario::Administrador)->exists()) {
            $this->error('Ya existe un administrador. Las demás cuentas se crean desde el panel.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $correo)->exists()) {
            $this->error("Ya existe una cuenta con {$correo}.");

            return self::FAILURE;
        }

        // `forceFill` salta la protección de asignación masiva (`$fillable`): `rol` no es asignable a propósito.
        $usuario = new User;
        $usuario->forceFill([
            'name' => trim((string) $this->argument('nombre')),
            'email' => $correo,
            'password' => Str::password(40),
            'rol' => RolUsuario::Administrador,
        ])->save();

        $estado = Password::sendResetLink(['email' => $correo]);

        $this->info("Administrador/a creado/a: {$correo}.");
        $this->line($estado === Password::RESET_LINK_SENT
            ? 'Se envió el enlace para elegir la contraseña. Al entrar deberá activar la verificación en dos pasos.'
            : 'No se pudo enviar el correo ('.$estado.'). Revisa `php artisan correo:probar` y usa «¿Olvidaste tu contraseña?».');

        return self::SUCCESS;
    }
}
