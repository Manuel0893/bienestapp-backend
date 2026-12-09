<?php

namespace App\Services;

use App\Mail\CodigoAccesoMail;
use App\Models\AppUser;
use App\Models\Dispositivo;
use App\Models\Identidad;
use App\Models\OtpCodigo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Login por código de un solo uso (OTP) enviado por correo.
 *
 * - Solo se guardan HMAC del correo y del código, nunca los valores en claro.
 * - Si el correo no está registrado, `solicitar` no hace nada y responde igual,
 *   para que nadie pueda descubrir qué correos tienen cuenta. El correo se envía por la cola, así que
 *   la respuesta tarda lo mismo exista o no la cuenta.
 * - Cualquier fallo al verificar (código malo, vencido, usado, sin intentos) devuelve null.
 */
class OtpService
{
    /**
     * Login: genera y envía un código si el correo pertenece a una persona registrada.
     * Invalida los códigos anteriores de ese correo.
     */
    public function solicitar(string $correo): void
    {
        if (Identidad::query()->conCorreo($correo)->exists()) {
            $this->emitirCodigo($correo);
        }
    }

    /**
     * Registro: genera y envía un código solo si el correo todavía NO está registrado.
     * Para quien consulta es indistinguible de un envío real (la respuesta es la misma).
     */
    public function solicitarParaRegistro(string $correo): void
    {
        if (! Identidad::query()->conCorreo($correo)->exists()) {
            $this->emitirCodigo($correo);
        }
    }

    /**
     * Verifica el código y, si es correcto, entrega un token de acceso.
     *
     * @return array{token: string, dispositivo_nuevo: bool}|null null si la verificación falla.
     */
    public function verificar(string $correo, string $codigo, string $dispositivoId, string $dispositivoNombre): ?array
    {
        return DB::transaction(function () use ($correo, $codigo, $dispositivoId, $dispositivoNombre): ?array {
            if (! $this->consumirCodigo($correo, $codigo)) {
                return null;
            }

            $identidad = Identidad::query()->conCorreo($correo)->first();
            // Se une por `codigo_interno` (no hay relación Eloquent entre AppUser e Identidad).
            $appUser = $identidad === null
                ? null
                : AppUser::query()->where('codigo_interno', $identidad->codigo_interno)->first();

            return $appUser === null ? null : $this->iniciarSesion($appUser, $dispositivoId, $dispositivoNombre);
        });
    }

    /**
     * Comprueba y gasta el código de un correo (sirve para login y para registro).
     * Devuelve false si no hay código vigente, se agotaron los intentos o no coincide.
     * Debe llamarse dentro de una transacción: bloquea la fila del código.
     */
    public function consumirCodigo(string $correo, string $codigo): bool
    {
        $correoHash = Identidad::hashDeCorreo($correo);

        // `lockForUpdate` bloquea la fila: dos peticiones simultáneas no pueden gastar el mismo código.
        $otp = OtpCodigo::query()
            ->where('correo_hash', $correoHash)
            ->vigentes()
            ->latest('id')
            ->lockForUpdate()
            ->first();

        if ($otp === null || $otp->intentos >= config('otp.max_intentos')) {
            return false;
        }

        // `hash_equals` compara en tiempo constante (evita ataques por tiempo de respuesta).
        if (! hash_equals($otp->codigo_hash, self::hashDeCodigo($correoHash, $codigo))) {
            $otp->increment('intentos');

            return false;
        }

        $otp->update(['consumido_at' => now()]);

        return true;
    }

    /**
     * Registra el dispositivo (hasheado) y crea el token de acceso.
     *
     * @return array{token: string, dispositivo_nuevo: bool}
     */
    public function iniciarSesion(AppUser $appUser, string $dispositivoId, string $dispositivoNombre): array
    {
        $dispositivo = Dispositivo::query()->firstOrNew([
            'app_user_id' => $appUser->id,
            'identificador_hash' => hash_hmac('sha256', $dispositivoId, (string) config('otp.pepper')),
        ]);
        $esNuevo = ! $dispositivo->exists;
        $dispositivo->fill(['nombre' => $dispositivoNombre, 'ultimo_acceso_at' => now()])->save();

        return [
            'token' => $appUser->createToken('movil')->plainTextToken,
            'dispositivo_nuevo' => $esNuevo,
        ];
    }

    /**
     * Crea un código nuevo (invalidando los anteriores) y lo envía por correo.
     */
    private function emitirCodigo(string $correo): void
    {
        $correoHash = Identidad::hashDeCorreo($correo);
        // `random_int` es criptográficamente seguro (a diferencia de `rand`); `str_pad` rellena con ceros.
        $codigo = str_pad((string) random_int(0, 10 ** config('otp.longitud') - 1), config('otp.longitud'), '0', STR_PAD_LEFT);

        DB::transaction(function () use ($correoHash, $codigo): void {
            OtpCodigo::query()->where('correo_hash', $correoHash)->vigentes()->update(['consumido_at' => now()]);

            OtpCodigo::create([
                'correo_hash' => $correoHash,
                'codigo_hash' => self::hashDeCodigo($correoHash, $codigo),
                'intentos' => 0,
                'expira_at' => now()->addMinutes(config('otp.expira_minutos')),
            ]);
        });

        // `queue` deja el envío para el worker: la respuesta de la API no depende de la velocidad del SMTP.
        Mail::to(Identidad::correoNormalizado($correo))->queue(new CodigoAccesoMail($codigo, (int) config('otp.expira_minutos')));
    }

    /**
     * HMAC del código, ligado al correo: el mismo código en otro correo da otro hash.
     */
    public static function hashDeCodigo(string $correoHash, string $codigo): string
    {
        return hash_hmac('sha256', $correoHash.'|'.$codigo, (string) config('otp.pepper'));
    }
}
