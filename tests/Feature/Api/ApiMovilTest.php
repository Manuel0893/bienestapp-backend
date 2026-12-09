<?php

use App\Enums\EstadoCaso;
use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Cargo;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Comuna;
use App\Models\DestinoDerivacion;
use App\Models\Identidad;
use App\Models\Organizacion;
use App\Models\Rubro;
use App\Models\TipoConsentimiento;
use App\Rules\RutChileno;
use App\Services\TriajeService;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\UsuarioMovilSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** Buzón en memoria; `ultimoCodigo()` devuelve el código del último correo enviado. */
function movilSmsFalso(): object
{
    return buzonFalso();
}

/** Cabeceras con el token de un usuario nuevo. */
function movilAutenticado(?AppUser $appUser = null): array
{
    $appUser ??= AppUser::factory()->create();

    return ['Authorization' => 'Bearer '.$appUser->createToken('movil')->plainTextToken];
}

/** @return array<string, mixed> */
function movilDatosDeRegistro(string $codigo, array $cambios = []): array
{
    return [
        'correo' => 'nueva@ejemplo.test',
        'codigo' => $codigo,
        'nombre_completo' => 'Persona Ficticia',
        'rut' => '11.111.111-1',
        'telefono' => '+56911112222',
        'alias' => 'Ficticio',
        'comuna_id' => Comuna::factory()->create()->id,
        'rango_edad' => '30-44',
        'consentimientos' => ['compartir_profesional'],
        'politica_version' => config('privacidad.version'),
        'dispositivo_id' => 'disp-1',
        'dispositivo_nombre' => 'Teléfono de prueba',
        ...$cambios,
    ];
}

test('los catalogos son publicos y no incluyen el estado omitido', function () {
    Comuna::factory()->create();
    Rubro::create(['nombre' => 'Minería']);
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);

    $respuesta = $this->getJson('/api/v1/catalogos')->assertOk();

    expect($respuesta->json('estados_checkin'))->toHaveCount(2)
        ->and(collect($respuesta->json('estados_checkin'))->pluck('valor')->all())->toBe(['bien', 'mal'])
        ->and($respuesta->json('comunas'))->toHaveCount(1)
        ->and($respuesta->json('rangos_edad'))->toContain('30-44');
});

test('el registro completo crea cuenta, identidad separada, consentimiento y sesion', function () {
    $sms = movilSmsFalso();
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);

    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'Nueva@Ejemplo.Test'])->assertStatus(202);

    $respuesta = $this->postJson('/api/v1/registro', movilDatosDeRegistro($sms->ultimoCodigo(), ['rut' => '22.222.222-2']))
        ->assertCreated()
        ->assertJsonPath('tipo', 'Bearer');

    $appUser = AppUser::query()->where('alias', 'Ficticio')->sole();
    $identidad = Identidad::query()->conCorreo('nueva@ejemplo.test')->sole();

    expect($identidad->codigo_interno)->toBe($appUser->codigo_interno)
        ->and($appUser->consentimientos()->activos()->count())->toBe(1)
        ->and($appUser->dispositivos()->count())->toBe(1)
        ->and($appUser->hora_checkin)->toStartWith('17:00')
        ->and($appUser->jornada_dias)->toBe([1, 2, 3, 4, 5])
        ->and($appUser->jornada_inicio)->toStartWith('08:00');

    $this->withToken($respuesta->json('token'))->getJson('/api/v1/perfil')->assertOk()->assertJsonPath('data.alias', 'Ficticio');
});

test('registrarse con un correo ya registrado falla igual que con un codigo malo', function () {
    $sms = movilSmsFalso();
    $existente = AppUser::factory()->create();
    Identidad::factory()->create(['codigo_interno' => $existente->codigo_interno, 'correo' => 'nueva@ejemplo.test']);

    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'nueva@ejemplo.test'])->assertStatus(202);
    expect($sms->mensajes)->toBeEmpty();

    $yaRegistrado = $this->postJson('/api/v1/registro', movilDatosDeRegistro('123456'));
    $codigoMalo = $this->postJson('/api/v1/registro', movilDatosDeRegistro('123456', ['correo' => 'otra@ejemplo.test']));

    expect($yaRegistrado->status())->toBe(422)
        ->and($yaRegistrado->json())->toBe($codigoMalo->json())
        ->and(AppUser::count())->toBe(1);
});

