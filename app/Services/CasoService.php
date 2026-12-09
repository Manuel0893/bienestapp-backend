<?php

namespace App\Services;

use App\Enums\DestinatarioLlamada;
use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Enums\TemaChat;
use App\Enums\TipoEventoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\DestinoDerivacion;
use App\Models\LlamadaCaso;
use App\Models\Motivo;
use App\Models\NotaClinica;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Ciclo de vida de un caso. Regla del proyecto: cada cambio de `casos.estado`,
 * `casos.asignado_a` o `casos.nivel` se guarda en la MISMA transacción que su
 * registro en `caso_eventos`. Si algo falla, no se guarda nada.
 *
 * Cada método devuelve el caso actualizado: úsalo en vez del objeto original,
 * porque dentro de la transacción se vuelve a leer el caso desde la BD (con bloqueo).
 */
class CasoService
{
    // "Promoción de propiedades": declarar `private ProfesionalService $profesionales` aquí
    // crea la propiedad y la asigna sola. En TS: `constructor(private profesionales: ProfesionalService) {}`.
    // Laravel entrega el ProfesionalService automáticamente (inyección de dependencias).
    public function __construct(private ProfesionalService $profesionales) {}

    /**
     * Abre un caso nuevo para un usuario de la app, con los motivos que lo originaron.
     *
     * @param  iterable<Motivo>  $motivos  Sin repetir; cada motivo se asocia una sola vez.
     */
    public function abrir(AppUser $appUser, NivelCaso $nivel, iterable $motivos = []): Caso
    {
        // `use (...)` trae variables de afuera a la función anónima; PHP no las captura solo.
        return DB::transaction(function () use ($appUser, $nivel, $motivos): Caso {
            $caso = $appUser->casos()->create([
                'nivel' => $nivel,
                'estado' => EstadoCaso::Nuevo,
                // Fecha y hora exactas de la emisión (en rojo: el momento de la señal). No cambia nunca.
                'abierto_at' => now(),
                'resuelto_verde' => false,
            ]);

            foreach ($motivos as $motivo) {
                $caso->motivos()->attach($motivo->id, ['detectado_at' => now()]);
            }

            $this->registrarEvento($caso, TipoEventoCaso::Creado, null, "Caso abierto con nivel {$nivel->etiqueta()}");

            return $caso;
        });
    }

    /**
     * Un profesional toma un caso nuevo y sin asignar. Requiere ficha profesional y cupo.
     *
     * @throws DomainException
     */
    public function tomar(Caso $caso, User $profesional): Caso
    {
        if ($profesional->profesional === null) {
            throw new DomainException('El usuario no tiene ficha profesional.');
        }

        if (! $this->profesionales->tieneCupo($profesional)) {
            throw new DomainException('El profesional alcanzó su límite de casos abiertos.');
        }

        return DB::transaction(function () use ($caso, $profesional): Caso {
            $caso = $this->bloquear($caso);

            if ($caso->estado !== EstadoCaso::Nuevo || $caso->asignado_a !== null) {
                throw new DomainException('Solo se puede tomar un caso nuevo y sin asignar.');
            }

            $caso->update([
                'estado' => EstadoCaso::EnContacto,
                'asignado_a' => $profesional->id,
            ]);

            $this->registrarEvento($caso, TipoEventoCaso::Tomado, $profesional);

            return $caso;
        });
    }

    /**
     * El profesional asignado devuelve el caso a la bandeja.
     *
     * @throws DomainException
     */
    public function devolver(Caso $caso, User $profesional, ?string $detalle = null): Caso
    {
        return DB::transaction(function () use ($caso, $profesional, $detalle): Caso {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            $caso->update([
                'estado' => EstadoCaso::Nuevo,
                'asignado_a' => null,
            ]);

            $this->registrarEvento($caso, TipoEventoCaso::Devuelto, $profesional, $detalle);

            return $caso;
        });
    }

    /**
     * Cambia el nivel (amarillo o rojo). `$autor` null = lo hizo el sistema (triaje automático).
     * Si el nivel no cambia, no hace nada.
     *
     * @throws DomainException
     */
    public function reclasificar(Caso $caso, ?User $autor, NivelCaso $nuevoNivel, ?string $detalle = null): Caso
    {
        return DB::transaction(function () use ($caso, $autor, $nuevoNivel, $detalle): Caso {
            $caso = $this->bloquear($caso);
            $this->asegurarAbierto($caso);

            if ($caso->nivel === $nuevoNivel) {
                return $caso;
            }

            $anterior = $caso->nivel;
            $caso->update(['nivel' => $nuevoNivel]);

            $this->registrarEvento(
                $caso,
                TipoEventoCaso::Reclasificado,
                $autor,
                $detalle ?? "{$anterior->etiqueta()} → {$nuevoNivel->etiqueta()}",
            );

            return $caso;
        });
    }

