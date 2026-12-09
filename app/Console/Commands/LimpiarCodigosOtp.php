<?php

namespace App\Console\Commands;

use App\Models\OtpCodigo;
use Illuminate\Console\Command;

/**
 * Borra los códigos OTP vencidos o consumidos hace más de un día. No se guardan más de lo necesario:
 * aunque son hashes, ligan un teléfono (seudonimizado) con una hora de acceso.
 */
class LimpiarCodigosOtp extends Command
{
    /**
     * @var string
     */
    protected $signature = 'otp:limpiar';

    /**
     * @var string
     */
    protected $description = 'Borra los códigos OTP vencidos o ya usados';

    public function handle(): int
    {
        $limite = now()->subDay();

        $borrados = OtpCodigo::query()
            ->where(fn ($consulta) => $consulta
                ->where('expira_at', '<', $limite)
                ->orWhere('consumido_at', '<', $limite))
            ->delete();

        $this->info("Códigos OTP borrados: {$borrados}.");

        return self::SUCCESS;
    }
}