test('el registro valida comuna, edad y consentimientos', function () {
    movilSmsFalso();

    $this->postJson('/api/v1/registro', movilDatosDeRegistro('123456', [
        'comuna_id' => 99999, 'rango_edad' => '10-17', 'consentimientos' => ['inventado'],
    ]))->assertJsonValidationErrors(['comuna_id', 'rango_edad', 'consentimientos.0']);
});

test('el check-in se registra una vez al dia y no devuelve el resultado del triaje', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    $this->getJson('/api/v1/check-ins/hoy', $cabeceras)->assertOk()->assertJsonPath('data', null);

    $this->postJson('/api/v1/check-ins', ['estado' => 'bien'], $cabeceras)
        ->assertCreated()
        ->assertJsonPath('data.estado', 'bien')
        ->assertJsonMissingPath('data.nivel')
        ->assertJsonMissingPath('data.caso');

    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'sobrecarga_laboral'], $cabeceras)->assertUnprocessable();
    $this->getJson('/api/v1/check-ins/hoy', $cabeceras)->assertJsonPath('data.estado', 'bien');
    expect($appUser->checkIns()->count())->toBe(1);
});

test('el check-in rechaza omitido y estados desconocidos', function () {
    $cabeceras = movilAutenticado();

    $this->postJson('/api/v1/check-ins', ['estado' => 'omitido'], $cabeceras)->assertJsonValidationErrors('estado');
    $this->postJson('/api/v1/check-ins', ['estado' => 'furioso'], $cabeceras)->assertJsonValidationErrors('estado');
});

test('un estado que no es bien exige elegir el motivo y lo guarda', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    // Sin motivo, o con uno que no existe, no se guarda nada.
    $this->postJson('/api/v1/check-ins', ['estado' => 'mal'], $cabeceras)->assertJsonValidationErrors('motivo');
    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'aburrimiento'], $cabeceras)->assertJsonValidationErrors('motivo');
    expect($appUser->checkIns()->count())->toBe(0);

    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'convivencia_laboral'], $cabeceras)
        ->assertCreated()
        ->assertJsonPath('data.motivo', 'convivencia_laboral')
        ->assertJsonPath('data.motivo_etiqueta', 'Convivencia laboral');

    $this->getJson('/api/v1/check-ins/hoy', $cabeceras)->assertJsonPath('data.motivo', 'convivencia_laboral');
    expect($appUser->checkIns()->first()->motivo)->toBe(MotivoCheckIn::ConvivenciaLaboral);
});

test('los estados anteriores se retiraron: la API solo acepta bien o mal y el catalogo no los ofrece', function () {
    foreach (['cansado', 'mal_emocional', 'mal_fisico'] as $anterior) {
        $this->postJson('/api/v1/check-ins', ['estado' => $anterior, 'motivo' => 'sobrecarga_laboral'], movilAutenticado())
            ->assertJsonValidationErrors('estado');
    }

    $this->getJson('/api/v1/catalogos')->assertOk()->assertJsonPath('estados_checkin.*.valor', ['bien', 'mal']);
});

test('con el motivo otro la explicacion es obligatoria y con los demas es opcional', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    // «Otro» sin explicación, o con una explicación vacía, no se guarda.
    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'otro'], $cabeceras)->assertJsonValidationErrors('nota');
    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'otro', 'nota' => '  '], $cabeceras)->assertJsonValidationErrors('nota');
    expect($appUser->checkIns()->count())->toBe(0);

    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'otro', 'nota' => 'Cambio de turno sin aviso'], $cabeceras)
        ->assertCreated()
        ->assertJsonPath('data.motivo', 'otro')
        ->assertJsonPath('data.nota', 'Cambio de turno sin aviso');

    // Con otro motivo la descripción es opcional. Se olvida la sesión anterior: el guard recuerda al usuario dentro de la misma prueba.
    app('auth')->forgetGuards();
    $otra = AppUser::factory()->create();
    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'personal_en_hogar'], movilAutenticado($otra))
        ->assertCreated()
        ->assertJsonPath('data.nota', null);
});

