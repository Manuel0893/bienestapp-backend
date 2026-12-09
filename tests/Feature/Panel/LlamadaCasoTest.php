<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\Caso;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/** Caso rojo en curso asignado al profesional (o al que se cree). */
function llamadaCasoRojo(?User $profesional = null, array $atributos = []): Caso
{
    return Caso::factory()->create([
        'nivel' => NivelCaso::Rojo,
        'estado' => EstadoCaso::EnContacto,
        'asignado_a' => ($profesional ?? Profesional::factory()->create()->user)->id,
        ...$atributos,
    ]);
}

test('el profesional asignado registra una llamada y queda constancia de a quien y quien', function () {
    $user = Profesional::factory()->create()->user;
    $caso = llamadaCasoRojo($user);

    $this->actingAs($user)
        ->post(route('panel.casos.llamadas.store', $caso), ['destinatario' => 'achs', 'detalle' => 'Operador Ficticio, folio 1234; ambulancia en camino'])
        ->assertRedirect();

    $llamada = $caso->llamadas()->sole();
    $evento = $caso->eventos()->where('tipo', 'llamada_registrada')->sole();

    expect($llamada->user_id)->toBe($user->id)
        ->and($llamada->destinatario->value)->toBe('achs')
        ->and($llamada->detalle)->toBe('Operador Ficticio, folio 1234; ambulancia en camino')
        ->and($evento->user_id)->toBe($user->id)
        ->and($evento->detalle)->toBe('Llamó a: ACHS')
        ->and($evento->detalle)->not->toContain('folio');
});

test('el texto de la llamada se guarda cifrado', function () {
    $user = Profesional::factory()->create()->user;
    $caso = llamadaCasoRojo($user);

    $this->actingAs($user)->post(route('panel.casos.llamadas.store', $caso), ['destinatario' => 'ist', 'detalle' => 'Texto clínico reservado'])->assertRedirect();

    expect(DB::table('llamadas_caso')->value('detalle'))->not->toContain('Texto clínico reservado')
        ->and(json_encode($caso->llamadas()->sole()->toArray()))->not->toContain('Texto clínico');
});

test('solo en casos rojos abiertos y solo el profesional asignado', function () {
    $user = Profesional::factory()->create()->user;
    $datos = ['destinatario' => 'persona', 'detalle' => 'Se habló con la persona'];

    $amarillo = llamadaCasoRojo($user, ['nivel' => NivelCaso::Amarillo]);
    $cerrado = llamadaCasoRojo($user, ['estado' => EstadoCaso::Cerrado, 'cerrado_at' => now()]);
    $ajeno = llamadaCasoRojo();
    $supervisor = Profesional::factory()->supervisor()->create()->user;

    foreach ([$amarillo, $cerrado, $ajeno] as $caso) {
        $this->actingAs($user)->post(route('panel.casos.llamadas.store', $caso), $datos)->assertForbidden();
    }

    $this->actingAs($supervisor)->post(route('panel.casos.llamadas.store', $ajeno), $datos)->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('panel.casos.llamadas.store', $ajeno), $datos)->assertForbidden();

    expect(DB::table('llamadas_caso')->count())->toBe(0);
});

test('se exige destinatario valido y una descripcion', function () {
    $user = Profesional::factory()->create()->user;
    $caso = llamadaCasoRojo($user);

    $this->actingAs($user)->post(route('panel.casos.llamadas.store', $caso), [])->assertSessionHasErrors(['destinatario', 'detalle']);
    $this->actingAs($user)->post(route('panel.casos.llamadas.store', $caso), ['destinatario' => 'inventado', 'detalle' => 'Texto suficiente'])->assertSessionHasErrors('destinatario');
    $this->actingAs($user)->post(route('panel.casos.llamadas.store', $caso), ['destinatario' => 'achs', 'detalle' => 'ok'])->assertSessionHasErrors('detalle');

    expect($caso->llamadas()->count())->toBe(0);
});

test('el detalle entrega las llamadas y los numeros solo al profesional asignado', function () {
    $user = Profesional::factory()->create()->user;
    $caso = llamadaCasoRojo($user);
    $this->actingAs($user)->post(route('panel.casos.llamadas.store', $caso), ['destinatario' => 'mutual', 'detalle' => 'Texto de la llamada']);

    $this->actingAs($user)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('caso.puede_registrar_llamada', true)
            ->has('llamadas', 1)
            ->where('llamadas.0.detalle', 'Texto de la llamada')
            ->where('llamadas.0.autor', $user->name)
            ->where('destinatarios_llamada.1.valor', 'achs')
            ->where('destinatarios_llamada.1.telefono', null));

    $supervisor = Profesional::factory()->supervisor()->create()->user;
    $this->actingAs($supervisor)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('caso.puede_registrar_llamada', false)
            ->where('llamadas', [])
            ->where('destinatarios_llamada', [])
            ->has('eventos', 1)); // el supervisor ve el evento (a quién y quién), no el texto

    expect($caso->eventos()->where('tipo', 'llamada_registrada')->count())->toBe(1);
});
