<?php

namespace App\Providers;

use App\Contracts\ProveedorIa;
use App\Models\Identidad;
use App\Models\User;
use App\Services\Ia\BedrockProveedorIa;
use App\Services\Ia\LogProveedorIa;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // La IA: el driver "log" es un simulado y no puede usarse en producción.
        $this->app->bind(ProveedorIa::class, function (): ProveedorIa {
            $driver = config('asistente.driver');

            if ($driver === 'log' && app()->isProduction()) {
                throw new \RuntimeException('El driver de IA "log" no puede usarse en producción.');
            }

            return match ($driver) {
                'log' => new LogProveedorIa,
                'bedrock' => $this->crearProveedorBedrock(),
                default => throw new \RuntimeException("Driver de IA desconocido: {$driver}."),
            };
        });
    }

    private function crearProveedorBedrock(): BedrockProveedorIa
    {
        $config = config('asistente.bedrock');

        if (blank($config['modelo']) || blank($config['api_key'])) {
            throw new \RuntimeException('Falta BEDROCK_MODEL_ID o AWS_BEARER_TOKEN_BEDROCK para usar Bedrock.');
        }

        return new BedrockProveedorIa($config['region'], $config['modelo'], $config['api_key'], $config['timeout'], $config['max_tokens']);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureOtpRateLimiting();
        $this->configureCorreosEnEspanol();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // En producción todos los enlaces generados (correos incluidos) usan https.
        if (app()->isProduction()) {
            URL::forceHttps();
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Correos de verificación y de restablecer contraseña, en español y con el nombre del sistema.
     * `toMailUsing` reemplaza la plantilla en inglés que trae Laravel.
     */
    protected function configureCorreosEnEspanol(): void
    {
        VerifyEmail::toMailUsing(fn (User $usuario, string $url): MailMessage => (new MailMessage)
            ->subject('Verifica tu correo · '.config('app.name'))
            ->greeting('Hola, '.$usuario->name)
            ->line('Para activar tu acceso a '.config('app.name').', verifica tu correo electrónico.')
            ->action('Verificar correo', $url)
            ->line('El enlace vence en '.config('auth.verification.expire', 60).' minutos.')
            ->line('Si no esperabas este mensaje, puedes ignorarlo: no se hará ningún cambio.')
            ->salutation('Equipo '.config('app.name')));

        ResetPassword::toMailUsing(fn (User $usuario, string $token): MailMessage => (new MailMessage)
            ->subject('Elige tu contraseña · '.config('app.name'))
            ->greeting('Hola, '.$usuario->name)
            ->line('Recibimos una solicitud para elegir o restablecer la contraseña de tu cuenta.')
            ->action('Elegir contraseña', url(route('password.reset', [
                'token' => $token,
                'email' => $usuario->getEmailForPasswordReset(),
            ], false)))
            ->line('El enlace vence en '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutos.')
            ->line('Si no lo solicitaste, ignora este mensaje: tu contraseña no cambiará.')
            ->salutation('Equipo '.config('app.name')));
    }

    /**
     * Límites de intentos del login por OTP: uno por correo y otro por IP, para frenar
     * el abuso desde un mismo número (spam de SMS) y desde una misma conexión.
     * Un límite es una "llave" (`by`) con un máximo de peticiones en una ventana de tiempo.
     */
    protected function configureOtpRateLimiting(): void
    {
        RateLimiter::for('otp-solicitar', fn (Request $request): array => [
            Limit::perMinutes(config('otp.minutos_correo'), config('otp.solicitudes_por_correo'))
                ->by('otp-correo:'.$this->huellaDeCorreo($request)),
            Limit::perHour(config('otp.solicitudes_por_ip'))->by('otp-ip:'.$request->ip()),
        ]);

        RateLimiter::for('otp-verificar', fn (Request $request): array => [
            Limit::perMinutes(15, config('otp.verificaciones_por_correo'))
                ->by('otp-ver-correo:'.$this->huellaDeCorreo($request)),
            Limit::perHour(config('otp.verificaciones_por_ip'))->by('otp-ver-ip:'.$request->ip()),
        ]);
    }

    /**
     * Hash del correo de la petición, para no guardar la dirección en la caché de límites.
     */
    private function huellaDeCorreo(Request $request): string
    {
        $correo = (string) $request->input('correo', '');

        return $correo === '' ? 'sin-correo' : Identidad::hashDeCorreo($correo);
    }
}
