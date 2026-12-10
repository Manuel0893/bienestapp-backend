<?php

namespace App\Models;

use App\Enums\RolUsuario;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property RolUsuario $rol
 * @property Carbon|null $desactivado_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Ficha profesional (solo existe si este usuario atiende casos).
     *
     * Solo cuenta la ficha **validada** (`validado_at` con fecha): una cuenta cuyo título o registro
     * aún no fue comprobado se comporta como si no tuviera ficha y no ve casos, turnos ni métricas.
     * Todas las políticas leen `$user->profesional`, así que este filtro protege todo el panel.
     *
     * @return HasOne<Profesional, $this>
     */
    public function profesional(): HasOne
    {
        return $this->hasOne(Profesional::class, 'user_id')
            ->whereNotNull('validado_at');
    }

    public function esAdministrador(): bool
    {
        return $this->rol === RolUsuario::Administrador;
    }

    // Una cuenta suspendida no puede iniciar sesión (ver FortifyServiceProvider y EnsureCuentaActiva).
    public function estaActiva(): bool
    {
        return $this->desactivado_at === null;
    }

    /**
     * Administradores y supervisores deben tener el 2FA confirmado para usar el panel.
     */
    public function requiereDosFactores(): bool
    {
        return $this->esAdministrador() || $this->profesional?->es_supervisor === true;
    }

    // Ficha profesional sin el filtro de validación (la usa la administración para listar cuentas).
    /** @return HasOne<Profesional, $this> */
    public function fichaProfesional(): HasOne
    {
        return $this->hasOne(Profesional::class, 'user_id');
    }

    /**
     * Un administrador con un acceso excepcional vigente puede VER casos (solo lectura).
     */
    public function tieneAccesoExcepcional(): bool
    {
        return $this->esAdministrador()
            && AccesoExcepcional::query()->vigentes()->where('user_id', $this->id)->exists();
    }

    /** @return HasMany<Caso, $this> */
    public function casosAsignados(): HasMany
    {
        return $this->hasMany(Caso::class, 'asignado_a');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'rol' => RolUsuario::class,
            'desactivado_at' => 'datetime',
        ];
    }
}
