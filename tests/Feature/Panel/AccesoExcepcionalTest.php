<?php

use App\Enums\AccionCuenta;
use App\Enums\EstadoCaso;
use App\Enums\RolUsuario;
use App\Models\AccesoExcepcional;
use App\Models\AuditoriaCuenta;
use App\Models\Caso;
use App\Models\NotaClinica;
use App\Models\Profesional;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

const MOTIVO_VALIDO = 'Revisión solicitada por la institución de prevención por un reclamo.';

function adminConAcceso(): User
{
    $admin = User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);
    AccesoExcepcional::query()->create(['user_id' => $admin->id, 'motivo' => MOTIVO_VALIDO, 'vence_at' => now()->addHour()]);

    return $admin;
}

test('un administrador sin acceso abierto no ve casos', function () {
    $admin = User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);
    $caso = Caso::factory()->create();

    $this->actingAs($admin)->get(route('panel.casos.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('panel.casos.show', $caso))->assertForbidden();
});

test('abrir el acceso exige un motivo y queda auditado', function () {
    $admin = User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);

    $this->actingAs($admin)->post(route('panel.acceso-excepcional.store'), ['motivo' => 'corto'])->assertSessionHasErrors('motivo');
    expect(AccesoExcepcional::query()->count())->toBe(0);

    $this->actingAs($admin)->post(route('panel.acceso-excepcional.store'), ['motivo' => MOTIVO_VALIDO])
        ->assertRedirect(route('panel.casos.index'));

    $acceso = AccesoExcepcional::query()->sole();
    expect($acceso->motivo)->toBe(MOTIVO_VALIDO)
        ->and($acceso->vence_at->isFuture())->toBeTrue();
    $this->assertDatabaseHas('auditoria_cuentas', ['actor_id' => $admin->id, 'accion' => 'acceso_excepcional_abierto', 'detalle' => MOTIVO_VALIDO]);
});

test('con el acceso abierto el administrador ve los casos y cada consulta queda registrada', function () {
    $admin = adminConAcceso();
    $ajeno = Caso::factory()->create(['asignado_a' => Profesional::factory()->create()->user_id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($admin)->get(route('panel.casos.index'))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 1));

    $this->actingAs($admin)->get(route('panel.casos.show', $ajeno))->assertOk();

    $this->assertDatabaseHas('auditoria_cuentas', ['actor_id' => $admin->id, 'accion' => 'caso_consultado', 'detalle' => "Caso #{$ajeno->id} ({$ajeno->nivel->etiqueta()})"]);
});

test('el acceso excepcional es solo lectura y no entrega notas ni identidad', function () {
    $admin = adminConAcceso();
    $profesional = Profesional::factory()->create()->user;
    $caso = Caso::factory()->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnContacto]);
    NotaClinica::query()->create(['caso_id' => $caso->id, 'user_id' => $profesional->id, 'contenido' => 'Nota ficticia reservada']);

    $this->actingAs($admin)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notas', [])
            ->where('llamadas', [])
            ->where('orientaciones', []));

    $this->actingAs($admin)->post(route('panel.casos.notas.store', $caso), ['contenido' => 'Intento de nota'])->assertForbidden();
    $this->actingAs($admin)->post(route('panel.casos.identidad', $caso))->assertForbidden();
    $this->actingAs($admin)->post(route('panel.casos.cerrar', $caso), ['detalle' => 'x'])->assertForbidden();
    $this->actingAs($admin)->get(route('panel.registro.index'))->assertForbidden();

    expect(NotaClinica::query()->count())->toBe(1);
});

test('el acceso vence solo y se puede terminar antes', function () {
    $admin = adminConAcceso();
    $caso = Caso::factory()->create();

    $this->actingAs($admin)->get(route('panel.casos.show', $caso))->assertOk();

    $this->travel(61)->minutes();
    $this->actingAs($admin)->get(route('panel.casos.show', $caso))->assertForbidden();
});

test('terminar el acceso lo cierra y lo registra', function () {
    $admin = adminConAcceso();
    $caso = Caso::factory()->create();

    $this->actingAs($admin)->delete(route('panel.acceso-excepcional.destroy'))->assertRedirect(route('dashboard'));

    $this->actingAs($admin)->get(route('panel.casos.show', $caso))->assertForbidden();
    expect(AuditoriaCuenta::query()->latest('id')->first()->accion)->toBe(AccionCuenta::AccesoExcepcionalCerrado);
});

test('no se abre un segundo acceso mientras hay uno vigente', function () {
    $admin = adminConAcceso();

    $this->actingAs($admin)->post(route('panel.acceso-excepcional.store'), ['motivo' => MOTIVO_VALIDO])->assertSessionHasErrors('motivo');

    expect(AccesoExcepcional::query()->count())->toBe(1);
});

test('solo un administrador puede abrir el acceso excepcional', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    $this->actingAs($supervisor)->post(route('panel.acceso-excepcional.store'), ['motivo' => MOTIVO_VALIDO])->assertForbidden();
    $this->actingAs($supervisor)->delete(route('panel.acceso-excepcional.destroy'))->assertForbidden();

    expect(AccesoExcepcional::query()->count())->toBe(0);
});

test('el dashboard del administrador informa el estado del acceso', function () {
    $admin = User::factory()->withTwoFactor()->create(['rol' => RolUsuario::Administrador]);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('acceso_excepcional.vence_at', null)->where('acceso_excepcional.minutos', 60));

    AccesoExcepcional::query()->create(['user_id' => $admin->id, 'motivo' => MOTIVO_VALIDO, 'vence_at' => now()->addHour()]);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->whereNot('acceso_excepcional.vence_at', null));
});
