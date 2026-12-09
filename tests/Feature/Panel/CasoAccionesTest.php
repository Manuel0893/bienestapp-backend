<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\Caso;
use App\Models\DestinoDerivacion;
use App\Models\NotaClinica;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Crea un usuario del panel con ficha profesional (y cupo para tomar casos).
 *
 * @param  array<string, mixed>  $ficha  Atributos de la ficha, p. ej. ['limite_casos' => 0].
 */
function profesionalConCupo(array $ficha = []): User
{
    return Profesional::factory()->create($ficha)->user;
}

/**
 * Crea un caso en contacto asignado al usuario dado.
 */
function casoAsignadoA(User $user, array $atributos = []): Caso
{
    return Caso::factory()->create([
        'asignado_a' => $user->id,
        'estado' => EstadoCaso::EnContacto,
        ...$atributos,
    ]);
}

test('tomar un caso nuevo lo asigna y deja un evento', function () {
    $user = profesionalConCupo();
    $caso = Caso::factory()->create();

    $this->actingAs($user)->post(route('panel.casos.tomar', $caso))->assertRedirect();

    expect($caso->fresh())
        ->estado->toBe(EstadoCaso::EnContacto)
        ->asignado_a->toBe($user->id)
        ->and($caso->eventos()->where('tipo', 'tomado')->count())->toBe(1);
});

test('no se puede tomar un caso ya asignado a otro', function () {
    $caso = casoAsignadoA(profesionalConCupo());

    $this->actingAs(profesionalConCupo())
        ->post(route('panel.casos.tomar', $caso))
        ->assertForbidden();
});

test('sin cupo el servicio rechaza y el error llega como accion', function () {
    $user = profesionalConCupo(['limite_casos' => 0]);
    $caso = Caso::factory()->create();

    $this->actingAs($user)->post(route('panel.casos.tomar', $caso))
        ->assertSessionHasErrors('accion');

    expect($caso->fresh()->estado)->toBe(EstadoCaso::Nuevo);
});

test('un usuario sin ficha profesional no puede tomar casos', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('panel.casos.tomar', Caso::factory()->create()))
        ->assertForbidden();
});

test('devolver deja el caso nuevo y sin asignar', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);

    $this->actingAs($user)
        ->post(route('panel.casos.devolver', $caso), ['detalle' => 'Sin contacto'])
        ->assertRedirect();

    expect($caso->fresh())->estado->toBe(EstadoCaso::Nuevo)->asignado_a->toBeNull()
        ->and($caso->eventos()->where('tipo', 'devuelto')->first()->detalle)->toBe('Sin contacto');
});

test('otro profesional no puede devolver ni cerrar un caso ajeno', function () {
    $caso = casoAsignadoA(profesionalConCupo());
    $intruso = profesionalConCupo();

    $this->actingAs($intruso)->post(route('panel.casos.devolver', $caso))->assertForbidden();
    $this->actingAs($intruso)->post(route('panel.casos.cerrar', $caso))->assertForbidden();

    expect($caso->fresh()->estado)->toBe(EstadoCaso::EnContacto);
});

test('reclasificar cambia el nivel y deja un evento', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user, ['nivel' => NivelCaso::Amarillo]);

    $this->actingAs($user)
        ->post(route('panel.casos.reclasificar', $caso), ['nivel' => 'rojo'])
        ->assertRedirect();

    expect($caso->fresh()->nivel)->toBe(NivelCaso::Rojo)
        ->and($caso->eventos()->where('tipo', 'reclasificado')->count())->toBe(1);
});

test('reclasificar rechaza un nivel inexistente', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);

    $this->actingAs($user)
        ->post(route('panel.casos.reclasificar', $caso), ['nivel' => 'azul'])
        ->assertSessionHasErrors('nivel');
});

test('derivar a un destino sugerido cambia el estado y registra el destino', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);
    $destino = DestinoDerivacion::query()->create(['nombre' => 'Mutual de prueba', 'tipo' => 'mutual']);

    $this->actingAs($user)
        ->post(route('panel.casos.derivar', $caso), ['destino_id' => $destino->id, 'detalle' => 'Derivación de prueba'])
        ->assertRedirect();

    expect($caso->fresh()->estado)->toBe(EstadoCaso::Derivado)
        ->and($caso->eventos()->where('tipo', 'derivado')->first()->destino_id)->toBe($destino->id);
});

test('no se puede derivar a un destino que no corresponde a la comuna del caso', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);
    // Red pública sin vínculo con la comuna del usuario: no está entre los sugeridos.
    $ajeno = DestinoDerivacion::query()->create(['nombre' => 'CESFAM de otra comuna', 'tipo' => 'red_publica']);

    $this->actingAs($user)
        ->post(route('panel.casos.derivar', $caso), ['destino_id' => $ajeno->id])
        ->assertSessionHasErrors('destino_id');

    expect($caso->fresh()->estado)->toBe(EstadoCaso::EnContacto);
});

