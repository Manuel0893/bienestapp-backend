<?php

namespace App\Services;

use App\Models\AppUser;
use App\Models\Identidad;
use App\Models\OtpCodigo;
use Illuminate\Support\Facades\DB;

/**
 * Eliminación de cuenta con borrado lógico: los datos de la persona quedan ocultos (`eliminado_at`),
 * no borrados, y la cuenta deja de servir para entrar o consultar su identidad.
 *
 * Qué se oculta: el perfil (`app_users`) y la identidad.
 * Qué se conserva a propósito: casos, notas clínicas, check-ins y consentimientos (registro clínico y
 * auditoría), que siguen ligados al perfil oculto.
 *
 * Como una eliminación no se puede deshacer desde la app, se confirma con un código enviado al correo.
 */
class EliminacionCuentaService
{
    public function __construct(private OtpService $otp) {}

    /**
     * Envía el código de confirmación al correo de la persona. No hace nada si no tiene identidad.
     */
    public function solicitarCodigo(AppUser $appUser): void
    {
        $identidad = $this->identidadDe($appUser);

        if ($identidad !== null && $identidad->correo !== null) {
            $this->otp->solicitar($identidad->correo);
        }
    }

    /**
     * Elimina la cuenta si el código es correcto.
     *
     * @return bool false si el código no sirve (no se toca nada).
     */
    public function eliminar(AppUser $appUser, string $codigo): bool
    {
        return DB::transaction(function () use ($appUser, $codigo): bool {
            $identidad = $this->identidadDe($appUser);

            if ($identidad === null || $identidad->correo === null || ! $this->otp->consumirCodigo($identidad->correo, $codigo)) {
                return false;
            }

            // Sin token no se puede entrar a la API (Sanctum además ya no encuentra al AppUser oculto).
            $appUser->tokens()->delete();

            // Ya no se puede usar la identidad: se revocan los consentimientos vigentes.
            $appUser->consentimientos()->activos()->update(['revocado_at' => now()]);

            // Los códigos pendientes de ese correo dejan de tener sentido.
            OtpCodigo::query()->where('correo_hash', Identidad::hashDeCorreo($identidad->correo))->delete();

            // Se suelta el hash del correo: así la identidad oculta no se puede encontrar por correo
            // y el mismo correo puede registrarse de nuevo (el hash es único).
            $identidad->correo_hash = null;
            $identidad->save();
            $identidad->delete();

            $appUser->delete();

            return true;
        });
    }

    /**
     * Identidad de la persona, unida solo por `codigo_interno` (no hay relación Eloquent).
     */
    private function identidadDe(AppUser $appUser): ?Identidad
    {
        return Identidad::query()->where('codigo_interno', $appUser->codigo_interno)->first();
    }
}
