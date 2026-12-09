<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Enums\RolTurno;
use App\Models\Caso;
use App\Models\Profesional;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('quien no tiene ficha profesional ve el dashboard sin cifras', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('dashboard')->where('resumen', null));
});

test('el resumen cuenta los casos sin asignar y los propios, sin contar cerrados ni ajenos', function () {
    $profesional = Profesional::factory()->create(['limite_casos' => 3]);
    $user = $profesional->user;
    $otro = Profesional::factory()->create()->user;

    Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);
    Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::EnContacto, 'asignado_a' => $user->id]);
    Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Cerrado, 'asignado_a' => $user->id, 'cerrado_at' => now()]);
    Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::EnContacto, 'asignado_a' => $otro->id]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('resumen.sin_asignar', ['total' => 2, 'rojos' => 1, 'criticos' => 0])
            ->where('resumen.mis_casos', ['total' => 1, 'rojos' => 1, 'limite' => 3, 'con_cupo' => true, 'requieren_accion' => 0])
            ->has('por_atender', 2)
            ->has('mis_casos', 1));
});

test('por atender pone primero los rojos y no expone datos personales', function () {
    $user = Profesional::factory()->create()->user;
    $amarillo = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);
    $rojo = Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('por_atender.0.id', $rojo->id)
            ->where('por_atender.1.id', $amarillo->id)
            ->missing('por_atender.0.codigo_interno'));
});

test('sin cupo el resumen lo indica', function () {
    $profesional = Profesional::factory()->create(['limite_casos' => 1]);
    Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $profesional->user_id]);

    $this->actingAs($profesional->user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('resumen.mis_casos.con_cupo', false));
});

test('la guardia muestra quién está de turno y si soy yo', function () {
    $yo = Profesional::factory()->create();
    $respaldo = Profesional::factory()->create();
    $turno = Turno::create(['inicio' => now()->subHour(), 'fin' => now()->addHour()]);
    $turno->profesionales()->attach($yo->id, ['rol' => RolTurno::Titular->value]);
    $turno->profesionales()->attach($respaldo->id, ['rol' => RolTurno::Respaldo->value]);

    $this->actingAs($yo->user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('resumen.guardia.mi_rol', 'Titular')
            ->has('resumen.guardia.profesionales', 2)
            ->where('resumen.guardia.profesionales.0.soy_yo', true)
            ->where('resumen.guardia.profesionales.1.soy_yo', false));
});

test('un invitado sigue siendo redirigido al login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('un rojo sin tomar es critico antes que un amarillo, segun los umbrales', function () {
    // Miércoles 14:00: dentro de la jornada por defecto (lunes a viernes, 08:00 a 18:00).
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(14, 0));
    $user = Profesional::factory()->create()->user;
    $rojoViejo = Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null, 'created_at' => now()->subMinutes(20)]);
    $rojoReciente = Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null, 'created_at' => now()->subMinutes(5)]);
    $amarilloDe1h = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null, 'created_at' => now()->subHour()]);
    $amarilloDe5h = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null, 'created_at' => now()->subHours(5)]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(function (Assert $page) use ($rojoViejo, $rojoReciente, $amarilloDe1h, $amarilloDe5h) {
            $page->where('resumen.sin_asignar.criticos', 2);

            $criticos = collect($page->toArray()['props']['por_atender'])->pluck('espera_critica', 'id');

            expect($criticos[$rojoViejo->id])->toBeTrue()
                ->and($criticos[$rojoReciente->id])->toBeFalse()
                ->and($criticos[$amarilloDe1h->id])->toBeFalse()
                ->and($criticos[$amarilloDe5h->id])->toBeTrue();
        });
});

test('los casos propios sin actividad reciente piden accion, y una nota o un evento los saca de la lista', function () {
    // Miércoles 14:00: dentro de la jornada por defecto (lunes a viernes, 08:00 a 18:00).
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(14, 0));
    $user = Profesional::factory()->create()->user;
    $abandonado = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::EnContacto, 'asignado_a' => $user->id, 'created_at' => now()->subDays(6)]);
    $conNota = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::EnContacto, 'asignado_a' => $user->id, 'created_at' => now()->subDays(6)]);
    $conNota->notas()->create(['user_id' => $user->id, 'contenido' => 'Nota ficticia']);
    $reciente = Caso::factory()->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::EnContacto, 'asignado_a' => $user->id, 'created_at' => now()->subDay()]);
    Caso::factory()->create(['estado' => EstadoCaso::Cerrado, 'asignado_a' => $user->id, 'created_at' => now()->subDays(9), 'cerrado_at' => now()->subDays(8)]);
    Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => Profesional::factory()->create()->user_id, 'created_at' => now()->subDays(9)]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('resumen.mis_casos.requieren_accion', 1)
            ->has('requieren_accion', 1)
            ->where('requieren_accion.0.id', $abandonado->id)
            ->has('requieren_accion.0.ultima_actividad_at'));
});

test('el caso mas abandonado aparece primero entre los que piden accion', function () {
    // Miércoles 14:00: dentro de la jornada por defecto (lunes a viernes, 08:00 a 18:00).
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(14, 0));
    $user = Profesional::factory()->create()->user;
    $viejo = Caso::factory()->create(['estado' => EstadoCaso::EnSeguimiento, 'asignado_a' => $user->id, 'created_at' => now()->subDays(12)]);
    $menosViejo = Caso::factory()->create(['estado' => EstadoCaso::EnSeguimiento, 'asignado_a' => $user->id, 'created_at' => now()->subDays(6)]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requieren_accion.0.id', $viejo->id)
            ->where('requieren_accion.1.id', $menosViejo->id));
});

test('la espera cuenta solo minutos de la jornada: una noche no vuelve critico un caso', function () {
    $user = Profesional::factory()->create()->user;
    // Jueves 08:10: el caso nació el miércoles 17:55 (5 min de jornada ese día + 10 min de hoy = 15).
    $this->travelTo(now()->setDate(2026, 11, 19)->setTime(8, 10));
    $porNoche = Caso::factory()->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null, 'created_at' => now()->subHours(14)->subMinutes(15)]);
    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('resumen.sin_asignar.criticos', 1));

    // Lo mismo, pero nació el miércoles 17:59: solo 1 min + 10 = 11 min de jornada (< 15).
    $porNoche->created_at = now()->subHours(14)->subMinutes(11);
    $porNoche->save();
    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('resumen.sin_asignar.criticos', 0));
});

test('los dias sin actividad se miden en jornadas: un fin de semana no cuenta', function () {
    $user = Profesional::factory()->create()->user;
    // Lunes 08:00 → jueves anterior 17:00 = viernes (1 día) + 1 h del jueves: muy por debajo de 3 jornadas.
    $this->travelTo(now()->setDate(2026, 11, 23)->setTime(8, 0));
    Caso::factory()->create(['estado' => EstadoCaso::EnContacto, 'asignado_a' => $user->id, 'created_at' => now()->setDate(2026, 11, 19)->setTime(17, 0)]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('resumen.mis_casos.requieren_accion', 0));
});
