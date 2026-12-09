<?php

namespace App\Services;

use App\Models\AppUser;
use Carbon\CarbonInterface;

/**
 * Jornada laboral de una persona: días de la semana y horario. El seguimiento solo cubre lo que ocurre
 * dentro de ella; lo demás queda fuera (ajeno) y no se mide ni se alerta.
 *
 * Es una clase de apoyo sin base de datos: se arma con `JornadaLaboral::de($appUser)` y responde
 * preguntas como "¿ahora estamos en horario?" o "¿cuántos minutos laborales pasaron entre dos fechas?".
 * Las horas se interpretan en la zona horaria de la app (`APP_TIMEZONE`).
 */
final class JornadaLaboral
{
    /** Lunes a viernes (formato ISO: 1 = lunes ... 7 = domingo). */
    public const array DIAS_POR_DEFECTO = [1, 2, 3, 4, 5];

    public const string INICIO_POR_DEFECTO = '08:00';

    public const string FIN_POR_DEFECTO = '18:00';

    /** Duración mínima de una jornada, en minutos. */
    public const int MINIMO_MINUTOS = 60;

    /**
     * @param  list<int>  $dias  Días laborales (ISO).
     * @param  string  $inicio  "HH:MM".
     * @param  string  $fin  "HH:MM".
     */
    public function __construct(
        public readonly array $dias = self::DIAS_POR_DEFECTO,
        public readonly string $inicio = self::INICIO_POR_DEFECTO,
        public readonly string $fin = self::FIN_POR_DEFECTO,
    ) {}

    /**
     * La jornada guardada de la persona (con los valores por defecto si todavía no la ha definido).
     */
    public static function de(AppUser $appUser): self
    {
        return new self(
            $appUser->jornada_dias ?: self::DIAS_POR_DEFECTO,
            substr((string) ($appUser->jornada_inicio ?: self::INICIO_POR_DEFECTO), 0, 5),
            substr((string) ($appUser->jornada_fin ?: self::FIN_POR_DEFECTO), 0, 5),
        );
    }

    /** Minutos que dura la jornada de un día laboral. */
    public function minutosPorDia(): int
    {
        return self::aMinutos($this->fin) - self::aMinutos($this->inicio);
    }

    /** ¿Ese día de la semana es laboral? (no mira la hora) */
    public function esDiaLaboral(CarbonInterface $fecha): bool
    {
        return in_array($fecha->dayOfWeekIso, $this->dias, true);
    }

    /** ¿Ese momento cae dentro de la jornada? (día laboral y entre inicio y fin) */
    public function estaEnHorario(CarbonInterface $momento): bool
    {
        return $this->esDiaLaboral($momento) && $this->contieneHora($momento->format('H:i'));
    }

    /** ¿La hora "HH:MM" está dentro del horario? (incluye el inicio, excluye el fin) */
    public function contieneHora(string $hora): bool
    {
        $minutos = self::aMinutos($hora);

        return $minutos >= self::aMinutos($this->inicio) && $minutos < self::aMinutos($this->fin);
    }

    /**
     * Hora de check-in sugerida cuando la persona no elige una: una hora antes de terminar la jornada.
     */
    public function horaDeCheckInPorDefecto(): string
    {
        $minutos = max(self::aMinutos($this->inicio), self::aMinutos($this->fin) - 60);

        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }

    /**
     * Minutos de jornada que transcurrieron entre dos momentos. De noche, fines de semana y días
     * no laborales no suman: una espera de "viernes 17:50 a lunes 08:10" son 20 minutos, no 62 horas.
     */
    public function minutosLaboralesEntre(CarbonInterface $desde, CarbonInterface $hasta): int
    {
        // Se trabaja con copias inmutables: así recibir un Carbon mutable no lo modifica por accidente.
        $desde = $desde->toImmutable();
        $hasta = $hasta->toImmutable();

        if ($hasta->lte($desde)) {
            return 0;
        }

        $total = 0;
        $dia = $desde->startOfDay();
        $ultimo = $hasta->startOfDay();

        // Se recorre día por día (con tope por si llegan fechas absurdas).
        for ($i = 0; $i < 800 && $dia->lte($ultimo); $i++, $dia = $dia->addDay()) {
            if (! $this->esDiaLaboral($dia)) {
                continue;
            }

            $inicioDia = $dia->setTimeFromTimeString($this->inicio)->getTimestamp();
            $finDia = $dia->setTimeFromTimeString($this->fin)->getTimestamp();
            $solapado = min($finDia, $hasta->getTimestamp()) - max($inicioDia, $desde->getTimestamp());

            $total += max(0, intdiv($solapado, 60));
        }

        return $total;
    }

    /**
     * Valida una jornada y, si se entrega, la hora de check-in. Devuelve los errores por campo
     * (vacío si todo está bien), para usar desde los Form Requests.
     *
     * @param  list<int>  $dias
     * @return array<string, string>
     */
    public static function errores(array $dias, string $inicio, string $fin, ?string $horaCheckIn): array
    {
        $errores = [];
        $jornada = new self($dias, $inicio, $fin);

        if ($jornada->minutosPorDia() < self::MINIMO_MINUTOS) {
            $errores['jornada_fin'] = 'La jornada debe durar al menos una hora y terminar después de su inicio.';
        } elseif ($horaCheckIn !== null && ! $jornada->contieneHora($horaCheckIn)) {
            $errores['hora_checkin'] = 'La hora del check-in debe estar dentro de tu jornada laboral.';
        }

        return $errores;
    }

    /** "HH:MM" a minutos desde la medianoche. */
    private static function aMinutos(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', $hora));

        return $h * 60 + $m;
    }
}
