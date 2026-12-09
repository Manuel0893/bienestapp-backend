<?php

use App\Enums\RolTurno;
use App\Models\Profesional;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('un usuario sin ficha profesional no ve los turnos', function () {
    $this->actingAs(User::factory()->create())->get(route('panel.turnos.index'))->assertForbidden();
});

test('un invitado es redirigido al login', function () {
    $this->get(route('panel.turnos.index'))->assertRedirect(route('login'));
});

test('lista el turno vigente y los proximos, sin los terminados', function () {
    $yo = Profesional::factory()->create();
    $otro = Profesional::factory()->create();

    $vigente = Turno::create(['inicio' => now()->subHour(), 'fin' => now()->addHour()]);
    $vigente->profesionales()->attach($yo->id, ['rol' => RolTurno::Respaldo->value]);
    $vigente->profesionales()->attach($otro->id, ['rol' => RolTurno::Titular->value]);
    $proximo = Turno::create(['inicio' => now()->addDay(), 'fin' => now()->addDays(2)]);
    Turno::create(['inicio' => now()->subDays(3), 'fin' => now()->subDays(2)]);

    $this->actingAs($yo->user)->get(route('panel.turnos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/turnos/index')
            ->has('turnos', 2)
            ->where('turnos.0.id', $vigente->id)
            ->where('turnos.0.vigente', true)
            ->where('turnos.0.profesionales.0.rol', 'titular')
            ->where('turnos.0.profesionales.1.soy_yo', true)
            ->where('turnos.1.id', $proximo->id)
            ->where('turnos.1.vigente', false));
});

/** Cuerpo válido para crear o editar un turno con un titular. */
function datosDeTurno(Profesional $titular, array $cambios = []): array
{
    return [
        'inicio' => now()->addDay()->toIso8601String(),
        'fin' => now()->addDays(2)->toIso8601String(),
        'profesionales' => [['profesional_id' => $titular->id, 'rol' => 'titular']],
        ...$cambios,
    ];
}

test('un supervisor crea un turno con sus profesionales', function () {
    $supervisor = Profesional::factory()->supervisor()->create();
    $respaldo = Profesional::factory()->create();

    $this->actingAs($supervisor->user)->post(route('panel.turnos.store'), datosDeTurno($supervisor, [
        'profesionales' => [
            ['profesional_id' => $supervisor->id, 'rol' => 'titular'],
            ['profesional_id' => $respaldo->id, 'rol' => 'respaldo'],
        ],
    ]))->assertRedirect();

    $turno = Turno::query()->sole();

    expect($turno->profesionales()->count())->toBe(2)
        ->and($turno->profesionales()->where('profesional_id', $respaldo->id)->first()->pivot->rol)->toBe('respaldo');
});

test('un profesional sin permiso de supervisor no puede planificar turnos', function () {
    $profesional = Profesional::factory()->create();
    $turno = Turno::create(['inicio' => now()->addDay(), 'fin' => now()->addDays(2)]);

    $this->actingAs($profesional->user)->post(route('panel.turnos.store'), datosDeTurno($profesional))->assertForbidden();
    $this->actingAs($profesional->user)->put(route('panel.turnos.update', $turno), datosDeTurno($profesional))->assertForbidden();
    $this->actingAs($profesional->user)->delete(route('panel.turnos.destroy', $turno))->assertForbidden();

    expect(Turno::count())->toBe(1);
});

test('el turno exige titular, fin posterior al inicio y profesionales sin repetir', function () {
    $supervisor = Profesional::factory()->supervisor()->create();
    $actuar = fn (array $cambios) => $this->actingAs($supervisor->user)
        ->post(route('panel.turnos.store'), datosDeTurno($supervisor, $cambios));

    $actuar(['profesionales' => [['profesional_id' => $supervisor->id, 'rol' => 'respaldo']]])
        ->assertSessionHasErrors('profesionales');
    $actuar(['fin' => now()->subDay()->toIso8601String()])->assertSessionHasErrors('fin');
    $actuar(['profesionales' => [
        ['profesional_id' => $supervisor->id, 'rol' => 'titular'],
        ['profesional_id' => $supervisor->id, 'rol' => 'respaldo'],
    ]])->assertSessionHasErrors('profesionales.1.profesional_id');

    expect(Turno::count())->toBe(0);
});

test('un supervisor edita un turno y reemplaza a sus profesionales', function () {
    $supervisor = Profesional::factory()->supervisor()->create();
    $nuevo = Profesional::factory()->create();
    $turno = Turno::create(['inicio' => now()->addDay(), 'fin' => now()->addDays(2)]);
    $turno->profesionales()->attach($supervisor->id, ['rol' => 'titular']);

    $this->actingAs($supervisor->user)->put(route('panel.turnos.update', $turno), datosDeTurno($nuevo))->assertRedirect();

    expect($turno->profesionales()->pluck('profesionales.id')->all())->toBe([$nuevo->id]);
});

test('un turno terminado no se edita ni se borra', function () {
    $supervisor = Profesional::factory()->supervisor()->create();
    $pasado = Turno::create(['inicio' => now()->subDays(3), 'fin' => now()->subDays(2)]);

    $this->actingAs($supervisor->user)->put(route('panel.turnos.update', $pasado), datosDeTurno($supervisor))->assertForbidden();
    $this->actingAs($supervisor->user)->delete(route('panel.turnos.destroy', $pasado))->assertForbidden();

    expect(Turno::count())->toBe(1);
});

test('un supervisor borra un turno futuro y la pagina informa quien puede gestionar', function () {
    $supervisor = Profesional::factory()->supervisor()->create();
    $comun = Profesional::factory()->create();
    $turno = Turno::create(['inicio' => now()->addDay(), 'fin' => now()->addDays(2)]);

    $this->actingAs($comun->user)->get(route('panel.turnos.index'))
        ->assertInertia(fn (Assert $page) => $page->where('puede_gestionar', false)->where('profesionales', [])->where('turnos.0.editable', false));

    $this->actingAs($supervisor->user)->get(route('panel.turnos.index'))
        ->assertInertia(fn (Assert $page) => $page->where('puede_gestionar', true)->has('profesionales', 2)->where('turnos.0.editable', true));

    $this->actingAs($supervisor->user)->delete(route('panel.turnos.destroy', $turno))->assertRedirect();

    expect(Turno::count())->toBe(0);
});
