<?php

use App\Enums\EstadoCheckIn;
use App\Enums\NivelCaso;
use App\Enums\TipoEventoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Profesional;
use App\Services\MetricasPilotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/** Busca una métrica por su id en el informe. */
function metrica(array $informe, string $id): array
{
    return collect($informe['metricas'])->firstWhere('id', $id);
}

/** Crea N personas inscritas el lunes 7 de diciembre de 2026 (fecha ficticia fija). */
function inscritas(int $cantidad): void
{
    AppUser::factory()->count($cantidad)->create(['created_at' => '2026-12-07 08:00:00']);
}

beforeEach(function () {
    // Miércoles 9 de diciembre de 2026, a mediodía: lunes a miércoles ya transcurrieron.
    $this->travelTo('2026-12-09 12:00:00');
});

test('con menos de 5 personas el valor se oculta y la nota no filtra cifras', function () {
    inscritas(4);
    AppUser::all()->each(fn (AppUser $u) => CheckIn::factory()->for($u)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => '2026-12-07 10:00:00']));

    $u1 = metrica(app(MetricasPilotoService::class)->calcular(now()->subDays(2), now()), 'U1');

    expect($u1['estado'])->toBe('suprimida')
        ->and($u1['valor'])->toBeNull()
        ->and($u1['personas'])->toBeNull()
        ->and($u1['nota'])->not->toMatch('/\d+ de \d+/');
});

test('U1 calcula respondidos sobre días laborales y cuenta la respuesta tardía', function () {
    inscritas(5);
    $personas = AppUser::all();

    // Lunes y martes respondidos por todas (3 días laborales en el período: lun, mar, mié).
    foreach ($personas as $persona) {
        foreach (['2026-12-07', '2026-12-08'] as $dia) {
            CheckIn::factory()->for($persona)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => "$dia 10:00:00"]);
        }
    }

    // Una persona omitió el martes pero respondió tarde: el día sigue contando como respondido.
    CheckIn::factory()->for($personas->first())->create(['estado' => EstadoCheckIn::Omitido, 'registrado_at' => '2026-12-08 23:55:00']);

    $u1 = metrica(app(MetricasPilotoService::class)->calcular(now()->subDays(2), now()), 'U1');

    // 5 personas × 2 días respondidos de 3 laborales = 66,7 %.
    expect($u1['estado'])->toBe('ok')
        ->and($u1['valor'])->toBe(66.7)
        ->and($u1['cumple'])->toBeTrue()
        ->and($u1['personas'])->toBe(5)
        ->and($u1['nota'])->toContain('1 fueron respuestas tardías');
});

test('R1 mide los minutos de jornada hasta el primer contacto en un rojo', function () {
    inscritas(5);
    $personas = AppUser::all();

    // Dos rojos abiertos el lunes 10:00: uno tomado a los 20 min (cumple) y otro a las 2 h (no cumple).
    foreach ([20, 120] as $indice => $minutos) {
        $caso = Caso::factory()->create([
            'app_user_id' => $personas[$indice]->id,
            'nivel' => NivelCaso::Rojo,
            'abierto_at' => '2026-12-07 10:00:00',
        ]);
        DB::table('caso_eventos')->insert([
            'caso_id' => $caso->id, 'tipo' => TipoEventoCaso::Tomado->value,
            'created_at' => now()->setDate(2026, 12, 7)->setTime(10, 0)->addMinutes($minutos), 'updated_at' => now(),
        ]);
    }

    $informe = app(MetricasPilotoService::class)->calcular(now()->subDays(2), now());

    // Solo 2 personas distintas: el resultado queda oculto por la regla de grupos pequeños.
    expect(metrica($informe, 'R1')['estado'])->toBe('suprimida');

    foreach ([2, 3, 4] as $i) {
        $caso = Caso::factory()->create(['app_user_id' => $personas[$i]->id, 'nivel' => NivelCaso::Rojo, 'abierto_at' => '2026-12-07 10:00:00']);
        DB::table('caso_eventos')->insert([
            'caso_id' => $caso->id, 'tipo' => TipoEventoCaso::Tomado->value,
            'created_at' => '2026-12-07 10:10:00', 'updated_at' => now(),
        ]);
    }

    $r1 = metrica(app(MetricasPilotoService::class)->calcular(now()->subDays(2), now()), 'R1');

    // 4 de 5 rojos dentro de 30 minutos.
    expect($r1['estado'])->toBe('ok')->and($r1['valor'])->toBe(80.0)->and($r1['cumple'])->toBeFalse();
});

