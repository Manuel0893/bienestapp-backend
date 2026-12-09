<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Enums\RolTurno;
use App\Models\Caso;
use App\Models\CasoEvento;
use App\Models\DestinoDerivacion;
use App\Models\Profesional;
use App\Models\Turno;
use App\Services\EstadisticasPanelService;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/** Crea un evento del caso con la fecha indicada (los timestamps no son asignables en masa). */
function eventoDeCasoEn(Caso $caso, string $tipo, CarbonInterface $fecha, ?DestinoDerivacion $destino = null): CasoEvento
{
    $evento = $caso->eventos()->create(['tipo' => $tipo, 'destino_id' => $destino?->id]);
    $evento->created_at = $fecha;
    $evento->save();

    return $evento;
}

test('solo los supervisores reciben el equipo y las estadisticas', function () {
    $comun = Profesional::factory()->create()->user;
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    $this->actingAs($comun)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('es_supervisor', false)->missing('equipo')->missing('estadisticas'));

    $this->actingAs($supervisor)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('es_supervisor', true)
            ->missing('equipo')
            ->loadDeferredProps(fn (Assert $cargado) => $cargado->has('equipo', 2)->has('estadisticas.semanas')));
});

test('el equipo muestra la carga de cada profesional y quien esta de guardia', function () {
    $lleno = Profesional::factory()->create(['limite_casos' => 2]);
    $libre = Profesional::factory()->create(['limite_casos' => 10]);
    Caso::factory()->count(2)->create(['estado' => EstadoCaso::EnContacto, 'nivel' => NivelCaso::Rojo, 'asignado_a' => $lleno->user_id]);
    Caso::factory()->create(['estado' => EstadoCaso::Cerrado, 'asignado_a' => $libre->user_id, 'cerrado_at' => now()]);
    $turno = Turno::create(['inicio' => now()->subHour(), 'fin' => now()->addHour()]);
    $turno->profesionales()->attach($lleno->id, ['rol' => RolTurno::Titular->value]);

    $equipo = app(EstadisticasPanelService::class)->equipo();

    expect($equipo)->toHaveCount(2)
        ->and($equipo[0])->toMatchArray(['nombre' => $lleno->user->name, 'abiertos' => 2, 'rojos' => 2, 'limite' => 2, 'en_guardia' => 'Titular'])
        ->and($equipo[1])->toMatchArray(['abiertos' => 0, 'rojos' => 0, 'en_guardia' => null]);
});

test('cuenta casos nuevos y cerrados dentro de la ventana y por semana', function () {
    $semanaPasada = now()->subWeek();
    Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'created_at' => now()]);
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'created_at' => $semanaPasada]);
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'created_at' => now()->subDays(90)]);
    Caso::factory()->create(['estado' => EstadoCaso::Cerrado, 'cerrado_at' => now()->subDay(), 'created_at' => now()->subDays(2)]);
    Caso::factory()->create(['estado' => EstadoCaso::Cerrado, 'cerrado_at' => now()->subDays(60), 'created_at' => now()->subDays(61)]);

    $datos = app(EstadisticasPanelService::class)->estadisticas();

    expect($datos['nuevos'])->toBe(3)
        ->and($datos['cerrados'])->toBe(1)
        ->and($datos['abiertos'])->toBe(3)
        ->and($datos['semanas'])->toHaveCount(config('panel.estadisticas_semanas'))
        ->and(collect($datos['semanas'])->sum(fn (array $s): int => $s['rojo'] + $s['amarillo']))->toBe(3);
});

test('el primer contacto promedia solo hasta la primera vez que se toma el caso, por nivel', function () {
    $base = now()->subDays(2);
    $rojo = Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'created_at' => $base]);
    eventoDeCasoEn($rojo, 'tomado', $base->copy()->addMinutes(10));
    eventoDeCasoEn($rojo, 'devuelto', $base->copy()->addMinutes(30));
    eventoDeCasoEn($rojo, 'tomado', $base->copy()->addMinutes(90));

    $otroRojo = Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'created_at' => $base]);
    eventoDeCasoEn($otroRojo, 'tomado', $base->copy()->addMinutes(20));

    Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'created_at' => $base]);

    $datos = app(EstadisticasPanelService::class)->estadisticas();

    expect($datos['primer_contacto_minutos'])->toBe(['rojo' => 15, 'amarillo' => null]);
});

test('las derivaciones se agrupan por destino de mas a menos', function () {
    $mutual = DestinoDerivacion::create(['nombre' => 'Mutual ficticia', 'tipo' => 'mutual', 'telefono' => null]);
    $linea = DestinoDerivacion::create(['nombre' => 'Línea ficticia', 'tipo' => 'linea_ayuda', 'telefono' => '131']);

    eventoDeCasoEn(Caso::factory()->create(), 'derivado', now()->subDay(), $linea);
    eventoDeCasoEn(Caso::factory()->create(), 'derivado', now()->subDay(), $linea);
    eventoDeCasoEn(Caso::factory()->create(), 'derivado', now()->subDay(), $mutual);
    eventoDeCasoEn(Caso::factory()->create(), 'derivado', now()->subDays(80), $mutual);

    expect(app(EstadisticasPanelService::class)->estadisticas()['derivaciones'])
        ->toBe([['destino' => 'Línea ficticia', 'total' => 2], ['destino' => 'Mutual ficticia', 'total' => 1]]);
});
