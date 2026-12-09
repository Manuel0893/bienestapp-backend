<?php

use App\Enums\EstadoCaso;
use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Profesional;
use App\Models\TipoConsentimiento;
use App\Models\User;
use App\Services\ConsentimientoService;
use App\Services\TriajeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/** Persona ficticia que dio (o no) el permiso de compartir con el profesional. */
function personaDelRegistro(string $alias, bool $comparte = true): AppUser
{
    $appUser = AppUser::factory()->create(['alias' => $alias]);

    if ($comparte) {
        TipoConsentimiento::firstOrCreate(['codigo' => ConsentimientoService::COMPARTIR_PROFESIONAL], ['descripcion' => 'Descripción de prueba']);
        app(ConsentimientoService::class)->otorgar($appUser, ConsentimientoService::COMPARTIR_PROFESIONAL);
    }

    return $appUser;
}

function marcar(AppUser $appUser, EstadoCheckIn $estado, ?string $nota = null, int $diasAtras = 0, ?MotivoCheckIn $motivo = null): CheckIn
{
    return CheckIn::factory()->create([
        'app_user_id' => $appUser->id,
        'estado' => $estado,
        'motivo' => $motivo,
        'nota' => $nota,
        'registrado_at' => now()->subDays($diasAtras)->setTime(9, 0),
    ]);
}

