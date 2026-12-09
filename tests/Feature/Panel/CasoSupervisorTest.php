<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/** Caso cerrado que tuvo asignado a un profesional. */
function supervisorCasoCerrado(array $atributos = []): Caso
{
    return Caso::factory()->create([
        'nivel' => NivelCaso::Amarillo,
        'estado' => EstadoCaso::Cerrado,
        'asignado_a' => Profesional::factory()->create()->user_id,
        'cerrado_at' => now(),
        ...$atributos,
    ]);
}

test('un supervisor reabre un caso cerrado y vuelve a la bandeja sin asignar', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $caso = supervisorCasoCerrado();

    $this->actingAs($supervisor)->post(route('panel.casos.reabrir', $caso), ['detalle' => 'Nueva información'])->assertRedirect();

    $caso->refresh();
    $evento = $caso->eventos()->where('tipo', 'reabierto')->sole();

    expect($caso->estado)->toBe(EstadoCaso::Nuevo)
        ->and($caso->asignado_a)->toBeNull()
        ->and($caso->cerrado_at)->toBeNull()
        ->and($evento->user_id)->toBe($supervisor->id)
        ->and($evento->detalle)->toBe('Nueva información');
});

test('no se reabre si la persona ya tiene otro caso abierto, si el caso no esta cerrado ni si eliminó su cuenta', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    $conOtroAbierto = supervisorCasoCerrado();
    Caso::factory()->for($conOtroAbierto->appUser)->create(['estado' => EstadoCaso::Nuevo]);
    $this->actingAs($supervisor)->post(route('panel.casos.reabrir', $conOtroAbierto))->assertSessionHasErrors('accion');
    expect($conOtroAbierto->fresh()->estado)->toBe(EstadoCaso::Cerrado);

    $eliminada = supervisorCasoCerrado();
    $eliminada->appUser->delete();
    $this->actingAs($supervisor)->post(route('panel.casos.reabrir', $eliminada))->assertSessionHasErrors('accion');

    $abierto = Caso::factory()->create(['estado' => EstadoCaso::Nuevo]);
    $this->actingAs($supervisor)->post(route('panel.casos.reabrir', $abierto))->assertForbidden();
});

test('un profesional comun no puede reabrir ni reasignar', function () {
    $comun = Profesional::factory()->create()->user;
    $destino = Profesional::factory()->create()->user;
    $cerrado = supervisorCasoCerrado();
    $abierto = Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $comun->id]);

    $this->actingAs($comun)->post(route('panel.casos.reabrir', $cerrado))->assertForbidden();
    $this->actingAs($comun)->post(route('panel.casos.reasignar', $abierto), ['profesional_id' => $destino->id])->assertForbidden();
});

test('un supervisor reasigna un caso en curso y queda el historial', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $origen = Profesional::factory()->create()->user;
    $destino = Profesional::factory()->create()->user;
    $caso = Caso::factory()->create(['estado' => EstadoCaso::EnSeguimiento, 'asignado_a' => $origen->id]);

    $this->actingAs($supervisor)->post(route('panel.casos.reasignar', $caso), ['profesional_id' => $destino->id, 'detalle' => 'Vacaciones'])->assertRedirect();

    $evento = $caso->eventos()->where('tipo', 'reasignado')->sole();

    expect($caso->fresh()->asignado_a)->toBe($destino->id)
        ->and($caso->fresh()->estado)->toBe(EstadoCaso::EnSeguimiento)
        ->and($evento->user_id)->toBe($supervisor->id)
        ->and($evento->detalle)->toContain($origen->name)->toContain($destino->name)->toContain('Vacaciones');
});

test('reasignar un caso nuevo sin asignar lo deja en contacto', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $destino = Profesional::factory()->create()->user;
    $caso = Caso::factory()->create(['estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);

    $this->actingAs($supervisor)->post(route('panel.casos.reasignar', $caso), ['profesional_id' => $destino->id])->assertRedirect();

    expect($caso->fresh()->estado)->toBe(EstadoCaso::EnContacto)->and($caso->fresh()->asignado_a)->toBe($destino->id);
});

test('no se reasigna a alguien sin cupo, al mismo profesional, a un usuario sin ficha ni un caso cerrado', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $origen = Profesional::factory()->create()->user;
    $lleno = Profesional::factory()->create(['limite_casos' => 1]);
    Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $lleno->user_id]);
    $caso = Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $origen->id]);

    $this->actingAs($supervisor)->post(route('panel.casos.reasignar', $caso), ['profesional_id' => $lleno->user_id])->assertSessionHasErrors('accion');
    $this->actingAs($supervisor)->post(route('panel.casos.reasignar', $caso), ['profesional_id' => $origen->id])->assertSessionHasErrors('accion');
    $this->actingAs($supervisor)->post(route('panel.casos.reasignar', $caso), ['profesional_id' => User::factory()->create()->id])->assertSessionHasErrors('profesional_id');
    $this->actingAs($supervisor)->post(route('panel.casos.reasignar', supervisorCasoCerrado()), ['profesional_id' => $origen->id])->assertForbidden();

    expect($caso->fresh()->asignado_a)->toBe($origen->id);
});

test('los supervisores ven todos los casos pero no las notas clinicas ajenas', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $comun = Profesional::factory()->create()->user;
    $ajeno = Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $comun->id]);
    $ajeno->notas()->create(['user_id' => $comun->id, 'contenido' => 'Nota ficticia reservada']);

    $this->actingAs($supervisor)->get(route('panel.casos.index'))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 1));

    $this->actingAs($supervisor)->get(route('panel.casos.show', $ajeno))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('caso.puede_reasignar', true)
            ->where('notas', [])
            ->has('candidatos'));

    // Un profesional común sigue sin ver casos ajenos.
    $this->actingAs(Profesional::factory()->create()->user)->get(route('panel.casos.show', $ajeno))->assertForbidden();
});

test('los candidatos excluyen al asignado y muestran la carga', function () {
    $supervisor = Profesional::factory()->supervisor()->create();
    $origen = Profesional::factory()->create();
    $caso = Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $origen->user_id]);
    Caso::factory()->for(AppUser::factory())->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $supervisor->user_id]);

    $this->actingAs($supervisor->user)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->has('candidatos', 1)
            ->where('candidatos.0.id', $supervisor->user_id)
            ->where('candidatos.0.abiertos', 1));
});
