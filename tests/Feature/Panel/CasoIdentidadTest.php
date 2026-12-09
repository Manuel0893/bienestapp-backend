<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Identidad;
use App\Models\Profesional;
use App\Models\TipoConsentimiento;
use App\Models\User;
use App\Services\ConsentimientoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Crea un caso rojo asignado al usuario, con la identidad ficticia de la persona
 * y, si se indica, su consentimiento para el protocolo de emergencia.
 *
 * @param  array<string, mixed>  $atributos  Atributos del caso que reemplazan los de por defecto.
 * @param  string|null  $telefono  Teléfono ficticio; si se omite se genera uno distinto (el hash es único).
 */
function casoRojoConIdentidad(User $profesional, bool $consentimiento = true, array $atributos = [], ?string $telefono = null): Caso
{
    $appUser = AppUser::factory()->create();
    $telefono ??= fake()->unique()->numerify('+569########');
    Identidad::factory()->create([
        'codigo_interno' => $appUser->codigo_interno,
        'telefono' => $telefono,
        'nombre_completo' => 'Persona Ficticia de Prueba',
        'rut' => '22.222.222-2',
    ]);

    if ($consentimiento) {
        TipoConsentimiento::firstOrCreate(
            ['codigo' => ConsentimientoService::IDENTIDAD_EMERGENCIA],
            ['descripcion' => 'Descripción de prueba'],
        );
        app(ConsentimientoService::class)->otorgar($appUser, ConsentimientoService::IDENTIDAD_EMERGENCIA);
    }

    return Caso::factory()->for($appUser)->create([
        'nivel' => NivelCaso::Rojo,
        'estado' => EstadoCaso::EnContacto,
        'asignado_a' => $profesional->id,
        ...$atributos,
    ]);
}

test('el profesional asignado obtiene la identidad y queda registrada la consulta', function () {
    $user = Profesional::factory()->create()->user;
    $caso = casoRojoConIdentidad($user, telefono: '+56955556666');

    $respuesta = $this->actingAs($user)
        ->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'Riesgo inmediato, sin respuesta'])
        ->assertOk()
        ->assertExactJson([
            'nombre_completo' => 'Persona Ficticia de Prueba',
            'rut' => '22.222.222-2',
            'telefono' => '+56955556666',
        ]);

    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store');

    $evento = $caso->eventos()->where('tipo', 'identidad_consultada')->first();

    expect($evento->user_id)->toBe($user->id)
        ->and($evento->detalle)->toBe('Riesgo inmediato, sin respuesta');
});

test('sin consentimiento se rechaza y no queda ningun evento', function () {
    $user = Profesional::factory()->create()->user;
    $caso = casoRojoConIdentidad($user, consentimiento: false);

    $this->actingAs($user)
        ->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'Riesgo inmediato, sin respuesta'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('accion');

    expect($caso->eventos()->where('tipo', 'identidad_consultada')->count())->toBe(0);
});

test('el motivo es obligatorio y debe ser descriptivo', function () {
    $user = Profesional::factory()->create()->user;
    $caso = casoRojoConIdentidad($user);

    $this->actingAs($user)->postJson(route('panel.casos.identidad', $caso), [])
        ->assertJsonValidationErrors('motivo');

    $this->actingAs($user)->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'urgente'])
        ->assertJsonValidationErrors('motivo');

    expect($caso->eventos()->where('tipo', 'identidad_consultada')->count())->toBe(0);
});

test('la identidad se consulta en casos amarillos y deja evento', function () {
    $user = Profesional::factory()->create()->user;
    $caso = casoRojoConIdentidad($user, atributos: ['nivel' => NivelCaso::Amarillo]);

    $this->actingAs($user)
        ->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'Sin respuesta en varios dias'])
        ->assertOk();

    expect($caso->eventos()->where('tipo', 'identidad_consultada')->count())->toBe(1);
});

test('con identidad_en_amarillo desactivado, los casos amarillos la niegan', function () {
    config(['panel.identidad_en_amarillo' => false]);
    $user = Profesional::factory()->create()->user;
    $caso = casoRojoConIdentidad($user, atributos: ['nivel' => NivelCaso::Amarillo]);

    $this->actingAs($user)
        ->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'Riesgo inmediato, sin respuesta'])
        ->assertForbidden();
});

test('no se consulta la identidad en casos ajenos ni cerrados', function () {
    $dueno = Profesional::factory()->create()->user;
    $caso = casoRojoConIdentidad($dueno);
    $cerrado = casoRojoConIdentidad($dueno, atributos: ['estado' => EstadoCaso::Cerrado, 'cerrado_at' => now()]);
    $intruso = Profesional::factory()->create()->user;

    $this->actingAs($intruso)
        ->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'Riesgo inmediato, sin respuesta'])
        ->assertForbidden();

    $this->actingAs($dueno)
        ->postJson(route('panel.casos.identidad', $cerrado), ['motivo' => 'Riesgo inmediato, sin respuesta'])
        ->assertForbidden();
});

test('un usuario sin ficha profesional no puede consultar la identidad', function () {
    $caso = casoRojoConIdentidad(Profesional::factory()->create()->user);

    $this->actingAs(User::factory()->create())
        ->postJson(route('panel.casos.identidad', $caso), ['motivo' => 'Riesgo inmediato, sin respuesta'])
        ->assertForbidden();
});

test('el detalle informa si el protocolo esta disponible sin enviar datos personales', function () {
    $user = Profesional::factory()->create()->user;
    $conConsentimiento = casoRojoConIdentidad($user, telefono: '+56955556666');
    $sinConsentimiento = casoRojoConIdentidad($user, consentimiento: false);
    $amarillo = casoRojoConIdentidad($user, atributos: ['nivel' => NivelCaso::Amarillo]);

    $this->actingAs($user)->get(route('panel.casos.show', $conConsentimiento))
        ->assertInertia(fn (Assert $page) => $page
            ->where('emergencia.disponible', true)
            ->where('emergencia.consentimiento', true));

    $this->actingAs($user)->get(route('panel.casos.show', $sinConsentimiento))
        ->assertInertia(fn (Assert $page) => $page
            ->where('emergencia.disponible', true)
            ->where('emergencia.consentimiento', false));

    $this->actingAs($user)->get(route('panel.casos.show', $amarillo))
        ->assertInertia(fn (Assert $page) => $page->where('emergencia.disponible', true));

    config(['panel.identidad_en_amarillo' => false]);

    $this->actingAs($user)->get(route('panel.casos.show', $amarillo))
        ->assertInertia(fn (Assert $page) => $page->where('emergencia.disponible', false));

    $pagina = json_encode($this->actingAs($user)->get(route('panel.casos.show', $conConsentimiento))->viewData('page'));

    expect($pagina)->not->toContain('Persona Ficticia')->not->toContain('55556666')->not->toContain('22.222.222-2');
});
