<?php

use App\Enums\EstadoCheckIn;
use App\Models\AppUser;
use App\Models\CheckIn;
use App\Models\OtpCodigo;
use App\Services\CheckInService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('registra omitido a quien no respondio, no a quien respondio ni a quien esta en pausa', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(23, 55)); // miércoles: día laboral
    $sinResponder = AppUser::factory()->create();
    $respondio = AppUser::factory()->create();
    $enPausa = AppUser::factory()->create(['pausado_hasta' => now()->addDays(3)]);
    CheckIn::factory()->for($respondio)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => now()]);

    $this->artisan('checkins:registrar-omitidos')->expectsOutputToContain('Omitidos registrados: 1')->assertSuccessful();

    expect($sinResponder->checkIns()->sole()->estado)->toBe(EstadoCheckIn::Omitido)
        ->and($respondio->checkIns()->count())->toBe(1)
        ->and($enPausa->checkIns()->count())->toBe(0);
});

test('correrlo dos veces el mismo dia no duplica omitidos', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(23, 55)); // miércoles: día laboral
    $usuario = AppUser::factory()->create();

    $this->artisan('checkins:registrar-omitidos')->assertSuccessful();
    $this->artisan('checkins:registrar-omitidos')->expectsOutputToContain('Omitidos registrados: 0')->assertSuccessful();

    expect($usuario->checkIns()->count())->toBe(1);
});

test('varios omitidos seguidos abren un caso amarillo', function () {
    $usuario = AppUser::factory()->create();

    // Lunes, martes y miércoles consecutivos (días laborales).
    foreach ([16, 17, 18] as $dia) {
        $this->travelTo(now()->setDate(2026, 11, $dia)->setTime(23, 55));
        $this->artisan('checkins:registrar-omitidos')->assertSuccessful();
    }

    expect($usuario->casos()->abiertos()->count())->toBe(1);
});

test('un fallo con un usuario no frena a los demas y el comando lo informa', function () {
    $primero = AppUser::factory()->create();
    $segundo = AppUser::factory()->create();
    $this->mock(CheckInService::class, function ($mock) use ($primero): void {
        $mock->shouldReceive('registrarOmitido')->andReturnUsing(function (AppUser $usuario) use ($primero) {
            if ($usuario->is($primero)) {
                throw new RuntimeException('falla simulada');
            }

            return new CheckIn;
        });
    });

    $this->artisan('checkins:registrar-omitidos')
        ->expectsOutputToContain('Omitidos registrados: 1. Con error: 1.')
        ->assertFailed();
});

test('limpia los codigos otp viejos y conserva los recientes', function () {
    $viejoVencido = OtpCodigo::factory()->create(['expira_at' => now()->subDays(2)]);
    $viejoUsado = OtpCodigo::factory()->create(['expira_at' => now()->addMinutes(5), 'consumido_at' => now()->subDays(2)]);
    $reciente = OtpCodigo::factory()->create(['expira_at' => now()->subMinutes(10)]);
    $vigente = OtpCodigo::factory()->create(['expira_at' => now()->addMinutes(5)]);

    $this->artisan('otp:limpiar')->expectsOutputToContain('borrados: 2')->assertSuccessful();

    expect(OtpCodigo::pluck('id')->all())->toEqualCanonicalizing([$reciente->id, $vigente->id]);
});

test('las tareas quedan programadas a la hora esperada', function () {
    $eventos = collect(app(Schedule::class)->events());
    $buscar = fn (string $comando) => $eventos->first(fn ($evento) => str_contains($evento->command, $comando));

    expect($buscar('checkins:registrar-omitidos')->expression)->toBe('55 23 * * *')
        ->and($buscar('otp:limpiar')->expression)->toBe('0 3 * * *')
        ->and($buscar('sanctum:prune-expired'))->not->toBeNull();
});

test('los fines de semana no se registran omitidos ni abren casos', function () {
    $usuario = AppUser::factory()->create();

    // Viernes a lunes: solo los días laborales (viernes y lunes) cuentan.
    foreach ([20, 21, 22, 23] as $dia) {
        $this->travelTo(now()->setDate(2026, 11, $dia)->setTime(23, 55));
        $this->artisan('checkins:registrar-omitidos')->assertSuccessful();
    }

    expect($usuario->checkIns()->count())->toBe(2)
        ->and($usuario->casos()->count())->toBe(0);
});

test('respeta la jornada propia de cada persona', function () {
    $this->travelTo(now()->setDate(2026, 11, 21)->setTime(23, 55)); // sábado
    $trabajaSabado = AppUser::factory()->create(['jornada_dias' => [1, 2, 3, 4, 5, 6]]);
    $loDemas = AppUser::factory()->create();

    $this->artisan('checkins:registrar-omitidos')->expectsOutputToContain('Omitidos registrados: 1')->assertSuccessful();

    expect($trabajaSabado->checkIns()->count())->toBe(1)->and($loDemas->checkIns()->count())->toBe(0);
});
