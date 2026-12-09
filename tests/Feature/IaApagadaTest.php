<?php

use App\Models\AppUser;
use App\Models\TipoConsentimiento;
use App\Services\ConsentimientoService;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(CatalogosSeeder::class);
    // El entorno de pruebas puede traer la IA encendida: cada prueba parte con ella apagada, como en el piloto.
    config(['asistente.habilitado' => false]);
});

test('con la IA apagada el permiso de IA no se ofrece en el catálogo ni en el perfil', function () {
    $this->getJson('/api/v1/catalogos')->assertOk()
        ->assertJsonMissing(['codigo' => ConsentimientoService::USAR_ASISTENTE_IA]);

    Sanctum::actingAs(AppUser::factory()->create(), [], 'app');
    $this->getJson('/api/v1/consentimientos')->assertOk()
        ->assertJsonMissing(['codigo' => ConsentimientoService::USAR_ASISTENTE_IA]);
});

test('con la IA apagada no se puede otorgar el permiso de IA', function () {
    Sanctum::actingAs(AppUser::factory()->create(), [], 'app');

    $this->putJson('/api/v1/consentimientos/'.ConsentimientoService::USAR_ASISTENTE_IA)->assertNotFound();
});

test('con la IA apagada el chat responde que no está disponible', function () {
    Sanctum::actingAs(AppUser::factory()->create(), [], 'app');

    $this->getJson('/api/v1/asistente')->assertOk()
        ->assertJsonPath('data.disponible', false)
        ->assertJsonPath('data.motivo', 'apagado');
});

test('al encender la IA el permiso vuelve a ofrecerse', function () {
    config(['asistente.habilitado' => true]);

    expect(TipoConsentimiento::query()->disponibles()->where('codigo', ConsentimientoService::USAR_ASISTENTE_IA)->exists())->toBeTrue();
});
