<?php

use App\Enums\EstadoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Consentimiento;
use App\Models\Identidad;
use App\Models\Motivo;
use App\Models\NotaClinica;
use App\Models\TipoConsentimiento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('el app user genera su codigo_interno uuid automaticamente', function () {
    $appUser = AppUser::factory()->create();

    expect($appUser->codigo_interno)->toBeString()->toHaveLength(36);
});

test('los datos de identidad se guardan cifrados y no salen al serializar', function () {
    $identidad = Identidad::factory()->create(['telefono' => '+56912345678']);

    $crudo = DB::table('identidades')->where('id', $identidad->id)->value('telefono');

    expect($crudo)->not->toBe('+56912345678')
        ->and($identidad->fresh()->telefono)->toBe('+56912345678')
        ->and($identidad->toArray())->not->toHaveKeys(['telefono', 'nombre_completo', 'rut']);
});

test('AppUser no tiene relacion Eloquent con Identidad', function () {
    expect(method_exists(AppUser::class, 'identidad'))->toBeFalse()
        ->and(method_exists(Identidad::class, 'appUser'))->toBeFalse();
});

test('el contenido de las notas clinicas se cifra y esta oculto', function () {
    $nota = NotaClinica::create([
        'caso_id' => Caso::factory()->create()->id,
        'user_id' => User::factory()->create()->id,
        'contenido' => 'texto privado',
    ]);

    $crudo = DB::table('notas_clinicas')->where('id', $nota->id)->value('contenido');

    expect($crudo)->not->toBe('texto privado')
        ->and($nota->fresh()->contenido)->toBe('texto privado')
        ->and($nota->toArray())->not->toHaveKey('contenido');
});

test('las relaciones de un caso responden', function () {
    $caso = Caso::factory()->create();
    $profesional = User::factory()->create();
    $caso->update(['asignado_a' => $profesional->id]);
    $caso->motivos()->attach(Motivo::create(['nombre' => 'Tendencia de ánimo']), ['detectado_at' => now()]);

    $caso = $caso->fresh();

    expect($caso->appUser)->toBeInstanceOf(AppUser::class)
        ->and($caso->profesional->is($profesional))->toBeTrue()
        ->and($caso->motivos)->toHaveCount(1)
        ->and($profesional->casosAsignados)->toHaveCount(1);
});

test('el scope abiertos excluye los casos cerrados', function () {
    Caso::factory()->create();
    Caso::factory()->cerrado()->create();

    expect(Caso::abiertos()->count())->toBe(1)
        ->and(Caso::abiertos()->first()->estado)->toBe(EstadoCaso::Nuevo);
});

test('el scope activos de consentimientos excluye los revocados', function () {
    $appUser = AppUser::factory()->create();
    $tipo = TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'x']);

    $appUser->consentimientos()->create(['tipo_consentimiento_id' => $tipo->id, 'otorgado_at' => now()]);
    $appUser->consentimientos()->create(['tipo_consentimiento_id' => $tipo->id, 'otorgado_at' => now(), 'revocado_at' => now()]);

    expect(Consentimiento::activos()->count())->toBe(1);
});

test('un app user se relaciona con check-ins y comuna', function () {
    $appUser = AppUser::factory()->create();
    CheckIn::factory()->for($appUser)->count(2)->create();

    expect($appUser->checkIns)->toHaveCount(2)
        ->and($appUser->comuna->nombre)->toBeString();
});
