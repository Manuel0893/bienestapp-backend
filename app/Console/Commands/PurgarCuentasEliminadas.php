<?php

namespace App\Console\Commands;

use App\Services\PurgaDatosService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

/**
 * Borra definitivamente los datos personales (identidad, dispositivos) de cuentas eliminadas.
 *
 * Es una acción deliberada de un administrador: NO está programada y no hay plazo por defecto.
 * Por seguridad, sin `--ejecutar` solo muestra qué se borraría (simulación).
 */
class PurgarCuentasEliminadas extends Command
{
    /**
     * @var string
     */
    protected $signature = 'cuentas:purgar
        {--antes-de= : Solo cuentas eliminadas antes de esta fecha (AAAA-MM-DD)}
        {--cuenta= : Solo la cuenta con este código interno}
        {--operador= : Quién ordena la purga (obligatorio con --ejecutar; queda auditado)}
        {--ejecutar : Borrar de verdad (sin esto, solo simula)}
        {--force : No pedir confirmación}';

    /**
     * @var string
     */
    protected $description = 'Borra definitivamente los datos personales de cuentas ya eliminadas (acción de administrador)';

    public function handle(PurgaDatosService $purgas): int
    {
        $antesDe = null;

        if ($this->option('antes-de') !== null) {
            try {
                $antesDe = Carbon::parse($this->option('antes-de'))->startOfDay();
            } catch (Throwable) {
                $this->error('La fecha de --antes-de no es válida. Usa el formato AAAA-MM-DD.');

                return self::INVALID;
            }
        }

        $cuentas = $purgas->purgables($antesDe, $this->option('cuenta'));

        $this->info("Cuentas eliminadas con datos personales: {$cuentas->count()}.");

        if (! $this->option('ejecutar')) {
            $this->comment('Simulación: no se borró nada. Agrega --ejecutar --operador="..." para borrar de verdad.');

            return self::SUCCESS;
        }

        if (blank($this->option('operador'))) {
            $this->error('Indica quién ordena la purga con --operador="Nombre o cargo": queda en la auditoría.');

            return self::INVALID;
        }

        if ($cuentas->isEmpty()) {
            $this->comment('No hay nada que purgar.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Esto borra los datos de forma irreversible. ¿Continuar?')) {
            $this->comment('Cancelado.');

            return self::FAILURE;
        }

        $criterio = collect([
            $antesDe ? 'eliminadas antes de '.$antesDe->toDateString() : null,
            $this->option('cuenta') ? 'una cuenta puntual' : null,
        ])->filter()->implode(', ') ?: 'todas las eliminadas';

        $purga = $purgas->purgar($cuentas, $this->option('operador'), $criterio);

        $this->info("Purga #{$purga->id}: {$purga->cuentas} cuenta(s) borradas definitivamente.");

        return self::SUCCESS;
    }
}