test('el estado bien no lleva motivo y el catalogo publica las opciones', function () {
    $this->postJson('/api/v1/check-ins', ['estado' => 'bien', 'motivo' => 'sobrecarga_laboral'], movilAutenticado())
        ->assertJsonValidationErrors('motivo');

    $this->getJson('/api/v1/catalogos')->assertOk()
        ->assertJsonPath('motivos_checkin.*.valor', ['sobrecarga_laboral', 'convivencia_laboral', 'personal_en_hogar', 'otro'])
        ->assertJsonPath('motivos_checkin.1.subopciones.1', ['valor' => 'hostigamiento', 'etiqueta' => 'Hostigamiento'])
        ->assertJsonPath('motivos_checkin.3.subopciones', []);
});

test('un omitido del sistema cuenta como no respondido y el usuario puede responder', function () {
    $appUser = AppUser::factory()->create();
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Omitido, 'registrado_at' => now()]);
    $cabeceras = movilAutenticado($appUser);

    $this->getJson('/api/v1/check-ins/hoy', $cabeceras)->assertJsonPath('data', null);
    $this->postJson('/api/v1/check-ins', ['estado' => 'bien'], $cabeceras)->assertCreated();
});

test('responder tarde conserva el omitido y agrega la respuesta como otra fila', function () {
    $appUser = AppUser::factory()->create();
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Omitido, 'registrado_at' => now()]);
    $cabeceras = movilAutenticado($appUser);

    $this->postJson('/api/v1/check-ins', ['estado' => 'bien'], $cabeceras)->assertCreated();

    expect($appUser->checkIns()->pluck('estado')->all())->toEqualCanonicalizing([EstadoCheckIn::Omitido, EstadoCheckIn::Bien]);
    $this->postJson('/api/v1/check-ins', ['estado' => 'bien'], $cabeceras)->assertStatus(422);
});

test('el historial solo trae los ultimos 30 dias del propio usuario', function () {
    $appUser = AppUser::factory()->create();
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => now()->subDays(2)]);
    CheckIn::factory()->for($appUser)->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => now()->subDays(40)]);
    CheckIn::factory()->create(['estado' => EstadoCheckIn::Bien, 'registrado_at' => now()->subDay()]);

    $this->getJson('/api/v1/check-ins', movilAutenticado($appUser))->assertOk()->assertJsonCount(1, 'data');
});

test('el perfil se actualiza parcialmente y no expone identificadores', function () {
    $appUser = AppUser::factory()->create(['alias' => 'Antes']);
    $cabeceras = movilAutenticado($appUser);

    $this->patchJson('/api/v1/perfil', ['alias' => 'Despues', 'hora_checkin' => '16:30', 'pausado_hasta' => now()->addDays(3)->toDateString()], $cabeceras)
        ->assertOk()
        ->assertJsonPath('data.alias', 'Despues')
        ->assertJsonPath('data.hora_checkin', '16:30')
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.codigo_interno');

    $this->patchJson('/api/v1/perfil', ['pausado_hasta' => null], $cabeceras)->assertJsonPath('data.pausado_hasta', null);
    $this->patchJson('/api/v1/perfil', ['comuna_id' => 99999], $cabeceras)->assertJsonValidationErrors('comuna_id');
});

test('los consentimientos se otorgan, revocan y listan', function () {
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);
    TipoConsentimiento::create(['codigo' => 'identidad_emergencia', 'descripcion' => 'Otra descripción']);
    // Heredado del módulo de contactos (retirado): puede existir en bases antiguas pero no se ofrece.
    TipoConsentimiento::create(['codigo' => 'alertar_contactos', 'descripcion' => 'Retirado']);
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    $this->putJson('/api/v1/consentimientos/compartir_profesional', [], $cabeceras)->assertOk()->assertJsonPath('otorgado', true);
    $this->getJson('/api/v1/consentimientos', $cabeceras)
        ->assertJsonPath('data.0.otorgado', true)
        ->assertJsonPath('data.1.otorgado', false)
        ->assertJsonCount(2, 'data');

    $this->deleteJson('/api/v1/consentimientos/compartir_profesional', [], $cabeceras)->assertOk()->assertJsonPath('otorgado', false);
    expect($appUser->consentimientos()->activos()->count())->toBe(0)
        ->and($appUser->consentimientos()->count())->toBe(1);

    $this->putJson('/api/v1/consentimientos/inventado', [], $cabeceras)->assertNotFound();
    $this->deleteJson('/api/v1/consentimientos/inventado', [], $cabeceras)->assertNotFound();
});

