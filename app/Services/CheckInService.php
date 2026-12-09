<?php

namespace App\Services;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Jobs\GenerarOrientacionIa;
use App\Models\AppUser;
use App\Models\CheckIn;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Registro del check-in diario. Después de guardar, llama al triaje para evaluar al usuario.
 * Un usuario tiene una respuesta por día. Si el sistema ya registró un "omitido" (23:55) y la persona responde
 * después, el omitido NO se borra ni se reescribe: se agrega la respuesta como otra fila. Así queda constancia
 * de que ese día se omitió y luego se respondió tarde (métrica U1). El triaje ignora ese omitido (ver `vigentes`).
 */
class CheckInService
{
    public function __construct(private TriajeService $triaje) {}

    /**
     * Registra la respuesta del usuario y dispara el triaje.
     *
     * @throws DomainException Si ya respondió hoy o si el estado es "omitido".
     */
    public function registrar(AppUser $appUser, EstadoCheckIn $estado, ?string $nota = null, ?MotivoCheckIn $motivo = null, ?string $submotivo = null): CheckIn
    {
        if ($estado === EstadoCheckIn::Omitido) {
            throw new DomainException('Un check-in omitido solo lo registra el sistema.');
        }

        return DB::transaction(function () use ($appUser, $estado, $nota, $motivo, $submotivo): CheckIn {
            $yaRespondio = $appUser->checkIns()
                ->whereDate('registrado_at', today())
                ->where('estado', '!=', EstadoCheckIn::Omitido)
                ->exists();

            if ($yaRespondio) {
                throw new DomainException('Ya registraste tu check-in de hoy.');
            }

            $checkIn = $appUser->checkIns()->create([
                'estado' => $estado,
                // «Bien» no tiene motivo: si llegara uno, se descarta para no guardar un dato sin sentido.
                'motivo' => $estado === EstadoCheckIn::Bien ? null : $motivo,
                'submotivo' => $estado === EstadoCheckIn::Bien ? null : $submotivo,
                'nota' => $nota,
                'registrado_at' => now(),
            ]);

            $this->triaje->evaluar($appUser);

            // La orientación de la IA va en cola y después de confirmar la transacción:
            // si la IA falla o demora, el check-in ya quedó guardado.
            if (config('asistente.habilitado')) {
                GenerarOrientacionIa::dispatch($checkIn->id)->afterCommit();
            }

            return $checkIn;
        });
    }

    /**
     * Lo llama el sistema al terminar el día para quienes no respondieron.
     * Devuelve null si el usuario ya tiene check-in hoy, tiene la app en pausa o hoy no es día laboral para él.
     */
    public function registrarOmitido(AppUser $appUser): ?CheckIn
    {
        // Fuera de la jornada (fines de semana, feriados que la persona no trabaja) no hay seguimiento:
        // no se marca omitido, así no cuenta como señal de alerta.
        if (! JornadaLaboral::de($appUser)->esDiaLaboral(now())) {
            return null;
        }

        // `?->` corta la cadena si `pausado_hasta` es null (en TS: `pausadoHasta?.endOfDay().isFuture()`).
        if ($appUser->pausado_hasta?->endOfDay()->isFuture()) {
            return null;
        }

        return DB::transaction(function () use ($appUser): ?CheckIn {
            if ($this->checkInDeHoy($appUser) !== null) {
                return null;
            }

            $checkIn = $appUser->checkIns()->create([
                'estado' => EstadoCheckIn::Omitido,
                'registrado_at' => now(),
            ]);

            $this->triaje->evaluar($appUser);

            return $checkIn;
        });
    }

    private function checkInDeHoy(AppUser $appUser): ?CheckIn
    {
        return $appUser->checkIns()
            ->whereDate('registrado_at', today())
            ->latest('registrado_at')
            ->first();
    }
}
