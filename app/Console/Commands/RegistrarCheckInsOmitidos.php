<?php

namespace App\Console\Commands;

use App\Models\AppUser;
use App\Services\CheckInService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Al terminar el día registra un check-in "omitido" a quienes no respondieron y evalúa el triaje
 * (varios omitidos seguidos abren un caso amarillo). Quien tiene la app en pausa se salta.
 */
class RegistrarCheckInsOmitidos extends Command
{
    /**
     * Nombre con el que se ejecuta: `php artisan checkins:registrar-omitidos`.
     *
     * @var string
     */
    protected $signature = 'checkins:registrar-omitidos';

    /**
     * @var string
     */
    protected $description = 'Registra como omitido el check-in de hoy de quienes no respondieron';

    public function handle(CheckInService $checkIns): int
    {
        $registrados = 0;
        $fallidos = 0;

        // `chunkById` recorre la tabla de a 200 filas para no cargar todos los usuarios en memoria.
        AppUser::query()->chunkById(200, function ($usuarios) use ($checkIns, &$registrados, &$fallidos): void {
            foreach ($usuarios as $usuario) {
                try {
                    // Devuelve null si ya respondió o está en pausa.
                    if ($checkIns->registrarOmitido($usuario) !== null) {
                        $registrados++;
                    }
                } catch (Throwable $error) {
                    // Un usuario con problemas no debe frenar al resto: se reporta y se sigue.
                    report($error);
                    $fallidos++;
                }
            }
        });

        $this->info("Omitidos registrados: {$registrados}. Con error: {$fallidos}.");

        return $fallidos > 0 ? self::FAILURE : self::SUCCESS;
    }
}