test('todas las rutas privadas exigen token', function () {
    foreach ([['get', '/api/v1/perfil'], ['get', '/api/v1/check-ins'], ['post', '/api/v1/check-ins'], ['get', '/api/v1/consentimientos']] as [$metodo, $ruta]) {
        $this->{$metodo.'Json'}($ruta)->assertUnauthorized();
    }
});

test('el boton de ayuda abre un caso rojo y entrega los numeros de ayuda', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(10, 0)); // miércoles, dentro de la jornada
    $comuna = Comuna::factory()->create();
    $appUser = AppUser::factory()->create(['comuna_id' => $comuna->id]);
    DestinoDerivacion::create(['nombre' => 'Línea de ayuda ficticia', 'tipo' => 'linea_ayuda', 'telefono' => '*4141']);
    $local = DestinoDerivacion::create(['nombre' => 'CESFAM de la comuna', 'tipo' => 'red_publica', 'telefono' => '600 000 000']);
    $local->comunas()->attach($comuna->id);
    DestinoDerivacion::create(['nombre' => 'CESFAM de otra comuna', 'tipo' => 'red_publica', 'telefono' => null])
        ->comunas()->attach(Comuna::factory()->create()->id);

    $respuesta = $this->postJson('/api/v1/ayuda', [], movilAutenticado($appUser))
        ->assertOk()
        ->assertJsonPath('registrada', true)
        ->assertJsonMissingPath('caso');

    expect(collect($respuesta->json('recursos'))->pluck('nombre')->all())
        ->toContain('Línea de ayuda ficticia', 'CESFAM de la comuna')
        ->not->toContain('CESFAM de otra comuna');

    $caso = $appUser->casos()->sole();

    expect($caso->nivel)->toBe(NivelCaso::Rojo)
        ->and($caso->motivos()->pluck('nombre')->all())->toBe([TriajeService::MOTIVO_SOLICITUD]);
});

test('pulsar ayuda varias veces no duplica el caso y escala uno amarillo', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(10, 0)); // miércoles, dentro de la jornada
    $appUser = AppUser::factory()->create();
    $amarillo = Caso::factory()->for($appUser)->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);
    $cabeceras = movilAutenticado($appUser);

    $this->postJson('/api/v1/ayuda', [], $cabeceras)->assertOk();
    $this->postJson('/api/v1/ayuda', [], $cabeceras)->assertOk();

    expect($appUser->casos()->count())->toBe(1)
        ->and($amarillo->fresh()->nivel)->toBe(NivelCaso::Rojo);
});

test('si el caso no se puede registrar igual recibe los numeros y se le dice la verdad', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(10, 0)); // miércoles, dentro de la jornada
    $appUser = AppUser::factory()->create();
    DestinoDerivacion::create(['nombre' => 'Línea de ayuda ficticia', 'tipo' => 'linea_ayuda', 'telefono' => '131']);
    $this->mock(TriajeService::class)
        ->shouldReceive('solicitarAyuda')->andThrow(new RuntimeException('falla simulada'));

    $this->postJson('/api/v1/ayuda', [], movilAutenticado($appUser))
        ->assertOk()
        ->assertJsonPath('registrada', false)
        ->assertJsonPath('recursos.0.telefono', '131');

    expect($appUser->casos()->count())->toBe(0);
});

test('el boton de ayuda exige sesion', function () {
    $this->postJson('/api/v1/ayuda')->assertUnauthorized();
});

test('fuera de la jornada laboral el boton de ayuda no esta disponible y no abre ningun caso', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    foreach ([[18, 20, 0], [21, 10, 0]] as [$dia, $hora, $minuto]) { // miércoles 20:00 y sábado 10:00
        $this->travelTo(now()->setDate(2026, 11, $dia)->setTime($hora, $minuto));

        $this->postJson('/api/v1/ayuda', [], $cabeceras)
            ->assertForbidden()
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('registrada', false);
    }

    expect($appUser->casos()->count())->toBe(0);
});

test('la jornada es propia de cada persona: con otro horario el boton cambia de disponibilidad', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(20, 30));
    $nocturno = AppUser::factory()->create(['jornada_inicio' => '14:00:00', 'jornada_fin' => '22:00:00', 'hora_checkin' => '20:00:00']);

    $this->postJson('/api/v1/ayuda', [], movilAutenticado($nocturno))->assertOk()->assertJsonPath('disponible', true);
});