test('cerrar marca el caso como cerrado y ya no se puede gestionar', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);

    $this->actingAs($user)
        ->post(route('panel.casos.cerrar', $caso), ['detalle' => 'Resuelto'])
        ->assertRedirect();

    expect($caso->fresh())->estado->toBe(EstadoCaso::Cerrado)->cerrado_at->not->toBeNull();

    $this->actingAs($user)->post(route('panel.casos.cerrar', $caso))->assertForbidden();
});

test('el profesional asignado guarda notas cifradas', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);

    $this->actingAs($user)
        ->post(route('panel.casos.notas.store', $caso), ['contenido' => 'Contenido ficticio de la nota'])
        ->assertRedirect();

    $nota = NotaClinica::query()->where('caso_id', $caso->id)->firstOrFail();

    expect($nota->contenido)->toBe('Contenido ficticio de la nota')
        ->and(DB::table('notas_clinicas')->where('id', $nota->id)->value('contenido'))
        ->not->toContain('Contenido ficticio');
});

test('las notas exigen contenido y solo las escribe el profesional asignado', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);

    $this->actingAs($user)
        ->post(route('panel.casos.notas.store', $caso), ['contenido' => ''])
        ->assertSessionHasErrors('contenido');

    $this->actingAs(profesionalConCupo())
        ->post(route('panel.casos.notas.store', $caso), ['contenido' => 'Intrusa'])
        ->assertForbidden();

    expect(NotaClinica::query()->count())->toBe(0);
});

test('el detalle envia los destinos solo a quien puede gestionar el caso', function () {
    $user = profesionalConCupo();
    DestinoDerivacion::query()->create(['nombre' => 'Mutual de prueba', 'tipo' => 'mutual']);
    $propio = casoAsignadoA($user);
    $libre = Caso::factory()->create();

    $this->actingAs($user)->get(route('panel.casos.show', $propio))
        ->assertInertia(fn (Assert $page) => $page->has('destinos', 1)->where('caso.puede_gestionar', true));

    $this->actingAs($user)->get(route('panel.casos.show', $libre))
        ->assertInertia(fn (Assert $page) => $page->has('destinos', 0)->where('caso.puede_gestionar', false));
});

test('iniciar seguimiento desde el panel cambia el estado y deja un evento', function () {
    $user = profesionalConCupo();
    $caso = casoAsignadoA($user);

    $this->actingAs($user)
        ->post(route('panel.casos.seguimiento', $caso), ['detalle' => 'Control semanal'])
        ->assertRedirect();

    expect($caso->fresh()->estado)->toBe(EstadoCaso::EnSeguimiento)
        ->and($caso->eventos()->where('tipo', 'seguimiento_iniciado')->count())->toBe(1);
});

test('el seguimiento lo inicia solo el profesional asignado y no se repite', function () {
    $dueno = profesionalConCupo();
    $caso = casoAsignadoA($dueno);

    $this->actingAs(profesionalConCupo())
        ->post(route('panel.casos.seguimiento', $caso))
        ->assertForbidden();

    $this->actingAs($dueno)->post(route('panel.casos.seguimiento', $caso))->assertRedirect();
    $this->actingAs($dueno)->post(route('panel.casos.seguimiento', $caso))->assertForbidden();
});

test('el detalle indica si se puede iniciar el seguimiento', function () {
    $user = profesionalConCupo();
    $enContacto = casoAsignadoA($user);
    $enSeguimiento = casoAsignadoA($user, ['estado' => EstadoCaso::EnSeguimiento]);

    $this->actingAs($user)->get(route('panel.casos.show', $enContacto))
        ->assertInertia(fn (Assert $page) => $page->where('caso.puede_iniciar_seguimiento', true));

    $this->actingAs($user)->get(route('panel.casos.show', $enSeguimiento))
        ->assertInertia(fn (Assert $page) => $page->where('caso.puede_iniciar_seguimiento', false));
});

test('la nota clinica es opcional: un caso se toma y se cierra sin escribir ninguna', function () {
    $user = profesionalConCupo();
    $caso = Caso::factory()->create();

    $this->actingAs($user)->post(route('panel.casos.tomar', $caso))->assertRedirect();
    $this->actingAs($user)->post(route('panel.casos.cerrar', $caso))->assertRedirect()->assertSessionHasNoErrors();

    expect($caso->fresh()->estado)->toBe(EstadoCaso::Cerrado)
        ->and($caso->notas()->count())->toBe(0);
});
