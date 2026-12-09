<?php

namespace App\Services;

use App\Models\AppUser;
use App\Models\Identidad;
use App\Models\PurgaCuenta;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Borrado DEFINITIVO de los datos personales de cuentas que ya fueron eliminadas (ocultas).
 *
 * No hay plazo en el código ni se ejecuta solo: lo ordena una persona (administrador) cuando lo dicte
 * la política de conservación. Cada ejecución queda auditada en `purgas_cuentas`.
 *
 * Se borra: identidad (correo, nombre, RUT, teléfono), dispositivos y conversaciones con el asistente de IA.
 * Se conserva: el perfil seudónimo oculto, casos, notas clínicas, check-ins y consentimientos.
 * Esos registros quedan sin ningún dato que identifique a la persona.
 */
class PurgaDatosService
{
    /**
     * Cuentas eliminadas que aún conservan datos personales.
     *
     * @param  CarbonInterface|null  $antesDe  Solo las eliminadas antes de esa fecha.
     * @param  string|null  $codigoInterno  Solo esa cuenta (para atender una solicitud puntual).
     * @return Collection<int, AppUser>
     */
    public function purgables(?CarbonInterface $antesDe = null, ?string $codigoInterno = null): Collection
    {
        return AppUser::onlyTrashed()
            // `when(valor, fn)` aplica el filtro solo si `valor` no es null.
            ->when($antesDe, fn (Builder $consulta, CarbonInterface $fecha) => $consulta->where('eliminado_at', '<', $fecha))
            ->when($codigoInterno, fn (Builder $consulta, string $codigo) => $consulta->where('codigo_interno', $codigo))
            // Conservan datos mientras su identidad oculta todavía existe.
            ->whereIn('codigo_interno', Identidad::onlyTrashed()->select('codigo_interno'))
            ->get();
    }

    /**
     * Borra definitivamente los datos personales de las cuentas indicadas y deja constancia.
     *
     * @param  Collection<int, AppUser>  $cuentas  Normalmente el resultado de `purgables()`.
     * @param  string  $operador  Quién ordena la purga (queda en la auditoría).
     * @param  string|null  $criterio  Cómo se eligieron las cuentas (queda en la auditoría).
     */
    public function purgar(Collection $cuentas, string $operador, ?string $criterio = null): PurgaCuenta
    {
        return DB::transaction(function () use ($cuentas, $operador, $criterio): PurgaCuenta {
            foreach ($cuentas as $cuenta) {
                Identidad::onlyTrashed()->where('codigo_interno', $cuenta->codigo_interno)->forceDelete();

                $cuenta->dispositivos()->delete();
                // Las conversaciones con el asistente son texto libre de la persona: se borran (sus mensajes caen en cascada).
                $cuenta->conversacionesIa()->delete();
            }

            return PurgaCuenta::create([
                'operador' => $operador,
                'criterio' => $criterio,
                'cuentas' => $cuentas->count(),
            ]);
        });
    }
}