test('el perfil informa la jornada y si la ayuda esta disponible ahora', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(10, 0));
    $this->getJson('/api/v1/perfil', $cabeceras)
        ->assertJsonPath('data.jornada_dias', [1, 2, 3, 4, 5])
        ->assertJsonPath('data.jornada_inicio', '08:00')
        ->assertJsonPath('data.jornada_fin', '18:00')
        ->assertJsonPath('data.ayuda_disponible', true);

    $this->travelTo(now()->setTime(21, 0));
    $this->getJson('/api/v1/perfil', $cabeceras)->assertJsonPath('data.ayuda_disponible', false);
});

test('la jornada se edita y la hora del check-in debe caer dentro de ella', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    $this->patchJson('/api/v1/perfil', ['jornada_dias' => [1, 2, 3, 4], 'jornada_inicio' => '09:00', 'jornada_fin' => '15:00', 'hora_checkin' => '14:00'], $cabeceras)
        ->assertOk()->assertJsonPath('data.jornada_dias', [1, 2, 3, 4])->assertJsonPath('data.hora_checkin', '14:00');

    // La hora ya guardada (14:00) quedaría fuera de la nueva jornada.
    $this->patchJson('/api/v1/perfil', ['jornada_fin' => '13:00'], $cabeceras)->assertJsonValidationErrors('hora_checkin');
    $this->patchJson('/api/v1/perfil', ['hora_checkin' => '19:00'], $cabeceras)->assertJsonValidationErrors('hora_checkin');
    $this->patchJson('/api/v1/perfil', ['jornada_inicio' => '10:00', 'jornada_fin' => '10:30'], $cabeceras)->assertJsonValidationErrors('jornada_fin');
    $this->patchJson('/api/v1/perfil', ['jornada_dias' => [1, 9]], $cabeceras)->assertJsonValidationErrors('jornada_dias.1');
    $this->patchJson('/api/v1/perfil', ['jornada_dias' => []], $cabeceras)->assertJsonValidationErrors('jornada_dias');
});

test('el registro admite una jornada propia y fija una hora de check-in por defecto dentro de ella', function () {
    $sms = movilSmsFalso();
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);
    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'nueva@ejemplo.test'])->assertStatus(202);

    $this->postJson('/api/v1/registro', movilDatosDeRegistro($sms->ultimoCodigo(), ['jornada_dias' => [2, 3, 4], 'jornada_inicio' => '09:00', 'jornada_fin' => '13:00']))->assertCreated();

    $appUser = AppUser::query()->where('alias', 'Ficticio')->sole();

    expect($appUser->jornada_dias)->toBe([2, 3, 4])->and($appUser->hora_checkin)->toStartWith('12:00');
});

test('el registro rechaza una hora de check-in fuera de la jornada', function () {
    movilSmsFalso();
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);

    $this->postJson('/api/v1/registro', movilDatosDeRegistro('123456', ['hora_checkin' => '21:00']))->assertJsonValidationErrors('hora_checkin');
});

test('con AYUDA_SOLO_EN_JORNADA apagado el boton de ayuda funciona a toda hora', function () {
    config(['seguimiento.ayuda_solo_en_jornada' => false]);
    $this->travelTo(now()->setDate(2026, 11, 21)->setTime(23, 0)); // sábado de noche
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    $this->postJson('/api/v1/ayuda', [], $cabeceras)->assertOk()->assertJsonPath('disponible', true);
    $this->getJson('/api/v1/perfil', $cabeceras)->assertJsonPath('data.ayuda_disponible', true);
    expect($appUser->casos()->count())->toBe(1);
});

test('el acceso demo entra con usuario y contrasena solo si esta habilitado', function () {
    $appUser = AppUser::factory()->create(['alias' => 'usuario1']);
    $cuerpo = ['usuario' => 'usuario1', 'password' => 'password', 'dispositivo_id' => 'disp-1', 'dispositivo_nombre' => 'Teléfono de prueba'];

    $this->postJson('/api/v1/demo/login', $cuerpo)->assertNotFound(); // apagado por defecto

    config(['seguimiento.acceso_demo.habilitado' => true]);

    $respuesta = $this->postJson('/api/v1/demo/login', $cuerpo)->assertOk()->assertJsonPath('tipo', 'Bearer');
    $this->withToken($respuesta->json('token'))->getJson('/api/v1/yo')->assertOk()->assertJson(['alias' => $appUser->alias]);

    $this->postJson('/api/v1/demo/login', [...$cuerpo, 'password' => 'otra'])->assertUnprocessable();
    $this->postJson('/api/v1/demo/login', [...$cuerpo, 'usuario' => 'desconocido'])->assertUnprocessable();
    // Un alias real que no esté en la lista permitida tampoco entra.
    AppUser::factory()->create(['alias' => 'otro_usuario']);
    $this->postJson('/api/v1/demo/login', [...$cuerpo, 'usuario' => 'otro_usuario'])->assertUnprocessable();
});

