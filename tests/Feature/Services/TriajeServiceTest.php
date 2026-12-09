<?php

use App\Enums\EstadoCaso;
use App\Enums\EstadoCheckIn;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Profesional;
use App\Models\User;
use App\Services\CasoService;
use App\Services\CheckInService;
use App\Services\TriajeService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Crea check-ins históricos: el primer estado es el más antiguo, el último es el de hoy.
 *
 * @param  array<int, EstadoCheckIn>  $estados
 */
function historial(AppUser $appUser, array $estados): void
{
    $total = count($estados);

    foreach ($estados as $indice => $estado) {
        CheckIn::factory()->for($appUser)->create([
            'estado' => $estado,
            'registrado_at' => now()->subDays($total - 1 - $indice),
        ]);
    }
}

test('tres check-ins negativos seguidos abren un caso amarillo', function () {
    $appUser = AppUser::factory()->create();
    historial($appUser, [EstadoCheckIn::Cansado, EstadoCheckIn::MalFisico, EstadoCheckIn::MalEmocional]);

    $caso = app(TriajeService::class)->evaluar($appUser);

    expect($caso->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos->pluck('nombre')->all())->toBe([TriajeService::MOTIVO_TENDENCIA]);
});

test('tres días mal dentro de la semana abren un caso amarillo aunque no sean seguidos', function () {
    $appUser = AppUser::factory()->create();
    // Mal, bien, mal, bien, mal: nunca hay tres seguidos, pero son 3 días «mal» en 5 días.
    historial($appUser, [EstadoCheckIn::Mal, EstadoCheckIn::Bien, EstadoCheckIn::Mal, EstadoCheckIn::Bien, EstadoCheckIn::Mal]);

    $caso = app(TriajeService::class)->evaluar($appUser);

    expect($caso->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos->pluck('nombre')->all())->toBe([TriajeService::MOTIVO_TENDENCIA]);
});

test('los días mal fuera de la ventana no cuentan y el umbral se puede configurar', function () {
    $appUser = AppUser::factory()->create();
    foreach ([0, 1, 9] as $diasAtras) {
        CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Mal, 'registrado_at' => now()->subDays($diasAtras)]);
    }

    // Solo 2 días «mal» dentro de los últimos 7 (el de hace 9 días queda fuera).
    expect(app(TriajeService::class)->evaluar($appUser))->toBeNull();

    config(['seguimiento.triaje.amarillo_dias_mal' => 2]);
    expect(app(TriajeService::class)->evaluar($appUser)->nivel)->toBe(NivelCaso::Amarillo);
});

test('dos respuestas el mismo día cuentan como un solo día mal', function () {
    $appUser = AppUser::factory()->create();
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Mal, 'registrado_at' => now()->setTime(8, 0)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::MalFisico, 'registrado_at' => now()->setTime(9, 0)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Mal, 'registrado_at' => now()->subDay()]);

    expect(app(TriajeService::class)->evaluar($appUser))->toBeNull();
});

test('los días mal seguidos se pueden definir aparte de la regla de la ventana', function () {
    // Con la regla de la ventana más estricta (5 días), 3 «mal» seguidos no abren caso...
    config(['seguimiento.triaje.amarillo_dias_mal' => 5]);
    $appUser = AppUser::factory()->create();
    historial($appUser, [EstadoCheckIn::Bien, EstadoCheckIn::Mal, EstadoCheckIn::Mal, EstadoCheckIn::Mal]);

    expect(app(TriajeService::class)->evaluar($appUser))->toBeNull();

    // ...pero sí si se define que 3 días seguidos abren un amarillo.
    config(['seguimiento.triaje.amarillo_dias_seguidos' => 3]);
    expect(app(TriajeService::class)->evaluar($appUser)->nivel)->toBe(NivelCaso::Amarillo);
});

test('dos check-ins negativos no abren caso', function () {
    $appUser = AppUser::factory()->create();
    historial($appUser, [EstadoCheckIn::Bien, EstadoCheckIn::MalFisico, EstadoCheckIn::MalEmocional]);

    expect(app(TriajeService::class)->evaluar($appUser))->toBeNull()
        ->and(Caso::count())->toBe(0);
});

test('cinco mal emocional seguidos abren un caso rojo', function () {
    $appUser = AppUser::factory()->create();
    historial($appUser, array_fill(0, 5, EstadoCheckIn::MalEmocional));

    expect(app(TriajeService::class)->evaluar($appUser)->nivel)->toBe(NivelCaso::Rojo);
});

test('tres mal seguidos abren un caso amarillo y cinco seguidos uno rojo', function () {
    $amarillo = AppUser::factory()->create();
    historial($amarillo, array_fill(0, 3, EstadoCheckIn::Mal));
    expect(app(TriajeService::class)->evaluar($amarillo)->nivel)->toBe(NivelCaso::Amarillo);

    $rojo = AppUser::factory()->create();
    historial($rojo, array_fill(0, 5, EstadoCheckIn::Mal));
    expect(app(TriajeService::class)->evaluar($rojo)->nivel)->toBe(NivelCaso::Rojo);
});

