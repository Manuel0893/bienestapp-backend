<?php

use App\Enums\NivelCaso;
use App\Enums\RangoEdad;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Comuna;
use App\Models\Identidad;
use App\Models\TipoConsentimiento;
use App\Models\User;
use App\Services\ConsentimientoService;
use App\Services\RegistroUsuarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function tipoConsentimiento(string $codigo): TipoConsentimiento
{
    return TipoConsentimiento::firstOrCreate(['codigo' => $codigo], ['descripcion' => 'Descripción de prueba']);
}

test('registrar crea el perfil y la identidad unidos por codigo_interno', function () {
    $appUser = app(RegistroUsuarioService::class)->registrar(
        ['telefono' => '+56911112222', 'nombre_completo' => 'Persona Ficticia', 'rut' => '11.111.111-1'],
        ['comuna_id' => Comuna::factory()->create()->id, 'alias' => 'nube', 'rango_edad' => RangoEdad::Entre30y44],
    );

    $identidad = Identidad::where('codigo_interno', $appUser->codigo_interno)->first();

    expect($identidad->telefono)->toBe('+56911112222')
        ->and(Schema::hasColumns('app_users', ['telefono', 'nombre_completo', 'rut']))->toBeFalse();
});

test('otorgar un consentimiento es idempotente y revocar lo deja inactivo', function () {
    tipoConsentimiento(ConsentimientoService::COMPARTIR_PROFESIONAL);
    $appUser = AppUser::factory()->create();
    $servicio = app(ConsentimientoService::class);

    $servicio->otorgar($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL);
    $servicio->otorgar($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL);

    expect($appUser->consentimientos()->count())->toBe(1)
        ->and($servicio->tiene($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL))->toBeTrue();

    $servicio->revocar($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL);

    expect($servicio->tiene($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL))->toBeFalse();

    $servicio->otorgar($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL);

    expect($appUser->consentimientos()->count())->toBe(2)
        ->and($servicio->tiene($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL))->toBeTrue();
});

test('la identidad de emergencia se entrega solo con caso rojo asignado y consentimiento', function () {
    tipoConsentimiento(ConsentimientoService::IDENTIDAD_EMERGENCIA);
    $profesional = User::factory()->create();
    $appUser = AppUser::factory()->create();
    Identidad::factory()->create(['codigo_interno' => $appUser->codigo_interno, 'telefono' => '+56933334444']);
    $caso = Caso::factory()->for($appUser)->create(['nivel' => NivelCaso::Rojo, 'asignado_a' => $profesional->id]);

    expect(fn () => app(RegistroUsuarioService::class)->identidadParaEmergencia($caso, $profesional))
        ->toThrow(DomainException::class, 'no consintió');

    app(ConsentimientoService::class)->otorgar($appUser, ConsentimientoService::IDENTIDAD_EMERGENCIA);

    expect(app(RegistroUsuarioService::class)->identidadParaEmergencia($caso, $profesional)->telefono)->toBe('+56933334444');
});

test('la identidad de emergencia se niega en casos amarillos si la configuracion lo desactiva', function () {
    config(['panel.identidad_en_amarillo' => false]);
    $profesional = User::factory()->create();
    $caso = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'asignado_a' => $profesional->id]);

    app(RegistroUsuarioService::class)->identidadParaEmergencia($caso, $profesional);
})->throws(DomainException::class, 'nivel de caso');
