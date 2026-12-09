<?php

namespace App\Services;

use App\Enums\RangoEdad;
use App\Enums\TipoEventoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Identidad;
use App\Models\Organizacion;
use App\Models\TipoConsentimiento;
use App\Models\User;
use App\Rules\RutChileno;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Alta de usuarios de la app y acceso a su identidad real.
 * `app_users` (seudónimo) e `identidades` (datos personales) se unen SOLO por `codigo_interno`.
 */
class RegistroUsuarioService
{
    public function __construct(
        private ConsentimientoService $consentimientos,
        private OtpService $otp,
    ) {}

    /**
     * Crea el perfil seudónimo y su identidad, unidos por el mismo `codigo_interno`.
     *
     * @param  array{correo: string, telefono?: string|null, nombre_completo?: string|null, rut?: string|null}  $identidad
     * @param  array{comuna_id: int, alias: string, rango_edad: RangoEdad, rubro_id?: int|null, hora_checkin?: string}  $perfil
     */
    public function registrar(array $identidad, array $perfil): AppUser
    {
        return DB::transaction(function () use ($identidad, $perfil): AppUser {
            // El modelo AppUser genera el `codigo_interno` (UUID) al crearse.
            $appUser = AppUser::create($perfil);

            // `...$identidad` "esparce" las claves del array dentro de otro, igual que `{ ...identidad }` en TS.
            Identidad::create([
                ...$identidad,
                'codigo_interno' => $appUser->codigo_interno,
            ]);

            return $appUser;
        });
    }

    /**
     * Registro desde la app: exige el código enviado al correo (prueba de que es suyo),
     * crea perfil e identidad, otorga los consentimientos elegidos e inicia sesión.
     * Devuelve null si el código no sirve o el correo ya está registrado (mismo mensaje para ambos).
     *
     * @param  array{correo: string, telefono: string, codigo: string, nombre_completo: string, rut: string, comuna_id: int, alias: string, rango_edad: string, rubro_id?: int|null, codigo_organizacion?: string|null, cargo_id?: int|null, hora_checkin?: string|null, jornada_dias?: list<int>, jornada_inicio?: string|null, jornada_fin?: string|null, consentimientos?: list<string>, politica_version: string, dispositivo_id: string, dispositivo_nombre: string}  $datos
     * @return array{token: string, dispositivo_nuevo: bool}|null
     */
    public function registrarDesdeApp(array $datos): ?array
    {
        return DB::transaction(function () use ($datos): ?array {
            if (Identidad::query()->conCorreo($datos['correo'])->exists()
                || ! $this->otp->consumirCodigo($datos['correo'], $datos['codigo'])) {
                return null;
            }

            $jornada = new JornadaLaboral(
                $datos['jornada_dias'] ?? JornadaLaboral::DIAS_POR_DEFECTO,
                $datos['jornada_inicio'] ?? JornadaLaboral::INICIO_POR_DEFECTO,
                $datos['jornada_fin'] ?? JornadaLaboral::FIN_POR_DEFECTO,
            );

            $appUser = $this->registrar(
                [
                    'correo' => Identidad::correoNormalizado($datos['correo']),
                    'telefono' => Identidad::telefonoNormalizado($datos['telefono']),
                    'nombre_completo' => trim($datos['nombre_completo']),
                    'rut' => RutChileno::normalizar($datos['rut']),
                ],
                [
                    'comuna_id' => $datos['comuna_id'],
                    'alias' => $datos['alias'],
                    'rango_edad' => RangoEdad::from($datos['rango_edad']),
                    'rubro_id' => $datos['rubro_id'] ?? null,
                    // El código ya se validó en la solicitud; aquí solo se traduce a la organización.
                    'organizacion_id' => filled($datos['codigo_organizacion'] ?? null) ? Organizacion::activaPorCodigo($datos['codigo_organizacion'])?->id : null,
                    'cargo_id' => $datos['cargo_id'] ?? null,
                    // Jornada laboral (por defecto lunes a viernes, 08:00 a 18:00) y hora del check-in, que debe
                    // caer dentro de ella: si la persona no elige una, se usa una hora antes de que termine.
                    'jornada_dias' => $jornada->dias,
                    'jornada_inicio' => $jornada->inicio,
                    'jornada_fin' => $jornada->fin,
                    'hora_checkin' => $datos['hora_checkin'] ?? $jornada->horaDeCheckInPorDefecto(),
                ],
            );

            // Constancia de la política aceptada. Las columnas de fecha no son asignables en masa: se asignan una a una.
            $appUser->politica_version = $datos['politica_version'];
            $appUser->politica_aceptada_at = now();
            $appUser->save();

            // Un permiso que hoy no se ofrece (p. ej. la IA apagada) se ignora en vez de fallar el registro.
            $disponibles = TipoConsentimiento::query()->disponibles()->pluck('codigo');

            foreach ($datos['consentimientos'] ?? [] as $codigo) {
                if ($disponibles->contains($codigo)) {
                    $this->consentimientos->otorgar($appUser, $codigo);
                }
            }

            return $this->otp->iniciarSesion($appUser, $datos['dispositivo_id'], $datos['dispositivo_nombre']);
        });
    }

    /**
     * Protocolo de emergencia completo: valida (ver identidadParaEmergencia), y deja en la línea
     * de tiempo del caso quién consultó la identidad y por qué. La identidad solo se devuelve si el
     * evento quedó guardado: ambas cosas ocurren en la misma transacción.
     *
     * @throws DomainException
     */
    public function consultarIdentidadEnEmergencia(Caso $caso, User $profesional, string $motivo): Identidad
    {
        return DB::transaction(function () use ($caso, $profesional, $motivo): Identidad {
            $identidad = $this->identidadParaEmergencia($caso, $profesional);

            $caso->eventos()->create([
                'user_id' => $profesional->id,
                'tipo' => TipoEventoCaso::IdentidadConsultada,
                'detalle' => $motivo,
            ]);

            return $identidad;
        });
    }

    /**
     * Revela la identidad real de un usuario en una emergencia (protocolo de emergencia).
     * Exige: caso rojo (o amarillo si la configuración lo permite), asignado a este profesional y consentimiento vigente de "identidad_emergencia".
     * Cada acceso queda en el log (sin datos personales).
     *
     * @throws DomainException
     */
    public function identidadParaEmergencia(Caso $caso, User $profesional): Identidad
    {
        if (! $caso->nivel->permiteVerIdentidad()) {
            throw new DomainException('Este nivel de caso no permite acceder a la identidad.');
        }

        if ($caso->asignado_a !== $profesional->id) {
            throw new DomainException('El caso no está asignado a este profesional.');
        }

        $appUser = $caso->appUser;

        if (! $this->consentimientos->tiene($appUser, ConsentimientoService::IDENTIDAD_EMERGENCIA)) {
            throw new DomainException('El usuario no consintió el uso de su identidad en emergencias.');
        }

        Log::warning('Acceso a identidad por emergencia', [
            'caso_id' => $caso->id,
            'user_id' => $profesional->id,
        ]);

        return Identidad::query()->where('codigo_interno', $appUser->codigo_interno)->firstOrFail();
    }
}