test('tres omitidos seguidos abren un caso amarillo por check-ins omitidos', function () {
    $appUser = AppUser::factory()->create();
    historial($appUser, array_fill(0, 3, EstadoCheckIn::Omitido));

    $caso = app(TriajeService::class)->evaluar($appUser);

    expect($caso->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos->pluck('nombre')->all())->toBe([TriajeService::MOTIVO_OMITIDOS]);
});

test('no duplica el caso abierto y el botón de ayuda escala un amarillo a rojo', function () {
    $appUser = AppUser::factory()->create();
    historial($appUser, array_fill(0, 3, EstadoCheckIn::MalFisico));

    $amarillo = app(TriajeService::class)->evaluar($appUser);
    $repetido = app(TriajeService::class)->evaluar($appUser);
    $escalado = app(TriajeService::class)->solicitarAyuda($appUser);

    expect($repetido->id)->toBe($amarillo->id)
        ->and($escalado->id)->toBe($amarillo->id)
        ->and($escalado->nivel)->toBe(NivelCaso::Rojo)
        ->and(Caso::count())->toBe(1)
        ->and($escalado->motivos)->toHaveCount(2);
});

test('los check-ins anteriores al último cierre no reabren el caso', function () {
    $appUser = AppUser::factory()->create();
    historial($appUser, array_fill(0, 3, EstadoCheckIn::MalFisico));
    Caso::factory()->for($appUser)->create([
        'estado' => EstadoCaso::Cerrado,
        'cerrado_at' => now()->addMinute(),
    ]);

    expect(app(TriajeService::class)->evaluar($appUser))->toBeNull();
});

test('registrar un check-in dispara el triaje', function () {
    $appUser = AppUser::factory()->create();
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::MalFisico, 'registrado_at' => now()->subDays(2)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::MalFisico, 'registrado_at' => now()->subDay()]);

    app(CheckInService::class)->registrar($appUser, EstadoCheckIn::MalEmocional);

    expect($appUser->casos()->count())->toBe(1);
});

test('no se puede registrar dos check-ins el mismo día', function () {
    $appUser = AppUser::factory()->create();
    app(CheckInService::class)->registrar($appUser, EstadoCheckIn::Bien);

    app(CheckInService::class)->registrar($appUser, EstadoCheckIn::Cansado);
})->throws(DomainException::class, 'Ya registraste');

test('responder después del omitido conserva el omitido y agrega la respuesta', function () {
    // Un día laboral fijo: en fines de semana el sistema no registra omitidos y la prueba dependería del día en que corra.
    $this->travelTo('2026-12-02 12:00:00');
    $appUser = AppUser::factory()->create();
    app(CheckInService::class)->registrarOmitido($appUser);

    app(CheckInService::class)->registrar($appUser, EstadoCheckIn::Bien);

    expect($appUser->checkIns()->count())->toBe(2)
        ->and($appUser->checkIns()->where('estado', EstadoCheckIn::Omitido)->exists())->toBeTrue()
        ->and($appUser->checkIns()->where('estado', EstadoCheckIn::Bien)->exists())->toBeTrue();
});

test('registrarOmitido no hace nada si el usuario pausó la app', function () {
    $appUser = AppUser::factory()->create(['pausado_hasta' => now()->addDays(3)]);

    expect(app(CheckInService::class)->registrarOmitido($appUser))->toBeNull()
        ->and($appUser->checkIns()->count())->toBe(0);
});

test('un omitido de un dia respondido tarde no corta la racha de check-ins negativos', function () {
    $appUser = AppUser::factory()->create();
    $dia = fn (int $atras) => now()->subDays($atras);

    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Cansado, 'registrado_at' => $dia(2)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Cansado, 'registrado_at' => $dia(1)->setTime(23, 55)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Omitido, 'registrado_at' => $dia(1)->setTime(23, 55)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::MalFisico, 'registrado_at' => $dia(0)]);

    expect(app(TriajeService::class)->evaluar($appUser)?->nivel)->toBe(NivelCaso::Amarillo);
});

test('un caso guarda la hora exacta de apertura y queda marcado verde al cerrarse', function () {
    $this->travelTo(now()->setTime(10, 15, 42));
    $appUser = AppUser::factory()->create();
    $caso = app(TriajeService::class)->solicitarAyuda($appUser);

    expect($caso->abierto_at->format('H:i:s'))->toBe('10:15:42')
        ->and($caso->resuelto_verde)->toBeFalse();

    $profesional = User::factory()->create();
    Profesional::factory()->for($profesional)->create();
    $servicio = app(CasoService::class);
    $caso = $servicio->tomar($caso, $profesional);
    $caso = $servicio->cerrar($caso, $profesional);

    expect($caso->resuelto_verde)->toBeTrue()->and($caso->cerrado_at)->not->toBeNull();

    $caso = $servicio->reabrir($caso, $profesional);
    expect($caso->resuelto_verde)->toBeFalse()->and($caso->abierto_at->format('H:i:s'))->toBe('10:15:42');
});