test('en produccion el acceso demo responde 404 aunque este activado', function () {
    config(['seguimiento.acceso_demo.habilitado' => true]);
    app()->detectEnvironment(fn () => 'production');

    $this->postJson('/api/v1/demo/login', ['usuario' => 'usuario1', 'password' => 'password', 'dispositivo_id' => 'd', 'dispositivo_nombre' => 'n'])->assertNotFound();
});

test('el seeder de usuario1 crea la cuenta de prueba del colegio con historial', function () {
    $this->seed(CatalogosSeeder::class);
    $this->seed(UsuarioMovilSeeder::class);
    $this->seed(UsuarioMovilSeeder::class); // idempotente

    $usuario = AppUser::query()->where('alias', 'usuario1')->sole();

    expect($usuario->rubro->nombre)->toBe('Colegio')
        ->and($usuario->checkIns()->count())->toBe(8)
        ->and($usuario->checkIns()->whereDate('registrado_at', today())->count())->toBe(0)
        ->and(Identidad::query()->conCorreo(UsuarioMovilSeeder::CORREO)->count())->toBe(1);
});

test('el registro exige aceptar la version vigente de la politica de privacidad y deja constancia', function () {
    $sms = movilSmsFalso();
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);
    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'nueva@ejemplo.test'])->assertAccepted();

    $datos = movilDatosDeRegistro($sms->ultimoCodigo());
    unset($datos['politica_version']);

    $this->postJson('/api/v1/registro', $datos)->assertJsonValidationErrors('politica_version');
    $this->postJson('/api/v1/registro', [...$datos, 'politica_version' => '0.1'])->assertJsonValidationErrors('politica_version');
    expect(AppUser::query()->count())->toBe(0);

    $this->travelTo(now()->startOfSecond());
    $this->postJson('/api/v1/registro', [...$datos, 'politica_version' => config('privacidad.version')])->assertCreated();

    $appUser = AppUser::query()->sole();

    expect($appUser->politica_version)->toBe(config('privacidad.version'))
        ->and($appUser->politica_aceptada_at->equalTo(now()))->toBeTrue();
});

test('nombre, RUT y telefono son obligatorios al registrarse', function () {
    $sms = buzonFalso();
    $datos = movilDatosDeRegistro('123456');

    foreach (['nombre_completo', 'rut', 'telefono'] as $campo) {
        $sinCampo = array_diff_key($datos, [$campo => true]);
        $this->postJson('/api/v1/registro', $sinCampo)->assertJsonValidationErrors($campo);
        $this->postJson('/api/v1/registro', [...$datos, $campo => ''])->assertJsonValidationErrors($campo);
    }
});

test('un RUT con digito verificador incorrecto se rechaza y uno valido se guarda normalizado', function () {
    $sms = buzonFalso();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'nueva@ejemplo.test']);

    $this->postJson('/api/v1/registro', movilDatosDeRegistro('123456', ['rut' => '11.111.111-2']))
        ->assertJsonValidationErrors('rut');

    expect(RutChileno::esValido('11.111.111-1'))->toBeTrue()
        ->and(RutChileno::esValido('12345678-5'))->toBeTrue()
        ->and(RutChileno::esValido('abc'))->toBeFalse()
        ->and(RutChileno::normalizar('11.111.111-1'))->toBe('11111111-1');
});

test('el submotivo debe pertenecer al motivo elegido y se guarda en el check-in', function () {
    $appUser = AppUser::factory()->create();
    $cabeceras = movilAutenticado($appUser);

    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'convivencia_laboral', 'submotivo' => 'economico'], $cabeceras)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('submotivo');

    $this->postJson('/api/v1/check-ins', ['estado' => 'mal', 'motivo' => 'convivencia_laboral', 'submotivo' => 'hostigamiento'], $cabeceras)
        ->assertCreated()
        ->assertJsonPath('data.submotivo_etiqueta', 'Hostigamiento');

    expect($appUser->checkIns()->first()->submotivo)->toBe('hostigamiento');
});

