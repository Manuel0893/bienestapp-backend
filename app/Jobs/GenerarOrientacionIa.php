<?php

namespace App\Jobs;

use App\Models\CheckIn;
use App\Services\OrientacionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Genera la orientación de la IA de un check-in fuera de la petición de la persona
 * (cola `database`; hace falta `php artisan queue:work`). Si la IA falla, el check-in no se ve afectado.
 */
class GenerarOrientacionIa implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $checkInId) {}

    public function handle(OrientacionService $orientaciones): void
    {
        $checkIn = CheckIn::query()->find($this->checkInId);

        if ($checkIn !== null) {
            $orientaciones->generarPara($checkIn);
        }
    }
}
