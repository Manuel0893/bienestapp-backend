<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Identidad;
use App\Models\NotaClinica;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Crea un usuario del panel con ficha profesional.
 */
function usuarioProfesional(): User
{
    return Profesional::factory()->create()->user;
}

test('la bandeja exige iniciar sesion', function () {
    $this->get(route('panel.casos.index'))->assertRedirect(route('login'));
});

test('un usuario sin ficha profesional no abre la bandeja', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('panel.casos.index'))
        ->assertForbidden();
});

test('el profesional ve los casos sin asignar y los suyos, pero no los de otros', function () {
    $user = usuarioProfesional();
    $libre = Caso::factory()->create();
    $suyo = Caso::factory()->create(['asignado_a' => $user->id, 'estado' => EstadoCaso::EnContacto]);
    Caso::factory()->create(['asignado_a' => usuarioProfesional()->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($user)->get(route('panel.casos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/casos/index')
            ->has('casos.data', 2)
            ->where('casos.data.0.id', fn (int $id) => in_array($id, [$libre->id, $suyo->id], true)));
});

test('los casos cerrados solo aparecen al filtrar por cerrado', function () {
    $user = usuarioProfesional();
    Caso::factory()->create();
    Caso::factory()->cerrado()->create(['asignado_a' => $user->id]);

    $this->actingAs($user)->get(route('panel.casos.index'))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 1));

    $this->actingAs($user)->get(route('panel.casos.index', ['estado' => 'cerrado']))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 1)->where('casos.data.0.estado', 'cerrado'));
});

test('los filtros por nivel y asignacion funcionan', function () {
    $user = usuarioProfesional();
    Caso::factory()->create(['nivel' => NivelCaso::Rojo]);
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo]);
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'asignado_a' => $user->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($user)->get(route('panel.casos.index', ['nivel' => 'amarillo']))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 2));

    $this->actingAs($user)->get(route('panel.casos.index', ['asignacion' => 'mios']))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 1));

    $this->actingAs($user)->get(route('panel.casos.index', ['asignacion' => 'sin_asignar']))
        ->assertInertia(fn (Assert $page) => $page->has('casos.data', 2));
});

test('un filtro invalido se rechaza', function () {
    $this->actingAs(usuarioProfesional())
        ->get(route('panel.casos.index', ['nivel' => 'azul']))
        ->assertSessionHasErrors('nivel');
});

test('la bandeja pone primero los casos rojos', function () {
    $user = usuarioProfesional();
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo]);
    $rojo = Caso::factory()->create(['nivel' => NivelCaso::Rojo]);

    $this->actingAs($user)->get(route('panel.casos.index'))
        ->assertInertia(fn (Assert $page) => $page->where('casos.data.0.id', $rojo->id));
});

test('el panel nunca expone datos personales del usuario de la app', function () {
    $appUser = AppUser::factory()->create(['alias' => 'alias-ficticio']);
    $identidad = Identidad::factory()->create([
        'codigo_interno' => $appUser->codigo_interno,
        'telefono' => '+56977778888',
        'nombre_completo' => 'Nombre Ficticio Prueba',
        'rut' => '11.111.111-1',
    ]);
    $caso = Caso::factory()->create(['app_user_id' => $appUser->id]);
    $user = usuarioProfesional();

    foreach ([route('panel.casos.index'), route('panel.casos.show', $caso)] as $url) {
        $respuesta = $this->actingAs($user)->get($url)->assertOk();
        $pagina = json_encode($respuesta->viewData('page'));

        expect($pagina)
            ->toContain('alias-ficticio')
            ->not->toContain($appUser->codigo_interno)
            ->not->toContain('77778888')
            ->not->toContain('Nombre Ficticio Prueba')
            ->not->toContain('11.111.111-1');
    }
});

test('el detalle muestra la linea de tiempo del caso', function () {
    $user = usuarioProfesional();
    $caso = Caso::factory()->create();
    $caso->eventos()->create(['tipo' => 'creado', 'detalle' => 'Caso abierto']);

    $this->actingAs($user)->get(route('panel.casos.show', $caso))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/casos/show')
            ->where('caso.id', $caso->id)
            ->has('eventos', 1)
            ->where('eventos.0.autor', 'Sistema')
            ->where('caso.puede_tomar', true));
});

test('el detalle de un caso asignado a otro profesional es 403', function () {
    $caso = Caso::factory()->create(['asignado_a' => usuarioProfesional()->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs(usuarioProfesional())
        ->get(route('panel.casos.show', $caso))
        ->assertForbidden();
});

test('las notas clinicas solo las recibe el profesional asignado', function () {
    $dueno = usuarioProfesional();
    $caso = Caso::factory()->create(['asignado_a' => $dueno->id, 'estado' => EstadoCaso::EnContacto]);
    NotaClinica::query()->create(['caso_id' => $caso->id, 'user_id' => $dueno->id, 'contenido' => 'Nota ficticia']);

    $this->actingAs($dueno)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page->has('notas', 1)->where('notas.0.contenido', 'Nota ficticia'));
});