test('E1, E3 y E4 salen como pendientes hasta construir C1, C4 y C2', function () {
    $informe = app(MetricasPilotoService::class)->calcular(now()->subDays(2), now());

    foreach (['E1', 'E3', 'E4'] as $id) {
        expect(metrica($informe, $id)['estado'])->toBe('pendiente');
    }
});

test('el informe nunca incluye datos que identifiquen a una persona', function () {
    inscritas(6);
    AppUser::all()->each(fn (AppUser $u) => CheckIn::factory()->for($u)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => '2026-12-07 10:00:00']));
    $alias = AppUser::first()->alias;
    $codigo = AppUser::first()->codigo_interno;

    $json = json_encode(app(MetricasPilotoService::class)->calcular(now()->subDays(2), now()));

    expect($json)->not->toContain($codigo)
        ->and($json)->not->toContain('codigo_interno')
        ->and($json)->not->toContain('app_user_id');

    if ($alias !== null) {
        expect($json)->not->toContain($alias);
    }
});

test('solo un supervisor ve las métricas del piloto', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($supervisor)->get(route('panel.metricas.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('panel/metricas/index')
            ->has('informe.metricas', 11)
            ->has('informe.series.casos_semanales'));

    $this->actingAs($profesional)->get(route('panel.metricas.index'))->assertForbidden();
});

test('las fechas inválidas se rechazan', function () {
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    $this->actingAs($supervisor)->get(route('panel.metricas.index', ['desde' => '2026-12-10', 'hasta' => '2026-12-01']))
        ->assertSessionHasErrors('hasta');
});

test('con la IA apagada su métrica sale pendiente', function () {
    config(['asistente.habilitado' => false]);

    expect(metrica(app(MetricasPilotoService::class)->calcular(now()->subDays(2), now()), 'IA'))
        ->estado->toBe('pendiente')
        ->nota->toContain('desactivada');
});

test('cada indicador trae fórmula, numerador y denominador, y se ocultan con grupos pequeños', function () {
    inscritas(5);
    AppUser::all()->each(fn (AppUser $u) => CheckIn::factory()->for($u)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => '2026-12-07 10:00:00']));

    $informe = app(MetricasPilotoService::class)->calcular(now()->subDays(2), now());
    $u1 = metrica($informe, 'U1');

    expect($u1['formula'])->not->toBeEmpty()
        ->and($u1['numerador'])->toBe(5)
        ->and($u1['denominador'])->toBe(15)
        ->and($informe['series']['tabla_semanal'])->toHaveCount(1)
        ->and($informe['series']['tabla_semanal'][0])->toHaveKeys(['semana', 'inicio', 'adherencia', 'amarillos', 'rojos', 'resueltos', 'carga']);
});

test('el numerador y el denominador se ocultan con menos de 5 personas', function () {
    inscritas(4);

    $u1 = metrica(app(MetricasPilotoService::class)->calcular(now()->subDays(2), now()), 'U1');

    expect($u1['estado'])->toBe('suprimida')
        ->and($u1['numerador'])->toBeNull()
        ->and($u1['denominador'])->toBeNull();
});

test('el informe de datos y su CSV solo los ve un supervisor y respetan la supresión', function () {
    inscritas(4);
    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($supervisor)->get(route('panel.metricas.datos'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('panel/metricas/datos')->has('informe.series.tabla_semanal'));

    $respuesta = $this->actingAs($supervisor)->get(route('panel.metricas.csv', ['desde' => '2026-12-07', 'hasta' => '2026-12-09']))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $csv = $respuesta->getContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->and($csv)->toContain('INDICADORES', 'DATOS POR SEMANA', 'DERIVACIONES POR DESTINO')
        ->and($csv)->toContain('< 5')
        ->and($csv)->not->toContain('codigo_interno');

    $this->actingAs($profesional)->get(route('panel.metricas.datos'))->assertForbidden();
    $this->actingAs($profesional)->get(route('panel.metricas.csv'))->assertForbidden();
});
