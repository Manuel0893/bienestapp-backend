<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Período de prueba del piloto, definido en `config/piloto.php` (PILOTO_INICIO y PILOTO_DIAS).
 * Es el rango que usan por defecto las métricas de seguimiento.
 */
class PeriodoPiloto
{
    /** Duración mínima: una semana. */
    public const int DIAS_MINIMOS = 7;

    /**
     * Duración configurada, nunca menor a una semana.
     */
    public static function dias(): int
    {
        return max(self::DIAS_MINIMOS, (int) config('piloto.dias'));
    }

    /**
     * Fecha de inicio configurada, o null si no se fijó una (o no es una fecha válida).
     */
    public static function inicio(): ?Carbon
    {
        $inicio = config('piloto.inicio');

        if (! is_string($inicio) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $inicio)?->startOfDay();
    }

    /**
     * Rango por defecto de las métricas. Con una fecha de inicio: desde ese día hasta el último día del período
     * (o hasta hoy, si el período aún no termina). Sin inicio: los últimos días configurados, hasta hoy.
     *
     * @return array{desde: CarbonInterface, hasta: CarbonInterface, dias: int, configurado: bool}
     */
    public static function actual(): array
    {
        $dias = self::dias();
        $hoy = today();
        $inicio = self::inicio();

        if ($inicio === null) {
            return ['desde' => $hoy->copy()->subDays($dias - 1), 'hasta' => $hoy, 'dias' => $dias, 'configurado' => false];
        }

        $fin = $inicio->copy()->addDays($dias - 1);

        // `min` entre fechas: si el período aún no termina se llega hasta hoy; si todavía no empezó, queda el primer día.
        $hasta = $hoy->lessThan($fin) ? $hoy : $fin;

        return [
            'desde' => $inicio,
            'hasta' => $hasta->lessThan($inicio) ? $inicio->copy() : $hasta,
            'dias' => $dias,
            'configurado' => true,
        ];
    }
}
