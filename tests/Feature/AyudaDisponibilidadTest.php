<?php

use App\Enums\EstadoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Profesional;
use App\Services\AyudaService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Sábado a mediodía: fuera de la jornada por defecto (lunes a viernes).
    $this->travelTo('2027-03-13 12:00:00');
    config(['seguimiento.ayuda_solo_en_jornada' => true]);
});

test('fuera de la jornada la ayuda no esta disponible sin caso ni habilitacion', function () {
    $persona = AppUser::factory()->create();

    expect(app(AyudaService::class)->estaDisponible($persona))->toBeFalse();
});

test('con un caso abierto la ayuda esta disponible fuera de la jornada', function () {
    $persona = AppUser::factory()->create();
    Caso::factory()->for($persona)->create();

    expect(app(AyudaService::class)->estaDisponible($persona))->toBeTrue();
});

test('un caso cerrado no habilita la ayuda', function () {
    $persona = AppUser::factory()->create();
    Caso::factory()->for($persona)->create(['estado' => EstadoCaso::Cerrado, 'cerrado_at' => now()]);

    expect(app(AyudaService::class)->estaDisponible($persona))->toBeFalse();
});

test('la habilitacion manual vale hasta su fecha', function () {
    $persona = AppUser::factory()->create(['ayuda_habilitada_hasta' => now()->addHours(2)]);

    expect(app(AyudaService::class)->estaDisponible($persona))->toBeTrue();

    $this->travel(3)->hours();

    expect(app(AyudaService::class)->estaDisponible($persona->fresh()))->toBeFalse();
});

test('el profesional asignado habilita la ayuda y queda en la linea de tiempo', function () {
    $profesional = Profesional::factory()->create()->user;
    $persona = AppUser::factory()->create();
    $caso = Caso::factory()->for($persona)->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($profesional)
        ->post(route('panel.casos.habilitar-ayuda', $caso), ['horas' => 24])
        ->assertRedirect();

    expect($persona->fresh()->ayuda_habilitada_hasta->toDateTimeString())->toBe(now()->addHours(24)->toDateTimeString())
        ->and($caso->eventos()->where('tipo', 'ayuda_habilitada')->count())->toBe(1);
});

test('no habilita la ayuda quien no es el asignado ni con horas fuera de las opciones', function () {
    $profesional = Profesional::factory()->create()->user;
    $persona = AppUser::factory()->create();
    $caso = Caso::factory()->for($persona)->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs(Profesional::factory()->create()->user)
        ->post(route('panel.casos.habilitar-ayuda', $caso), ['horas' => 24])
        ->assertForbidden();

    $this->actingAs($profesional)
        ->post(route('panel.casos.habilitar-ayuda', $caso), ['horas' => 999])
        ->assertSessionHasErrors('horas');

    expect($persona->fresh()->ayuda_habilitada_hasta)->toBeNull();
});
