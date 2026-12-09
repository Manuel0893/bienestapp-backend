<?php

use App\Enums\EstadoCheckIn;
use App\Models\AppUser;
use App\Models\CheckIn;
use App\Services\ReconocimientoService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** Registra un check-in de la persona hace `$diasAtras` días. */
function registroDeAnimo(AppUser $persona, EstadoCheckIn $estado, int $diasAtras): void
{
    CheckIn::factory()->create([
        'app_user_id' => $persona->id,
        'estado' => $estado,
        'motivo' => $estado === EstadoCheckIn::Mal ? 'otro' : null,
        'registrado_at' => now()->subDays($diasAtras)->setTime(9, 0),
    ]);
}

beforeEach(function () {
    // Un miércoles, para que la semana laboral no cambie con el día en que corre la prueba.
    $this->travelTo('2027-03-10 12:00:00');
    config(['piloto.reconocimiento_dias' => 3]);
});

test('la racha cuenta los dias seguidos en bien y se corta con un mal o un dia sin respuesta', function () {
    $persona = AppUser::factory()->create();
    registroDeAnimo($persona, EstadoCheckIn::Bien, 0);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 1);
    registroDeAnimo($persona, EstadoCheckIn::Mal, 2);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 3);

    expect(app(ReconocimientoService::class)->racha($persona))->toBe(2);

    // Sin respuesta hoy no hay racha.
    $otra = AppUser::factory()->create();
    registroDeAnimo($otra, EstadoCheckIn::Bien, 1);
    expect(app(ReconocimientoService::class)->racha($otra))->toBe(0);
});

test('el fin de semana no corta la racha porque no se le exige responder', function () {
    $persona = AppUser::factory()->create(); // jornada de lunes a viernes por defecto
    // Hoy miércoles 10: martes 9, lunes 8 y el viernes anterior (5); sábado 6 y domingo 7 sin respuesta.
    registroDeAnimo($persona, EstadoCheckIn::Bien, 0);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 1);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 2);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 5);

    expect(app(ReconocimientoService::class)->racha($persona))->toBe(4);
});

test('el reconocimiento aparece al cumplir cada periodo y no entre medio', function () {
    $persona = AppUser::factory()->create();
    registroDeAnimo($persona, EstadoCheckIn::Bien, 0);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 1);

    expect(app(ReconocimientoService::class)->deHoy($persona))->toBeNull();

    registroDeAnimo($persona, EstadoCheckIn::Bien, 2);

    expect(app(ReconocimientoService::class)->deHoy($persona))
        ->toMatchArray(['dias' => 3])
        ->and(app(ReconocimientoService::class)->deHoy($persona)['mensaje'])->toContain('3 días seguidos');
});

test('el periodo es configurable y nunca baja de tres dias', function () {
    config(['piloto.reconocimiento_dias' => 1]);
    expect(ReconocimientoService::cadaCuantosDias())->toBe(3);

    config(['piloto.reconocimiento_dias' => 7]);
    expect(ReconocimientoService::cadaCuantosDias())->toBe(7);
});

test('la API entrega el reconocimiento al enviar el estado que completa el periodo y en la pantalla de hoy', function () {
    $persona = AppUser::factory()->create();
    registroDeAnimo($persona, EstadoCheckIn::Bien, 1);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 2);
    $cabeceras = ['Authorization' => 'Bearer '.$persona->createToken('movil')->plainTextToken];

    $this->postJson('/api/v1/check-ins', ['estado' => 'bien'], $cabeceras)
        ->assertCreated()
        ->assertJsonPath('reconocimiento.dias', 3);

    $this->getJson('/api/v1/check-ins/hoy', $cabeceras)->assertJsonPath('reconocimiento.dias', 3);
});

test('un mal no recibe reconocimiento', function () {
    $persona = AppUser::factory()->create();
    registroDeAnimo($persona, EstadoCheckIn::Bien, 1);
    registroDeAnimo($persona, EstadoCheckIn::Bien, 2);
    $cabeceras = ['Authorization' => 'Bearer '.$persona->createToken('movil')->plainTextToken];

    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'otro', 'nota' => 'Día difícil'], $cabeceras)
        ->assertCreated()
        ->assertJsonPath('reconocimiento', null);
});