    /**
     * El profesional asignado deriva el caso a un destino (Mutual, red pública, línea de ayuda).
     *
     * @throws DomainException
     */
    public function derivar(Caso $caso, User $profesional, DestinoDerivacion $destino, ?string $detalle = null): Caso
    {
        return DB::transaction(function () use ($caso, $profesional, $destino, $detalle): Caso {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            $caso->update(['estado' => EstadoCaso::Derivado]);

            $this->registrarEvento($caso, TipoEventoCaso::Derivado, $profesional, $detalle, $destino);

            return $caso;
        });
    }

    /**
     * El profesional asignado pasa el caso a "en seguimiento".
     * Solo se puede desde "en contacto" o "derivado" (ver EstadoCaso::permiteSeguimiento).
     *
     * @throws DomainException
     */
    public function iniciarSeguimiento(Caso $caso, User $profesional, ?string $detalle = null): Caso
    {
        return DB::transaction(function () use ($caso, $profesional, $detalle): Caso {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            if (! $caso->estado->permiteSeguimiento()) {
                throw new DomainException('Solo se puede iniciar el seguimiento de un caso en contacto o derivado.');
            }

            $caso->update(['estado' => EstadoCaso::EnSeguimiento]);

            $this->registrarEvento($caso, TipoEventoCaso::SeguimientoIniciado, $profesional, $detalle);

            return $caso;
        });
    }

    /**
     * El profesional asignado cierra el caso.
     *
     * @throws DomainException
     */
    public function cerrar(Caso $caso, User $profesional, ?string $detalle = null): Caso
    {
        return DB::transaction(function () use ($caso, $profesional, $detalle): Caso {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            $caso->update([
                'estado' => EstadoCaso::Cerrado,
                'cerrado_at' => now(),
                // Caso resuelto: queda marcado "verde" para distinguirlo de los que siguen abiertos.
                'resuelto_verde' => true,
            ]);

            $this->registrarEvento($caso, TipoEventoCaso::Cerrado, $profesional, $detalle);

            return $caso;
        });
    }

    /**
     * El profesional asignado deja constancia de una llamada en un caso rojo (a quién y qué ocurrió).
     * En la línea de tiempo queda solo el destinatario y el autor; el texto va cifrado en `llamadas_caso`.
     *
     * @throws DomainException
     */
    public function registrarLlamada(Caso $caso, User $profesional, DestinatarioLlamada $destinatario, string $detalle): LlamadaCaso
    {
        return DB::transaction(function () use ($caso, $profesional, $destinatario, $detalle): LlamadaCaso {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            if ($caso->nivel !== NivelCaso::Rojo) {
                throw new DomainException('Las llamadas se registran en casos rojos.');
            }

            $llamada = $caso->llamadas()->create([
                'user_id' => $profesional->id,
                'destinatario' => $destinatario,
                'detalle' => $detalle,
            ]);

            $telefono = $destinatario->telefono();
            $this->registrarEvento(
                $caso,
                TipoEventoCaso::LlamadaRegistrada,
                $profesional,
                'Llamó a: '.$destinatario->etiqueta().($telefono ? " ({$telefono})" : ''),
            );

            return $llamada;
        });
    }

    /**
     * El profesional asignado habilita el botón de ayuda de la persona por unas horas, aunque esté fuera de su jornada.
     * La fecha y el evento de la línea de tiempo se guardan en la misma transacción.
     *
     * @throws DomainException
     */
    public function habilitarAyuda(Caso $caso, User $profesional, int $horas): AppUser
    {
        return DB::transaction(function () use ($caso, $profesional, $horas): AppUser {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            $hasta = now()->addHours($horas);
            $caso->appUser->update(['ayuda_habilitada_hasta' => $hasta]);

            $this->registrarEvento(
                $caso,
                TipoEventoCaso::AyudaHabilitada,
                $profesional,
                "Por {$horas} h, hasta ".$hasta->format('d-m-Y H:i'),
            );

            return $caso->appUser;
        });
    }

    /**
     * Un supervisor reabre un caso cerrado: vuelve a la bandeja, sin asignar, como "nuevo".
     * No se reabre si la persona ya tiene otro caso abierto (habría dos a la vez) ni si eliminó su cuenta.
     *
     * @throws DomainException
     */
    public function reabrir(Caso $caso, User $autor, ?string $detalle = null): Caso
    {
        return DB::transaction(function () use ($caso, $autor, $detalle): Caso {
            $caso = $this->bloquear($caso);

            if ($caso->estado !== EstadoCaso::Cerrado) {
                throw new DomainException('Solo se puede reabrir un caso cerrado.');
            }

            if ($caso->appUser->trashed()) {
                throw new DomainException('La persona eliminó su cuenta: el caso no se puede reabrir.');
            }

            if ($caso->appUser->casos()->abiertos()->where('id', '!=', $caso->id)->exists()) {
                throw new DomainException('La persona ya tiene otro caso abierto.');
            }

            $caso->update([
                'estado' => EstadoCaso::Nuevo,
                'asignado_a' => null,
                'cerrado_at' => null,
                'resuelto_verde' => false,
            ]);

            $this->registrarEvento($caso, TipoEventoCaso::Reabierto, $autor, $detalle);

            return $caso;
        });
    }

