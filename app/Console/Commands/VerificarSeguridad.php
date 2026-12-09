<?php

namespace App\Console\Commands;

use App\Models\Profesional;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Revisa que el entorno esté listo para producción. Ejecútalo en el servidor antes de abrir el sistema
 * y después de cada cambio del .env. Termina con error si falla algún punto crítico.
 */
class VerificarSeguridad extends Command
{
    /**
     * @var string
     */
    protected $signature = 'seguridad:verificar';

    /**
     * @var string
     */
    protected $description = 'Revisa la configuración de seguridad del entorno (para correr en el servidor)';

    public function handle(): int
    {
        $filas = [];
        $criticos = 0;

        // `$ok` es el resultado; `$critico` indica si un fallo debe impedir la salida a producción.
        $revisar = function (string $punto, bool $ok, string $detalle, bool $critico = true) use (&$filas, &$criticos): void {
            if (! $ok && $critico) {
                $criticos++;
            }
            $filas[] = [$ok ? 'OK' : ($critico ? 'FALLA' : 'AVISO'), $punto, $detalle];
        };

        $revisar('APP_ENV=production', app()->isProduction(), 'Entorno: '.app()->environment());
        $revisar('APP_DEBUG=false', ! config('app.debug'), 'Con debug activo se muestran rutas, variables y consultas a cualquiera.');
        $revisar('APP_KEY definida', filled(config('app.key')), 'Cifra sesiones y campos sensibles.');
        $revisar('APP_URL con https', str_starts_with((string) config('app.url'), 'https://'), (string) config('app.url'));
        $revisar('Cookie de sesión segura', config('session.secure') === true, 'SESSION_SECURE_COOKIE=true.');
        $revisar('Sesión cifrada', config('session.encrypt') === true, 'SESSION_ENCRYPT=true.', false);
        $revisar('OTP_PEPPER largo', strlen((string) config('otp.pepper')) >= 32, 'Mínimo 32 caracteres y distinto al de desarrollo.');
        $revisar('Correo real', ! in_array(config('mail.default'), ['log', 'array'], true), 'MAIL_MAILER: '.config('mail.default'));
        $revisar('Remitente propio', ! str_contains((string) config('mail.from.address'), 'example.com'), (string) config('mail.from.address'));
        $revisar('Cola de correos', config('queue.default') !== 'sync', 'Los códigos de acceso de la app se envían por la cola: sin worker no llegan. QUEUE_CONNECTION: '.config('queue.default'));
        $revisar('IA sin simulador', ! config('asistente.habilitado') || config('asistente.driver') !== 'log', 'ASISTENTE_IA_DRIVER: '.config('asistente.driver'));
        $revisar('Acceso demo apagado', ! config('seguimiento.acceso_demo.habilitado'), 'ACCESO_DEMO=false.');
        $revisar('Registro público cerrado', ! config('panel.registro_abierto'), 'PANEL_REGISTRO_ABIERTO=false.');
        $revisar('Base de datos de servidor', config('database.default') !== 'sqlite', 'DB_CONNECTION: '.config('database.default'));
        $revisar('Registro sin detalle de depuración', config('logging.channels.'.config('logging.default').'.level', env('LOG_LEVEL')) !== 'debug', 'LOG_LEVEL=warning o superior.', false);

        $demo = User::query()->where('email', 'like', '%@example.com')->count();
        $revisar('Sin cuentas de demostración', $demo === 0, "Cuentas @example.com encontradas: {$demo}. Elimínalas antes de abrir.");

        $sinValidar = Profesional::query()->whereNull('validado_at')->count();
        $revisar('Fichas validadas', $sinValidar === 0, "Fichas sin validar: {$sinValidar} (no operan hasta validarse).", false);

        $supervisoresSin2fa = User::query()
            ->whereIn('id', Profesional::query()->where('es_supervisor', true)->pluck('user_id'))
            ->whereNull('two_factor_confirmed_at')->count();
        $revisar('Supervisores con 2FA', $supervisoresSin2fa === 0, "Supervisores sin autenticación en dos pasos: {$supervisoresSin2fa}.", false);

        $this->table(['Estado', 'Punto', 'Detalle'], $filas);

        if ($criticos > 0) {
            $this->error("Hay {$criticos} punto(s) crítico(s) por corregir antes de abrir el sistema.");

            return self::FAILURE;
        }

        $this->info('Sin puntos críticos pendientes.');

        return self::SUCCESS;
    }
}
