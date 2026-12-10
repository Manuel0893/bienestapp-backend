<?php

use App\Enums\RolUsuario;
use App\Models\Caso;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('el comando crea al primer administrador sin ficha profesional y le envía el enlace', function () {
    Notification::fake();

    $this->artisan('panel:crear-administrador', ['email' => 'Admin@Example.com', 'nombre' => 'Admin Ficticio'])->assertSuccessful();

    $admin = User::query()->where('email', 'admin@example.com')->sole();

    expect($admin->rol)->toBe(RolUsuario::Administrador)
        ->and($admin->esAdministrador())->toBeTrue()
        ->and($admin->profesional)->toBeNull()
        ->and($admin->can('viewAny', Caso::class))->toBeFalse();

    Notification::assertSentTo($admin, ResetPassword::class);
});

test('el comando no crea un segundo administrador', function () {
    User::factory()->create(['rol' => RolUsuario::Administrador]);

    $this->artisan('panel:crear-administrador', ['email' => 'otro@example.com', 'nombre' => 'Otro Ficticio'])->assertFailed();

    $this->assertDatabaseMissing('users', ['email' => 'otro@example.com']);
});

test('administradores y supervisores sin 2FA son enviados a activarlo', function () {
    $admin = User::factory()->create(['rol' => RolUsuario::Administrador]);
    $supervisor = Profesional::factory()->supervisorSinDosFactores()->create()->user;

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('security.edit'));
    $this->actingAs($supervisor)->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

test('con el 2FA confirmado, administradores y supervisores entran al panel', function () {
    $admin = User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    $this->actingAs($supervisor)->get(route('dashboard'))->assertOk();
});

test('un profesional común no está obligado a usar 2FA', function () {
    $profesional = Profesional::factory()->create()->user;

    expect($profesional->requiereDosFactores())->toBeFalse();
    $this->actingAs($profesional)->get(route('dashboard'))->assertOk();
});

test('una cuenta desactivada no puede iniciar sesión', function () {
    $usuario = User::factory()->create(['desactivado_at' => now()]);

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);

    $this->assertGuest();
});

test('una cuenta activa inicia sesión y una desactivada con sesión abierta es expulsada', function () {
    $usuario = User::factory()->create();

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($usuario);

    $usuario->forceFill(['desactivado_at' => now()])->save();
    // En las pruebas el guard conserva al usuario ya cargado: se le obliga a volver a leerlo de la base.
    $this->app['auth']->forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('el dashboard de un administrador no trae datos de casos y lo identifica', function () {
    $admin = User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('es_administrador', true)
            ->where('resumen', null)
            ->where('es_supervisor', false));
});