    /**
     * Un supervisor pasa un caso abierto a otro profesional (que debe tener ficha y cupo).
     * Un caso nuevo sin asignar queda en contacto, igual que al tomarlo.
     *
     * @throws DomainException
     */
    public function reasignar(Caso $caso, User $autor, User $nuevoProfesional, ?string $detalle = null): Caso
    {
        if ($nuevoProfesional->profesional === null) {
            throw new DomainException('El usuario no tiene ficha profesional.');
        }

        if (! $this->profesionales->tieneCupo($nuevoProfesional)) {
            throw new DomainException('El profesional alcanzó su límite de casos abiertos.');
        }

        return DB::transaction(function () use ($caso, $autor, $nuevoProfesional, $detalle): Caso {
            $caso = $this->bloquear($caso);
            $this->asegurarAbierto($caso);

            if ($caso->asignado_a === $nuevoProfesional->id) {
                throw new DomainException('El caso ya está asignado a ese profesional.');
            }

            $anterior = $caso->profesional?->name ?? 'la bandeja';

            $caso->update([
                'asignado_a' => $nuevoProfesional->id,
                'estado' => $caso->estado === EstadoCaso::Nuevo ? EstadoCaso::EnContacto : $caso->estado,
            ]);

            $this->registrarEvento(
                $caso,
                TipoEventoCaso::Reasignado,
                $autor,
                trim("De {$anterior} a {$nuevoProfesional->name}. {$detalle}"),
            );

            return $caso;
        });
    }

    /**
     * El profesional asignado escribe una nota clínica en un caso abierto.
     * No cambia el estado del caso, por eso no genera evento en la línea de tiempo.
     *
     * @throws DomainException
     */
    public function agregarNota(Caso $caso, User $profesional, string $contenido): NotaClinica
    {
        return DB::transaction(function () use ($caso, $profesional, $contenido): NotaClinica {
            $caso = $this->bloquear($caso);
            $this->asegurarAsignadoA($caso, $profesional);

            return $caso->notas()->create([
                'user_id' => $profesional->id,
                'contenido' => $contenido,
            ]);
        });
    }

    /**
     * Vuelve a leer el caso con `FOR UPDATE`: si dos profesionales lo toman a la vez,
     * el segundo espera y ve el estado ya actualizado.
     */
    /**
     * Anota en la línea de tiempo los temas que la persona mencionó en el chat de apoyo. Solo guarda
     * las etiquetas (nunca el texto) y omite los temas que el caso ya tiene anotados. No cambia el
     * estado, el nivel ni la asignación, por eso no necesita transacción.
     *
     * @param  list<TemaChat>  $temas
     */
    public function registrarTemasChat(Caso $caso, array $temas): void
    {
        $yaAnotados = $caso->eventos()
            ->where('tipo', TipoEventoCaso::TemaChat)
            ->pluck('detalle')
            ->flatMap(fn (string $detalle): array => explode(', ', $detalle))
            ->all();

        $nuevos = array_values(array_filter(
            array_map(fn (TemaChat $tema): string => $tema->etiqueta(), $temas),
            fn (string $etiqueta): bool => ! in_array($etiqueta, $yaAnotados, true),
        ));

        if ($nuevos === []) {
            return;
        }

        $this->registrarEvento($caso, TipoEventoCaso::TemaChat, null, implode(', ', $nuevos));
    }

    private function bloquear(Caso $caso): Caso
    {
        return Caso::query()->lockForUpdate()->findOrFail($caso->id);
    }

    private function asegurarAbierto(Caso $caso): void
    {
        if ($caso->estado === EstadoCaso::Cerrado) {
            throw new DomainException('El caso ya está cerrado.');
        }
    }

    private function asegurarAsignadoA(Caso $caso, User $profesional): void
    {
        $this->asegurarAbierto($caso);

        if ($caso->asignado_a !== $profesional->id) {
            throw new DomainException('El caso no está asignado a este profesional.');
        }
    }

    // `?User $autor` y `$autor?->id`: el `?->` devuelve null si $autor es null,
    // igual que `autor?.id` en TypeScript.
    private function registrarEvento(
        Caso $caso,
        TipoEventoCaso $tipo,
        ?User $autor,
        ?string $detalle = null,
        ?DestinoDerivacion $destino = null,
    ): void {
        $caso->eventos()->create([
            'user_id' => $autor?->id,
            'destino_id' => $destino?->id,
            'tipo' => $tipo,
            'detalle' => $detalle,
        ]);
    }
}
