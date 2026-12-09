<?php

use App\Enums\EstadoCaso;
use App\Enums\RolTurno;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Comuna;
use App\Models\DestinoDerivacion;
use App\Models\Profesional;
use App\Models\Turno;
use App\Models\User;
use App\Services\DerivacionService;
use App\Services\ProfesionalService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('enGuardia devuelve solo a quienes tienen un turno vigente con ese rol', function () {
    $titular = Profesional::factory()->create();
    $respaldo = Profesional::factory()->create();
    $fueraDeTurno = Profesional::factory()->create();

    $turno = Turno::create(['inicio' => now()->subHour(), 'fin' => now()->addHour()]);
    $turnoPasado = Turno::create(['inicio' => now()->subDays(2), 'fin' => now()->subDay()]);

    $turno->profesionales()->attach($titular->id, ['rol' => RolTurno::Titular->value]);
    $turno->profesionales()->attach($respaldo->id, ['rol' => RolTurno::Respaldo->value]);
    $turnoPasado->profesionales()->attach($fueraDeTurno->id, ['rol' => RolTurno::Titular->value]);

    $servicio = app(ProfesionalService::class);

    expect($servicio->enGuardia()->pluck('id')->all())->toBe([$titular->id])
        ->and($servicio->enGuardia(RolTurno::Respaldo)->pluck('id')->all())->toBe([$respaldo->id]);
});

test('tieneCupo compara los casos abiertos con el límite', function () {
    $user = User::factory()->create();
    Profesional::factory()->create(['user_id' => $user->id, 'limite_casos' => 2]);
    $servicio = app(ProfesionalService::class);

    Caso::factory()->create(['asignado_a' => $user->id, 'estado' => EstadoCaso::EnContacto]);
    Caso::factory()->cerrado()->create(['asignado_a' => $user->id]);

    expect($servicio->tieneCupo($user))->toBeTrue();

    Caso::factory()->create(['asignado_a' => $user->id, 'estado' => EstadoCaso::EnSeguimiento]);

    expect($servicio->tieneCupo($user))->toBeFalse()
        ->and($servicio->tieneCupo(User::factory()->create()))->toBeFalse();
});

test('destinosSugeridos incluye los nacionales y los de la comuna, y excluye los de otras', function () {
    $comuna = Comuna::factory()->create();
    $otraComuna = Comuna::factory()->create();

    $mutual = DestinoDerivacion::create(['nombre' => 'Mutual', 'tipo' => 'mutual']);
    $linea = DestinoDerivacion::create(['nombre' => 'Línea de ayuda', 'tipo' => 'linea_ayuda']);
    $cesfamLocal = DestinoDerivacion::create(['nombre' => 'CESFAM local', 'tipo' => 'red_publica']);
    $cesfamAjeno = DestinoDerivacion::create(['nombre' => 'CESFAM ajeno', 'tipo' => 'red_publica']);
    $cesfamLocal->comunas()->attach($comuna->id);
    $cesfamAjeno->comunas()->attach($otraComuna->id);

    $caso = Caso::factory()->for(AppUser::factory()->create(['comuna_id' => $comuna->id]))->create();

    $ids = app(DerivacionService::class)->destinosSugeridos($caso)->pluck('id')->all();

    expect($ids)->toContain($mutual->id, $linea->id, $cesfamLocal->id)
        ->not->toContain($cesfamAjeno->id);
});
