<?php

use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Dispositivo;
use App\Models\Identidad;
use App\Models\PurgaCuenta;
use App\Models\TipoConsentimiento;
use App\Services\ConsentimientoService;
use App\Services\PurgaDatosService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Cuenta con identidad, dispositivo, consentimiento y caso, ya eliminada (oculta) en la fecha dada.
 */
function purgaCuentaEliminada(?DateTimeInterface $eliminadaEn = null): AppUser
{
    $appUser = AppUser::factory()->create(['alias' => 'AliasFicticio']);
    Identidad::factory()->create(['codigo_interno' => $appUser->codigo_interno, 'nombre_completo' => 'Persona Ficticia', 'rut' => '22.222.222-2']);
    Dispositivo::factory()->create(['app_user_id' => $appUser->id]);

    TipoConsentimiento::firstOrCreate(['codigo' => ConsentimientoService::COMPARTIR_PROFESIONAL], ['descripcion' => 'Descripción de prueba']);
    app(ConsentimientoService::class)->otorgar($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL);
    Caso::factory()->for($appUser)->create();

    // Lo mismo que hace la eliminación de cuenta: oculta la identidad y el perfil.
    Identidad::where('codigo_interno', $appUser->codigo_interno)->delete();
    $appUser->delete();

    if ($eliminadaEn !== null) {
        DB::table('app_users')->where('id', $appUser->id)->update(['eliminado_at' => $eliminadaEn]);
    }

    return $appUser;
}

test('sin --ejecutar solo simula y no borra nada', function () {
    purgaCuentaEliminada();

    $this->artisan('cuentas:purgar')
        ->expectsOutputToContain('Cuentas eliminadas con datos personales: 1.')
        ->expectsOutputToContain('Simulación')
        ->assertSuccessful();

    expect(Identidad::withTrashed()->count())->toBe(1)
        ->and(PurgaCuenta::count())->toBe(0);
});

test('ejecutar borra la identidad y los dispositivos pero conserva lo clinico', function () {
    $appUser = purgaCuentaEliminada();

    $this->artisan('cuentas:purgar', ['--ejecutar' => true, '--operador' => 'Administradora Ficticia', '--force' => true])
        ->expectsOutputToContain('1 cuenta(s) borradas definitivamente')
        ->assertSuccessful();

    expect(Identidad::withTrashed()->count())->toBe(0)
        ->and(Dispositivo::count())->toBe(0)
        ->and(AppUser::withTrashed()->count())->toBe(1)
        ->and(Caso::count())->toBe(1)
        ->and(DB::table('consentimientos')->where('app_user_id', $appUser->id)->count())->toBe(1);
});

test('la purga queda auditada sin datos de personas', function () {
    purgaCuentaEliminada();

    $this->artisan('cuentas:purgar', ['--ejecutar' => true, '--operador' => 'Administradora Ficticia', '--force' => true])->assertSuccessful();

    $purga = PurgaCuenta::query()->sole();

    expect($purga->operador)->toBe('Administradora Ficticia')
        ->and($purga->criterio)->toBe('todas las eliminadas')
        ->and($purga->cuentas)->toBe(1)
        ->and(json_encode($purga->toArray()))->not->toContain('Persona Ficticia')->not->toContain('AliasFicticio');
});

test('ejecutar exige un operador y pide confirmacion', function () {
    purgaCuentaEliminada();

    $this->artisan('cuentas:purgar', ['--ejecutar' => true, '--force' => true])->assertFailed();
    expect(Identidad::withTrashed()->count())->toBe(1);

    $this->artisan('cuentas:purgar', ['--ejecutar' => true, '--operador' => 'Alguien'])
        ->expectsConfirmation('Esto borra los datos de forma irreversible. ¿Continuar?', 'no')
        ->assertFailed();
    expect(Identidad::withTrashed()->count())->toBe(1)->and(PurgaCuenta::count())->toBe(0);
});

test('--antes-de purga solo las cuentas eliminadas antes de esa fecha', function () {
    purgaCuentaEliminada(now()->subYear());
    $reciente = purgaCuentaEliminada(now()->subDay());

    $this->artisan('cuentas:purgar', ['--antes-de' => now()->subMonths(6)->toDateString(), '--ejecutar' => true, '--operador' => 'Alguien', '--force' => true])->assertSuccessful();

    expect(Identidad::onlyTrashed()->pluck('codigo_interno')->all())->toBe([$reciente->codigo_interno])
        ->and(PurgaCuenta::sole()->criterio)->toContain('eliminadas antes de');
});

test('--cuenta purga solo esa cuenta', function () {
    $una = purgaCuentaEliminada();
    $otra = purgaCuentaEliminada();

    $this->artisan('cuentas:purgar', ['--cuenta' => $una->codigo_interno, '--ejecutar' => true, '--operador' => 'Alguien', '--force' => true])->assertSuccessful();

    expect(Identidad::onlyTrashed()->pluck('codigo_interno')->all())->toBe([$otra->codigo_interno])
        ->and(PurgaCuenta::sole()->criterio)->toBe('una cuenta puntual');
});

test('las cuentas activas nunca se tocan y repetir la purga no hace nada', function () {
    $activa = AppUser::factory()->create();
    Identidad::factory()->create(['codigo_interno' => $activa->codigo_interno]);
    purgaCuentaEliminada();

    $this->artisan('cuentas:purgar', ['--ejecutar' => true, '--operador' => 'Alguien', '--force' => true])->assertSuccessful();
    $this->artisan('cuentas:purgar', ['--ejecutar' => true, '--operador' => 'Alguien', '--force' => true])
        ->expectsOutputToContain('No hay nada que purgar')->assertSuccessful();

    expect(Identidad::count())->toBe(1)->and(PurgaCuenta::count())->toBe(1);
});

test('una fecha invalida se rechaza', function () {
    $this->artisan('cuentas:purgar', ['--antes-de' => 'no-es-fecha'])->assertFailed();
});

test('la purga no esta programada: la decide un administrador', function () {
    $programados = collect(app(Schedule::class)->events())->filter(fn ($evento) => str_contains($evento->command, 'cuentas:purgar'));

    expect($programados)->toBeEmpty();
    expect(app(PurgaDatosService::class)->purgables())->toBeEmpty();
});
