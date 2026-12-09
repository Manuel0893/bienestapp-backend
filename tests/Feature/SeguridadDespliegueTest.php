<?php

use App\Models\Caso;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('las respuestas llevan cabeceras de seguridad', function () {
    $this->get(route('login'))
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    // HSTS solo se envía por HTTPS.
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
});

test('una ficha sin validar no opera como profesional', function () {
    $sinValidar = Profesional::factory()->create(['validado_at' => null])->user;
    $valida = Profesional::factory()->create()->user;

    expect($sinValidar->profesional)->toBeNull()
        ->and($sinValidar->can('viewAny', Caso::class))->toBeFalse()
        ->and($valida->profesional)->not->toBeNull()
        ->and($valida->can('viewAny', Caso::class))->toBeTrue();
});

test('panel:crear-profesional crea la cuenta, valida la ficha y envía el enlace de contraseña', function () {
    Notification::fake();

    $this->artisan('panel:crear-profesional', [
        'email' => 'Nueva.Psicologa@Ejemplo.cl',
        'nombre' => 'Nueva Psicóloga',
        '--registro-sis' => 'SIS-000001',
        '--supervisor' => true,
    ])->assertSuccessful();

    $usuario = User::query()->where('email', 'nueva.psicologa@ejemplo.cl')->firstOrFail();

    expect($usuario->email_verified_at)->toBeNull()
        ->and($usuario->profesional)->not->toBeNull()
        ->and($usuario->profesional->es_supervisor)->toBeTrue();

    Notification::assertSentTo($usuario, ResetPassword::class);
});

test('panel:crear-profesional rechaza duplicados, falta de registro y correos inválidos', function () {
    User::factory()->create(['email' => 'ya@ejemplo.cl']);

    $this->artisan('panel:crear-profesional', ['email' => 'ya@ejemplo.cl', 'nombre' => 'X', '--registro-sis' => 'SIS-1'])->assertFailed();
    $this->artisan('panel:crear-profesional', ['email' => 'otra@ejemplo.cl', 'nombre' => 'X'])->assertFailed();
    $this->artisan('panel:crear-profesional', ['email' => 'no-es-correo', 'nombre' => 'X', '--registro-sis' => 'SIS-1'])->assertFailed();

    expect(User::query()->where('email', 'otra@ejemplo.cl')->exists())->toBeFalse();
});

test('--sin-validar deja la ficha sin validar', function () {
    Notification::fake();

    $this->artisan('panel:crear-profesional', ['email' => 'pendiente@ejemplo.cl', 'nombre' => 'Pendiente', '--sin-validar' => true])->assertSuccessful();

    $usuario = User::query()->where('email', 'pendiente@ejemplo.cl')->firstOrFail();

    expect(Profesional::query()->where('user_id', $usuario->id)->value('validado_at'))->toBeNull()
        ->and($usuario->profesional)->toBeNull();
});

test('elegir contraseña con el enlace del correo verifica el correo', function () {
    $usuario = User::factory()->unverified()->create();
    $token = Password::createToken($usuario);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $usuario->email,
        'password' => 'una-clave-larga-y-unica-123',
        'password_confirmation' => 'una-clave-larga-y-unica-123',
    ])->assertSessionHasNoErrors();

    expect($usuario->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('los correos de verificación y de contraseña salen en español', function () {
    $usuario = User::factory()->unverified()->create(['name' => 'Ana']);

    $verificar = (new VerifyEmail)->toMail($usuario);
    $restablecer = (new ResetPassword('token-de-prueba'))->toMail($usuario);

    expect($verificar->subject)->toStartWith('Verifica tu correo')
        ->and($verificar->actionText)->toBe('Verificar correo')
        ->and($restablecer->subject)->toStartWith('Elige tu contraseña')
        ->and($restablecer->actionUrl)->toContain('token-de-prueba');
});

test('correo:probar envía un mensaje de prueba', function () {
    $this->artisan('correo:probar', ['destino' => 'alguien@ejemplo.cl'])->assertSuccessful();
});

test('seguridad:verificar falla en un entorno inseguro y detecta cuentas de demostración', function () {
    User::factory()->create(['email' => 'profesional1@example.com']);

    $this->artisan('seguridad:verificar')
        ->expectsOutputToContain('crítico')
        ->assertFailed();
});
