<?php

use App\Enums\EstadoCaso;
use App\Models\Caso;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Crea un usuario del panel con ficha profesional.
 */
function profesional(): User
{
    return Profesional::factory()->create()->user;
}

test('un usuario sin ficha profesional no puede hacer nada con casos', function () {
    $user = User::factory()->create();
    $caso = Caso::factory()->create();

    expect($user->can('viewAny', Caso::class))->toBeFalse()
        ->and($user->can('view', $caso))->toBeFalse()
        ->and($user->can('tomar', $caso))->toBeFalse();
});

test('un profesional ve la bandeja y los casos sin asignar', function () {
    $user = profesional();
    $caso = Caso::factory()->create();

    expect($user->can('viewAny', Caso::class))->toBeTrue()
        ->and($user->can('view', $caso))->toBeTrue();
});

test('un caso asignado lo ve solo su profesional', function () {
    $dueno = profesional();
    $otro = profesional();
    $caso = Caso::factory()->create(['asignado_a' => $dueno->id]);

    expect($dueno->can('view', $caso))->toBeTrue()
        ->and($otro->can('view', $caso))->toBeFalse();
});

test('solo se puede tomar un caso nuevo y sin asignar', function () {
    $user = profesional();
    $libre = Caso::factory()->create();
    $asignado = Caso::factory()->create(['asignado_a' => profesional()->id]);

    expect($user->can('tomar', $libre))->toBeTrue()
        ->and($user->can('tomar', $asignado))->toBeFalse();
});

test('solo el profesional asignado gestiona un caso abierto', function () {
    $dueno = profesional();
    $otro = profesional();
    $caso = Caso::factory()->create(['asignado_a' => $dueno->id]);

    expect($dueno->can('update', $caso))->toBeTrue()
        ->and($otro->can('update', $caso))->toBeFalse();
});

test('un caso cerrado ya no se puede gestionar', function () {
    $dueno = profesional();
    $caso = Caso::factory()->cerrado()->create(['asignado_a' => $dueno->id]);

    expect($dueno->can('update', $caso))->toBeFalse();
});

test('los casos no se crean ni se eliminan desde el panel', function () {
    $user = profesional();
    $caso = Caso::factory()->create(['asignado_a' => $user->id]);

    expect($user->can('create', Caso::class))->toBeFalse()
        ->and($user->can('delete', $caso))->toBeFalse();
});

test('el seguimiento solo se inicia en casos en contacto o derivados del profesional asignado', function () {
    $dueno = profesional();
    $enContacto = Caso::factory()->create(['asignado_a' => $dueno->id, 'estado' => EstadoCaso::EnContacto]);
    $enSeguimiento = Caso::factory()->create(['asignado_a' => $dueno->id, 'estado' => EstadoCaso::EnSeguimiento]);

    expect($dueno->can('iniciarSeguimiento', $enContacto))->toBeTrue()
        ->and($dueno->can('iniciarSeguimiento', $enSeguimiento))->toBeFalse()
        ->and(profesional()->can('iniciarSeguimiento', $enContacto))->toBeFalse();
});
