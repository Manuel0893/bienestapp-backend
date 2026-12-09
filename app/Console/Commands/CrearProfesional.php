<?php

namespace App\Console\Commands;

use App\Models\Profesional;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Crea la cuenta de un profesional del panel (el registro público está cerrado).
 *
 * La cuenta nace con una contraseña aleatoria que nadie conoce y se envía un enlace al correo para
 * que la persona elija la suya. Usar ese enlace también verifica el correo. La ficha queda validada
 * al crearla, salvo que se pida `--sin-validar` (entonces no verá casos hasta que se valide).
 */
class CrearProfesional extends Command
{
    /**
     * @var string
     */
    protected $signature = 'panel:crear-profesional
        {email : Correo de la persona}
        {nombre : Nombre completo}
        {--registro-sis= : Registro de la Superintendencia de Salud (obligatorio salvo con --sin-validar)}
        {--titulo=Psicólogo/a : Título profesional}
        {--cupo=10 : Máximo de casos abiertos a la vez}
        {--supervisor : Puede ver al equipo, reasignar casos y planificar la guardia}
        {--sin-validar : Crea la ficha sin validar (no verá casos hasta validarla)}';

    /**
     * @var string
     */
    protected $description = 'Crea una cuenta de profesional del panel y le envía el enlace para elegir su contraseña';

    public function handle(): int
    {
        $correo = Str::lower(trim((string) $this->argument('email')));
        $validar = ! $this->option('sin-validar');

        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $correo)->exists()) {
            $this->error("Ya existe una cuenta con {$correo}.");

            return self::FAILURE;
        }

        if ($validar && blank($this->option('registro-sis'))) {
            $this->error('Falta --registro-sis. Usa --sin-validar si aún no se comprueba el título.');

            return self::FAILURE;
        }

        // Todo o nada: si falla la ficha, no queda una cuenta huérfana.
        DB::transaction(function () use ($correo, $validar): void {
            $usuario = new User;
            $usuario->forceFill([
                'name' => trim((string) $this->argument('nombre')),
                'email' => $correo,
                'password' => Str::password(40),
            ])->save();

            Profesional::query()->create([
                'user_id' => $usuario->id,
                'titulo' => $this->option('titulo'),
                'registro_sis' => $this->option('registro-sis') ?: 'PENDIENTE',
                'limite_casos' => (int) $this->option('cupo'),
                'es_supervisor' => (bool) $this->option('supervisor'),
                'validado_at' => $validar ? now() : null,
            ]);
        });

        $estado = Password::sendResetLink(['email' => $correo]);

        $this->info("Cuenta creada para {$correo}".($this->option('supervisor') ? ' (supervisor/a)' : '').'.');
        $this->line($validar ? 'Ficha validada.' : 'Ficha SIN validar: no verá casos hasta que se valide.');
        $this->line($estado === Password::RESET_LINK_SENT
            ? 'Se envió el enlace para elegir la contraseña.'
            : 'No se pudo enviar el correo ('.$estado.'). Revisa `php artisan correo:probar` y vuelve a enviarlo desde «¿Olvidaste tu contraseña?».');

        return self::SUCCESS;
    }
}
