<?php

namespace App\Services;

use App\Enums\AccionCuenta;
use App\Enums\RolUsuario;
use App\Models\AuditoriaCuenta;
use App\Models\Profesional;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Administración de las cuentas del panel. Cada acción deja su registro en `auditoria_cuentas`
 * dentro de la misma transacción: si falla una cosa, no queda la otra.
 *
 * Las reglas que protegen al sistema (no quedarse sin administradores, no desactivarse a uno mismo)
 * viven aquí y se lanzan como `DomainException`, que el controlador muestra como error.
 */
class CuentaService
{
    /**
     * Crea una cuenta y envía el enlace para que la persona elija su contraseña.
     *
     * @param  array<string, mixed>  $datos  Ya validados por CrearUsuarioRequest (nombre, email, rol y, si es profesional, titulo, registro_sis, limite_casos, es_supervisor).
     */
    public function crear(User $actor, array $datos): User
    {
        $rol = RolUsuario::from($datos['rol']);

        $usuario = DB::transaction(function () use ($actor, $datos, $rol): User {
            $usuario = new User;
            // `forceFill` salta la protección de asignación masiva: `rol` no está en `$fillable` a propósito.
            $usuario->forceFill([
                'name' => trim($datos['nombre']),
                'email' => Str::lower(trim($datos['email'])),
                'password' => Str::password(40),
                'rol' => $rol,
            ])->save();

            if ($rol === RolUsuario::Profesional) {
                Profesional::query()->create([
                    'user_id' => $usuario->id,
                    'titulo' => $datos['titulo'] ?? 'Psicólogo/a',
                    'registro_sis' => $datos['registro_sis'] ?? 'PENDIENTE',
                    'limite_casos' => $datos['limite_casos'] ?? 10,
                    'es_supervisor' => (bool) ($datos['es_supervisor'] ?? false),
                    'validado_at' => now(),
                ]);
            }

            $this->registrar($actor, $usuario, AccionCuenta::Creada, $rol->etiqueta());

            return $usuario;
        });

        Password::sendResetLink(['email' => $usuario->email]);

        return $usuario;
    }

    public function desactivar(User $actor, User $objetivo, ?string $motivo): void
    {
        if ($actor->is($objetivo)) {
            throw new DomainException('No puedes desactivar tu propia cuenta.');
        }

        if ($objetivo->esAdministrador() && ! $this->quedaOtroAdministradorActivo($objetivo)) {
            throw new DomainException('Es el único administrador activo: el sistema no puede quedarse sin uno.');
        }

        if (! $objetivo->estaActiva()) {
            return;
        }

        DB::transaction(function () use ($actor, $objetivo, $motivo): void {
            $objetivo->forceFill(['desactivado_at' => now()])->save();
            $this->registrar($actor, $objetivo, AccionCuenta::Desactivada, $motivo);
        });
    }

    public function reactivar(User $actor, User $objetivo, ?string $motivo): void
    {
        if ($objetivo->estaActiva()) {
            return;
        }

        DB::transaction(function () use ($actor, $objetivo, $motivo): void {
            $objetivo->forceFill(['desactivado_at' => null])->save();
            $this->registrar($actor, $objetivo, AccionCuenta::Reactivada, $motivo);
        });
    }

    /**
     * Otorga o retira el rol de supervisor. Solo existe en cuentas con ficha profesional.
     */
    public function cambiarSupervisor(User $actor, User $objetivo, bool $esSupervisor): void
    {
        $ficha = Profesional::query()->where('user_id', $objetivo->id)->first();

        if ($ficha === null) {
            throw new DomainException('Esta cuenta no tiene ficha profesional: solo un profesional puede ser supervisor.');
        }

        if ($ficha->es_supervisor === $esSupervisor) {
            return;
        }

        DB::transaction(function () use ($actor, $objetivo, $ficha, $esSupervisor): void {
            $ficha->forceFill(['es_supervisor' => $esSupervisor])->save();
            $this->registrar(
                $actor,
                $objetivo,
                $esSupervisor ? AccionCuenta::SupervisorOtorgado : AccionCuenta::SupervisorRetirado,
            );
        });
    }

    /**
     * Borra el segundo factor de una cuenta (p. ej. se perdió el teléfono). En su próximo ingreso,
     * si su rol lo exige, tendrá que configurarlo de nuevo.
     */
    public function restablecerDosFactores(User $actor, User $objetivo, ?string $motivo): void
    {
        DB::transaction(function () use ($actor, $objetivo, $motivo): void {
            $objetivo->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
            $this->registrar($actor, $objetivo, AccionCuenta::DosFactoresRestablecidos, $motivo);
        });
    }

    public function reenviarInvitacion(User $actor, User $objetivo): void
    {
        Password::sendResetLink(['email' => $objetivo->email]);
        $this->registrar($actor, $objetivo, AccionCuenta::InvitacionReenviada);
    }

    private function quedaOtroAdministradorActivo(User $excluido): bool
    {
        return User::query()
            ->where('rol', RolUsuario::Administrador)
            ->whereNull('desactivado_at')
            ->whereKeyNot($excluido->id)
            ->exists();
    }

    private function registrar(User $actor, User $objetivo, AccionCuenta $accion, ?string $detalle = null): void
    {
        AuditoriaCuenta::query()->create([
            'actor_id' => $actor->id,
            'objetivo_id' => $objetivo->id,
            'accion' => $accion,
            'detalle' => filled($detalle) ? $detalle : null,
        ]);
    }
}