test('el comando crea la organizacion con un codigo de invitacion', function () {
    $this->artisan('organizacion:crear', ['nombre' => 'Escuela Ficticia', 'tipo' => 'escuela'])->assertSuccessful();

    $organizacion = Organizacion::firstWhere('nombre', 'Escuela Ficticia');

    expect($organizacion->codigo_invitacion)->toHaveLength(8)->and($organizacion->tipo->value)->toBe('escuela');

    $this->artisan('organizacion:crear', ['nombre' => 'X', 'tipo' => 'otra'])->assertFailed();
});

test('verificar un codigo devuelve la organizacion y uno invalido o inactivo da 404', function () {
    $organizacion = Organizacion::factory()->escuela()->create();
    $inactiva = Organizacion::factory()->create(['activa' => false]);

    $this->postJson('/api/v1/organizaciones/verificar', ['codigo' => strtolower($organizacion->codigo_invitacion)])
        ->assertOk()
        ->assertJsonPath('tipo', 'escuela');

    $this->postJson('/api/v1/organizaciones/verificar', ['codigo' => $inactiva->codigo_invitacion])->assertNotFound();
    $this->postJson('/api/v1/organizaciones/verificar', ['codigo' => 'NOEXISTE'])->assertNotFound();
});

test('el catalogo publica los cargos con su tipo de organizacion', function () {
    Cargo::factory()->escuela()->create(['nombre' => 'Docente ficticio']);

    $this->getJson('/api/v1/catalogos')->assertOk()
        ->assertJsonFragment(['tipo' => 'escuela', 'nombre' => 'Docente ficticio']);
});

test('el perfil muestra la organizacion y el cargo de la persona', function () {
    $organizacion = Organizacion::factory()->create(['nombre' => 'Empresa Ficticia']);
    $cargo = Cargo::factory()->create(['nombre' => 'Operario ficticio']);
    $appUser = AppUser::factory()->create(['organizacion_id' => $organizacion->id, 'cargo_id' => $cargo->id]);

    $this->getJson('/api/v1/perfil', movilAutenticado($appUser))
        ->assertJsonPath('data.organizacion', 'Empresa Ficticia')
        ->assertJsonPath('data.cargo', 'Operario ficticio');
});

test('el registro guarda la organizacion por codigo y el cargo de su tipo', function () {
    $sms = movilSmsFalso();
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);
    $escuela = Organizacion::factory()->escuela()->create();
    $cargo = Cargo::factory()->escuela()->create();

    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'nueva@ejemplo.test'])->assertStatus(202);
    $this->postJson('/api/v1/registro', movilDatosDeRegistro($sms->ultimoCodigo(), [
        'codigo_organizacion' => strtolower($escuela->codigo_invitacion),
        'cargo_id' => $cargo->id,
    ]))->assertCreated();

    $appUser = AppUser::query()->where('alias', 'Ficticio')->sole();

    expect($appUser->organizacion_id)->toBe($escuela->id)->and($appUser->cargo_id)->toBe($cargo->id);
});

test('el registro rechaza un codigo inexistente y un cargo de otro tipo de organizacion', function () {
    $sms = movilSmsFalso();
    TipoConsentimiento::create(['codigo' => 'compartir_profesional', 'descripcion' => 'Descripción de prueba']);
    $escuela = Organizacion::factory()->escuela()->create();
    $cargoEmpresa = Cargo::factory()->create();

    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'nueva@ejemplo.test'])->assertStatus(202);
    $codigo = $sms->ultimoCodigo();

    $this->postJson('/api/v1/registro', movilDatosDeRegistro($codigo, ['codigo_organizacion' => 'NOEXISTE']))
        ->assertJsonValidationErrors('codigo_organizacion');

    $this->postJson('/api/v1/registro', movilDatosDeRegistro($codigo, ['codigo_organizacion' => $escuela->codigo_invitacion, 'cargo_id' => $cargoEmpresa->id]))
        ->assertJsonValidationErrors('cargo_id');

    $this->postJson('/api/v1/registro', movilDatosDeRegistro($codigo, ['cargo_id' => $cargoEmpresa->id]))
        ->assertJsonValidationErrors('cargo_id');

    expect(AppUser::query()->where('alias', 'Ficticio')->exists())->toBeFalse();
});