test('exige sesion y ficha profesional', function () {
    $this->get(route('panel.registro.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('panel.registro.index'))->assertForbidden();
});

test('solo aparecen las personas que dieron el permiso de compartir', function () {
    personaDelRegistro('ConPermiso');
    personaDelRegistro('SinPermiso', comparte: false);
    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($profesional)->get(route('panel.registro.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/registro/index')
            ->has('personas', 1)
            ->where('personas.0.alias', 'ConPermiso'));

    config(['panel.registro_requiere_consentimiento' => false]);

    $this->actingAs($profesional)->get(route('panel.registro.index'))
        ->assertInertia(fn (Assert $page) => $page->has('personas', 2));
});

test('ordena por color, arma la semana y no expone notas ni identidad', function () {
    $verde = personaDelRegistro('Verde');
    marcar($verde, EstadoCheckIn::Bien);

    $amarillo = personaDelRegistro('Amarillo');
    marcar($amarillo, EstadoCheckIn::Cansado, 'texto privado', 2);
    marcar($amarillo, EstadoCheckIn::MalFisico, null, 1);
    marcar($amarillo, EstadoCheckIn::Cansado);

    $rojo = personaDelRegistro('Rojo');
    marcar($rojo, EstadoCheckIn::MalEmocional);
    Caso::factory()->for($rojo)->create(['nivel' => NivelCaso::Rojo]);

    $respuesta = $this->actingAs(Profesional::factory()->create()->user)->get(route('panel.registro.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('personas.0.alias', 'Rojo')
            ->where('personas.0.nivel', 'rojo')
            ->where('personas.1.alias', 'Amarillo')
            ->where('personas.1.nivel', 'amarillo')
            ->where('personas.1.conteo.mal', 3) // «cansado» y «mal físico» anteriores cuentan como mal
            ->where('personas.2.nivel', 'verde')
            ->has('personas.1.semana', 7)
            ->where('resumen.rojo', 1)
            ->where('resumen.verde', 1)
            ->has('recientes', 5));

    expect($respuesta->getContent())->not->toContain('texto privado');
});

test('la semana ignora registros de hace mas de siete dias', function () {
    $persona = personaDelRegistro('Antigua');
    marcar($persona, EstadoCheckIn::MalEmocional, null, 10);

    $this->actingAs(Profesional::factory()->create()->user)->get(route('panel.registro.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('personas.0.nivel', 'verde')
            ->where('personas.0.respondio_hoy', false)
            ->where('personas.0.ultimo_estado', null));
});

test('el detalle del caso incluye la semana y la nota solo la ve el profesional asignado', function () {
    $persona = personaDelRegistro('ConCaso');
    marcar($persona, EstadoCheckIn::MalEmocional, 'nota de la persona');
    marcar($persona, EstadoCheckIn::Cansado, null, 1);
    $asignado = Profesional::factory()->create()->user;
    $caso = Caso::factory()->for($persona)->create(['asignado_a' => $asignado->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($asignado)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->has('registro_semanal.dias', 7)
            ->where('registro_semanal.dias.0.estado', 'mal_emocional')
            ->where('registro_semanal.dias.0.nota', 'nota de la persona')
            ->where('registro_semanal.dias.1.estado', 'cansado')
            ->where('registro_semanal.conteo.mal', 2));

    // Un supervisor puede ver el caso, pero no la nota escrita por la persona.
    $supervisor = Profesional::factory()->create(['es_supervisor' => true])->user;

    $this->actingAs($supervisor)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registro_semanal.dias.0.estado', 'mal_emocional')
            ->where('registro_semanal.dias.0.nota', null));

});

test('muestra el motivo de cada registro, el total por motivo y el motivo en el detalle del caso', function () {
    $ana = personaDelRegistro('Ana');
    marcar($ana, EstadoCheckIn::Cansado, null, 1, MotivoCheckIn::SobrecargaLaboral);
    marcar($ana, EstadoCheckIn::MalEmocional, null, 0, MotivoCheckIn::ConvivenciaLaboral);

    $beto = personaDelRegistro('Beto');
    marcar($beto, EstadoCheckIn::MalFisico, null, 0, MotivoCheckIn::SobrecargaLaboral);
    marcar(personaDelRegistro('Caro'), EstadoCheckIn::Bien);

    $this->actingAs(Profesional::factory()->create()->user)->get(route('panel.registro.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('personas.0.alias', 'Ana')
            ->where('personas.0.ultimo_motivo', 'Convivencia laboral')
            ->where('personas.0.semana.6.motivo', 'Convivencia laboral')
            ->where('personas.0.semana.5.motivo', 'Sobrecarga laboral')
            ->where('personas.2.ultimo_motivo', null)
            ->where('motivos.0', ['valor' => 'sobrecarga_laboral', 'etiqueta' => 'Sobrecarga laboral', 'total' => 2])
            ->where('motivos.1.total', 1)
            ->where('motivos.2.total', 0)
            ->where('motivos.3.total', 0)
            // Del más nuevo al más antiguo: Caro (bien, sin motivo), Beto y Ana.
            ->where('recientes.0.motivo', null)
            ->where('recientes.1.motivo', 'Sobrecarga laboral')
            ->where('recientes.2.motivo', 'Convivencia laboral'));

    $asignado = Profesional::factory()->create()->user;
    $caso = Caso::factory()->for($ana)->create(['asignado_a' => $asignado->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($asignado)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registro_semanal.dias.0.motivo', 'convivencia_laboral')
            ->where('registro_semanal.dias.0.motivo_etiqueta', 'Convivencia laboral')
            ->where('registro_semanal.dias.1.motivo', 'sobrecarga_laboral')
            ->where('registro_semanal.motivos.0.total', 1)
            ->where('registro_semanal.motivos.1.total', 1));
});

test('muestra el motivo específico elegido en la app en el registro, los recientes y el caso', function () {
    $ana = personaDelRegistro('Ana');
    CheckIn::factory()->create([
        'app_user_id' => $ana->id,
        'estado' => EstadoCheckIn::Mal,
        'motivo' => MotivoCheckIn::ConvivenciaLaboral,
        'submotivo' => 'hostigamiento',
        'registrado_at' => now()->setTime(9, 0),
    ]);

    $profesional = Profesional::factory()->create()->user;

    $this->actingAs($profesional)->get(route('panel.registro.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('personas.0.ultimo_motivo', 'Convivencia laboral')
            ->where('personas.0.ultimo_submotivo', 'Hostigamiento')
            ->where('personas.0.semana.6.submotivo', 'Hostigamiento')
            ->where('personas.0.semana.6.hora', '09:00')
            ->has('personas.0.semana.6.dia')
            ->where('recientes.0.submotivo', 'Hostigamiento'));

    $caso = Caso::factory()->for($ana)->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnContacto]);

    $this->actingAs($profesional)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registro_semanal.dias.0.submotivo_etiqueta', 'Hostigamiento'));
});

test('marca la emergencia del botón de ayuda y muestra la nota solo al profesional asignado', function () {
    $ana = personaDelRegistro('Ana');
    marcar($ana, EstadoCheckIn::Mal, 'me siento sobrepasada');
    app(TriajeService::class)->solicitarAyuda($ana);

    $asignado = Profesional::factory()->create()->user;
    Caso::query()->where('app_user_id', $ana->id)->update(['asignado_a' => $asignado->id]);
    $otro = Profesional::factory()->create()->user;

    $this->actingAs($asignado)->get(route('panel.registro.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('personas.0.en_emergencia', true)
            ->where('personas.0.semana.6.emergencia', true)
            ->where('personas.0.semana.5.emergencia', false)
            ->where('personas.0.semana.6.nota', 'me siento sobrepasada'));

    // Otro profesional ve la emergencia, pero no el texto escrito por la persona.
    $respuesta = $this->actingAs($otro)->get(route('panel.registro.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('personas.0.en_emergencia', true)
            ->where('personas.0.semana.6.nota', null));
    expect($respuesta->getContent())->not->toContain('me siento sobrepasada');

    $caso = Caso::query()->where('app_user_id', $ana->id)->first();
    $this->actingAs($asignado)->get(route('panel.casos.show', $caso))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registro_semanal.dias.0.emergencia', true)
            ->where('registro_semanal.dias.0.nota', 'me siento sobrepasada'));
});
