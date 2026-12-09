<?php

namespace App\Services;

use App\Enums\EstadoCheckIn;
use App\Models\AppUser;
use App\Models\CheckIn;

/**
 * Reconocimiento a la persona por cumplir un período de días seguidos sin problemas (respondiendo «bien»).
 * Cada vez que la racha llega a un múltiplo de `config('piloto.reconocimiento_dias')` (7, 14, 21...) la app
 * muestra un mensaje. No interviene en el triaje: es solo una respuesta amable al usuario.
 */
class ReconocimientoService
{
    /** Hasta cuántos días hacia atrás se mira para contar la racha. */
    private const int DIAS_MAXIMOS = 120;

    /** Cada cuántos días seguidos se da el reconocimiento (mínimo 3). */
    public static function cadaCuantosDias(): int
    {
        return max(3, (int) config('piloto.reconocimiento_dias'));
    }

    /**
     * Días seguidos, hasta hoy, en que la persona respondió «bien». Un día sin respuesta corta la racha,
     * salvo que no sea laboral para ella (fin de semana o día fuera de su jornada): ahí no se le exige responder.
     * Si hoy todavía no respondió «bien», la racha es 0.
     */
    public function racha(AppUser $appUser): int
    {
        $hoy = today();
        $jornada = JornadaLaboral::de($appUser);

        // Un registro por día: el último que marcó ese día (como en el panel).
        $porDia = $appUser->checkIns()
            ->vigentes()
            ->where('registrado_at', '>=', $hoy->copy()->subDays(self::DIAS_MAXIMOS - 1))
            ->orderBy('registrado_at')
            ->get()
            ->groupBy(fn (CheckIn $c): string => $c->registrado_at->toDateString())
            ->map(fn ($delDia): CheckIn => $delDia->last());

        $racha = 0;

        for ($atras = 0; $atras < self::DIAS_MAXIMOS; $atras++) {
            $dia = $hoy->copy()->subDays($atras);
            $registro = $porDia->get($dia->toDateString());

            if ($registro === null) {
                if ($atras === 0) {
                    return 0;
                }

                if ($jornada->esDiaLaboral($dia)) {
                    break;
                }

                continue;
            }

            if ($registro->estado !== EstadoCheckIn::Bien) {
                break;
            }

            $racha++;
        }

        return $racha;
    }

    /**
     * El reconocimiento de hoy, o null si la racha no llegó a un múltiplo del período.
     *
     * @return array{dias: int, mensaje: string}|null
     */
    public function deHoy(AppUser $appUser): ?array
    {
        $racha = $this->racha($appUser);

        if ($racha === 0 || $racha % self::cadaCuantosDias() !== 0) {
            return null;
        }

        return [
            'dias' => $racha,
            'mensaje' => "¡{$racha} días seguidos sintiéndote bien! Gracias por cuidarte y por seguir contándonos cómo estás.",
        ];
    }
}
