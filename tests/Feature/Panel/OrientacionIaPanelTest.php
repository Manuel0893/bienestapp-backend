<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Enums\NivelOrientacion;
use App\Models\Caso;
use App\Models\OrientacionIa;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/** Caso con una orientación pendiente, asignado al profesional indicado (o sin asignar). */
function iaPanelCaso(?User $profesional = null, NivelCaso $nivel = NivelCaso::Amarillo, NivelOrientacion $sugerido = NivelOrientacion::Amarillo): array
{
    $caso = Caso::factory()->create([
        'nivel' => $nivel,
        'estado' => $profesional ? EstadoCaso::EnContacto : EstadoCaso::Nuevo,
        'asignado_a' => $profesional?->id,
    ]);

    $orientacion = OrientacionIa::factory()->create(['caso_id' => $caso->id, 'nivel_sugerido' => $sugerido]);

    return [$caso, $orientacion];
}

test('el profesional asignado ve las orientaciones del caso', function () {
    $user = Profesional::factory()->create()->user;
    [$caso] = iaPanelCaso($user);

    $this->actingAs($user)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/casos/show')
            ->has('orientaciones', 1, fn (Assert $o) => $o
                ->where('nivel_sugerido', 'amarillo')
                ->where('estado_revision', 'pendiente')
                ->where('sugiere_subir', false)
                ->etc()));
});

test('avisa cuando la IA sugiere un nivel más grave que el del caso', function () {
    $user = Profesional::factory()->create()->user;
    [$caso] = iaPanelCaso($user, NivelCaso::Amarillo, NivelOrientacion::Rojo);

    $this->actingAs($user)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page->where('orientaciones.0.sugiere_subir', true));
});

test('quien no es el asignado no recibe las orientaciones, ni siquiera un supervisor', function () {
    $supervisor = Profesional::factory()->create(['es_supervisor' => true])->user;
    $otro = Profesional::factory()->create()->user;
    [$caso] = iaPanelCaso(Profesional::factory()->create()->user);
    [$sinAsignar] = iaPanelCaso();

    foreach ([[$supervisor, $caso], [$otro, $sinAsignar]] as [$quien, $cual]) {
        $this->actingAs($quien)->get(route('panel.casos.show', $cual))
            ->assertInertia(fn (Assert $page) => $page->where('orientaciones', []));
    }
});

test('el asignado confirma la orientación y queda quién la revisó', function () {
    $user = Profesional::factory()->create()->user;
    [, $orientacion] = iaPanelCaso($user);

    $this->actingAs($user)
        ->post(route('panel.orientaciones.revision', $orientacion), ['decision' => 'confirmada'])
        ->assertRedirect();

    $orientacion->refresh();

    expect($orientacion->estado_revision->value)->toBe('confirmada')
        ->and($orientacion->revisada_por)->toBe($user->id)
        ->and($orientacion->revisada_at)->not->toBeNull();
});

test('el asignado puede descartarla', function () {
    $user = Profesional::factory()->create()->user;
    [, $orientacion] = iaPanelCaso($user);

    $this->actingAs($user)->post(route('panel.orientaciones.revision', $orientacion), ['decision' => 'descartada'])->assertRedirect();

    expect($orientacion->fresh()->estado_revision->value)->toBe('descartada');
});

test('una orientación ya revisada no se puede cambiar', function () {
    $user = Profesional::factory()->create()->user;
    [, $orientacion] = iaPanelCaso($user);

    $this->actingAs($user)->post(route('panel.orientaciones.revision', $orientacion), ['decision' => 'confirmada']);
    $this->actingAs($user)->post(route('panel.orientaciones.revision', $orientacion), ['decision' => 'descartada'])
        ->assertSessionHasErrors('accion');

    expect($orientacion->fresh()->estado_revision->value)->toBe('confirmada');
});

test('la decisión debe ser confirmar o descartar', function () {
    $user = Profesional::factory()->create()->user;
    [, $orientacion] = iaPanelCaso($user);

    $this->actingAs($user)->post(route('panel.orientaciones.revision', $orientacion), ['decision' => 'pendiente'])
        ->assertSessionHasErrors('decision');
    $this->actingAs($user)->post(route('panel.orientaciones.revision', $orientacion), [])
        ->assertSessionHasErrors('decision');
});

test('quien no es el profesional asignado no puede revisar', function () {
    $supervisor = Profesional::factory()->create(['es_supervisor' => true])->user;
    $otro = Profesional::factory()->create()->user;
    [, $deOtro] = iaPanelCaso(Profesional::factory()->create()->user);
    [, $sinAsignar] = iaPanelCaso();

    $this->actingAs($supervisor)->post(route('panel.orientaciones.revision', $deOtro), ['decision' => 'confirmada'])->assertForbidden();
    $this->actingAs($otro)->post(route('panel.orientaciones.revision', $sinAsignar), ['decision' => 'confirmada'])->assertForbidden();

    expect($deOtro->fresh()->estado_revision->value)->toBe('pendiente');
});

test('un usuario sin ficha profesional no puede revisar', function () {
    [, $orientacion] = iaPanelCaso(Profesional::factory()->create()->user);

    $this->actingAs(User::factory()->create())
        ->post(route('panel.orientaciones.revision', $orientacion), ['decision' => 'confirmada'])
        ->assertForbidden();
});
