<?php

use App\Enums\AccionCuenta;
use App\Enums\RolUsuario;
use App\Models\AuditoriaCuenta;
use App\Models\Profesional;
use App\Models\User;
use App\Services\CuentaService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function administrador(): User
{
    return User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);
}

test('solo un administrador entra a usuarios y auditoría', function () {
    $profesional = Profesional::factory()->create()->user;
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    foreach ([$profesional, $supervisor] as $quien) {
        $this->actingAs($quien)->get(route('panel.usuarios.index'))->assertForbidden();
        $this->actingAs($quien)->get(route('panel.auditoria.index'))->assertForbidden();
    }

    $admin = administrador();

    // Lista a los tres: el profesional, el supervisor y el propio administrador.
    $this->actingAs($admin)->get(route('panel.usuarios.index'))
        ->assertInertia(fn (Assert $page) => $page->component('panel/usuarios/index')->has('usuarios', 3)->has('roles', 2));
    $this->actingAs($admin)->get(route('panel.auditoria.index'))->assertOk();
});

test('el administrador no accede a los casos ni a las métricas', function () {
    $admin = administrador();

    $this->actingAs($admin)->get(route('panel.casos.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('panel.metricas.index'))->assertForbidden();
});

test('crear un profesional deja la cuenta, la ficha, el enlace y la auditoría', function () {
    Notification::fake();
    $admin = administrador();

    $this->actingAs($admin)->post(route('panel.usuarios.store'), [
        'nombre' => 'Profesional Ficticio',
        'email' => 'Profe@Example.com',
        'rol' => 'profesional',
        'titulo' => 'Psicólogo/a',
        'registro_sis' => 'SIS-000001',
        'limite_casos' => 8,
        'es_supervisor' => true,
    ])->assertRedirect();

    $nuevo = User::query()->where('email', 'profe@example.com')->sole();
    $ficha = Profesional::query()->where('user_id', $nuevo->id)->sole();

    expect($nuevo->rol)->toBe(RolUsuario::Profesional)
        ->and($ficha->es_supervisor)->toBeTrue()
        ->and($ficha->limite_casos)->toBe(8)
        ->and($ficha->validado_at)->not->toBeNull();

    Notification::assertSentTo($nuevo, ResetPassword::class);
    $this->assertDatabaseHas('auditoria_cuentas', ['actor_id' => $admin->id, 'objetivo_id' => $nuevo->id, 'accion' => 'creada']);
});

test('crear un administrador no crea ficha profesional', function () {
    Notification::fake();

    $this->actingAs(administrador())->post(route('panel.usuarios.store'), [
        'nombre' => 'Otro Admin', 'email' => 'otro-admin@example.com', 'rol' => 'administrador',
    ])->assertRedirect();

    $nuevo = User::query()->where('email', 'otro-admin@example.com')->sole();

    expect($nuevo->esAdministrador())->toBeTrue()
        ->and(Profesional::query()->where('user_id', $nuevo->id)->exists())->toBeFalse();
});

test('crear una cuenta valida los datos', function () {
    $admin = administrador();
    User::factory()->create(['email' => 'existe@example.com']);

    $this->actingAs($admin)->post(route('panel.usuarios.store'), [
        'nombre' => 'Sin registro', 'email' => 'existe@example.com', 'rol' => 'profesional',
    ])->assertSessionHasErrors(['email', 'registro_sis']);

    $this->actingAs($admin)->post(route('panel.usuarios.store'), [
        'nombre' => 'Rol inventado', 'email' => 'nuevo@example.com', 'rol' => 'jefe',
    ])->assertSessionHasErrors('rol');

    expect(User::query()->count())->toBe(2);
});

test('un profesional no puede crear cuentas', function () {
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($profesional)->post(route('panel.usuarios.store'), [
        'nombre' => 'Intruso', 'email' => 'intruso@example.com', 'rol' => 'administrador',
    ])->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
});

test('desactivar y reactivar una cuenta queda en la auditoría con su motivo', function () {
    $admin = administrador();
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($admin)->post(route('panel.usuarios.desactivar', $profesional), ['detalle' => 'Dejó el equipo'])->assertRedirect();
    expect($profesional->fresh()->estaActiva())->toBeFalse();

    $this->actingAs($admin)->post(route('panel.usuarios.reactivar', $profesional))->assertRedirect();
    expect($profesional->fresh()->estaActiva())->toBeTrue();

    expect(AuditoriaCuenta::query()->where('objetivo_id', $profesional->id)->orderBy('id')->get()->pluck('accion')->all())
        ->toBe([AccionCuenta::Desactivada, AccionCuenta::Reactivada])
        ->and(AuditoriaCuenta::query()->first()->detalle)->toBe('Dejó el equipo');
});

test('un administrador no puede desactivar su propia cuenta', function () {
    $admin = administrador();

    $this->actingAs($admin)->post(route('panel.usuarios.desactivar', $admin))->assertSessionHasErrors('accion');

    expect($admin->fresh()->estaActiva())->toBeTrue();
});

test('no se puede desactivar al único administrador activo', function () {
    $unico = administrador();
    $desactivado = administrador();
    $desactivado->forceFill(['desactivado_at' => now()])->save();

    // Quien actúa es un administrador desactivado (no llegaría por la web): se prueba directo con el servicio.
    expect(fn () => app(CuentaService::class)->desactivar($desactivado, $unico, null))
        ->toThrow(DomainException::class, 'único administrador');

    expect($unico->fresh()->estaActiva())->toBeTrue();
});

test('otorgar y retirar supervisor solo funciona en cuentas con ficha', function () {
    $admin = administrador();
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($admin)->post(route('panel.usuarios.supervisor.otorgar', $profesional))->assertRedirect();
    expect($profesional->fichaProfesional->fresh()->es_supervisor)->toBeTrue();

    $this->actingAs($admin)->delete(route('panel.usuarios.supervisor.retirar', $profesional))->assertRedirect();
    expect($profesional->fichaProfesional->fresh()->es_supervisor)->toBeFalse();

    $this->actingAs($admin)->post(route('panel.usuarios.supervisor.otorgar', $admin))->assertSessionHasErrors('accion');

    expect(AuditoriaCuenta::query()->pluck('accion')->all())
        ->toBe([AccionCuenta::SupervisorOtorgado, AccionCuenta::SupervisorRetirado]);
});

test('restablecer el 2FA borra el segundo factor y lo registra', function () {
    $admin = administrador();
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    expect($supervisor->two_factor_confirmed_at)->not->toBeNull();

    $this->actingAs($admin)->post(route('panel.usuarios.restablecer-2fa', $supervisor), ['detalle' => 'Perdió el teléfono'])->assertRedirect();

    $supervisor->refresh();
    expect($supervisor->two_factor_confirmed_at)->toBeNull()
        ->and($supervisor->two_factor_secret)->toBeNull();

    // Sin 2FA, un supervisor vuelve a ser enviado a configurarlo.
    $this->actingAs($supervisor)->get(route('dashboard'))->assertRedirect(route('security.edit'));
    $this->assertDatabaseHas('auditoria_cuentas', ['objetivo_id' => $supervisor->id, 'accion' => 'dos_factores_restablecidos', 'detalle' => 'Perdió el teléfono']);
});

test('reenviar la invitación manda el enlace y queda registrado', function () {
    Notification::fake();
    $admin = administrador();
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($admin)->post(route('panel.usuarios.reenviar-invitacion', $profesional))->assertRedirect();

    Notification::assertSentTo($profesional, ResetPassword::class);
    $this->assertDatabaseHas('auditoria_cuentas', ['objetivo_id' => $profesional->id, 'accion' => 'invitacion_reenviada']);
});

test('la auditoría lista las acciones más recientes primero', function () {
    $admin = administrador();
    $profesional = Profesional::factory()->create()->user;
    $this->actingAs($admin)->post(route('panel.usuarios.desactivar', $profesional));
    $this->actingAs($admin)->post(route('panel.usuarios.reactivar', $profesional));

    $this->actingAs($admin)->get(route('panel.auditoria.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('registros.data', 2)
            ->where('registros.data.0.accion', 'reactivada')
            ->where('registros.data.0.actor', $admin->name)
            ->where('registros.data.1.accion', 'desactivada'));
});
