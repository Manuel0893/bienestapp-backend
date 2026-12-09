<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía un correo de prueba para comprobar la configuración (MAIL_* del .env) antes de abrir el sistema.
 */
class ProbarCorreo extends Command
{
    /**
     * @var string
     */
    protected $signature = 'correo:probar {destino : Correo que recibirá la prueba}';

    /**
     * @var string
     */
    protected $description = 'Envía un correo de prueba con la configuración actual';

    public function handle(): int
    {
        $destino = (string) $this->argument('destino');
        $mailer = (string) config('mail.default');

        $this->line("Mailer: {$mailer} · Remitente: ".config('mail.from.address'));

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("El mailer «{$mailer}» no entrega correos reales: el mensaje solo se guarda en el registro.");
        }

        try {
            Mail::raw(
                'Correo de prueba de '.config('app.name').'. Si lo lees, el envío de correos funciona.',
                fn ($mensaje) => $mensaje->to($destino)->subject('Prueba de correo · '.config('app.name')),
            );
        } catch (Throwable $e) {
            $this->error('No se pudo enviar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Enviado a {$destino}. Revisa la bandeja (y la carpeta de spam).");

        return self::SUCCESS;
    }
}
