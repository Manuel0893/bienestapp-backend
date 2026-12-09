<?php

use App\Contracts\ProveedorIa;
use App\Enums\EstadoCaso;
use App\Enums\EstadoCheckIn;
use App\Enums\ModalidadAtencion;
use App\Enums\NivelCaso;
use App\Enums\TemaChat;
use App\Enums\TipoEventoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\DestinoDerivacion;
use App\Models\MensajeIa;
use App\Models\TipoConsentimiento;
use App\Services\AsistenteService;
use App\Services\ConsentimientoService;
use App\Services\PurgaDatosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['asistente.habilitado' => true]);
    // Miércoles dentro de la jornada por defecto (lunes a viernes, 08:00 a 18:00).
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(10, 0));
});

/** Proveedor de IA falso para el chat. Guarda los mensajes que recibió. */
function chatProveedorFalso(string|Throwable $respuesta): object
{
    $falso = new class($respuesta) implements ProveedorIa
    {
        public int $llamadas = 0;

        public string $instrucciones = '';

        /** @var list<array{rol: string, texto: string}> */
        public array $mensajes = [];

        public function __construct(private string|Throwable $respuesta) {}

        public function generar(string $instrucciones, string $entrada): string
        {
            return '{}';
        }

        public function conversar(string $instrucciones, array $mensajes): string
        {
            $this->llamadas++;
            $this->instrucciones = $instrucciones;
            $this->mensajes = $mensajes;

            if ($this->respuesta instanceof Throwable) {
                throw $this->respuesta;
            }

            return $this->respuesta;
        }

        public function modelo(): string
        {
            return 'modelo-de-prueba';
        }
    };

    app()->instance(ProveedorIa::class, $falso);

    return $falso;
}

function chatRespuesta(string $texto = 'Respuesta de prueba.', bool $ofrecer = false): string
{
    return json_encode(['respuesta' => $texto, 'ofrecer_profesional' => $ofrecer]);
}

function chatPersona(bool $consiente = true): AppUser
{
    $persona = AppUser::factory()->create();

    if ($consiente) {
        TipoConsentimiento::query()->firstOrCreate(
            ['codigo' => ConsentimientoService::USAR_ASISTENTE_IA],
            ['descripcion' => 'Usar el asistente de IA'],
        );
        app(ConsentimientoService::class)->otorgar($persona, ConsentimientoService::USAR_ASISTENTE_IA);
    }

    return $persona;
}

function chatCabeceras(AppUser $persona): array
{
    // El guard recuerda al usuario de la petición anterior dentro del mismo test: se olvida para cambiar de persona.
    app('auth')->forgetGuards();

    return ['Authorization' => 'Bearer '.$persona->createToken('movil')->plainTextToken];
}

test('con consentimiento y dentro de la jornada la persona conversa y los mensajes quedan cifrados', function () {
    $ia = chatProveedorFalso(chatRespuesta('Qué bueno que lo cuentas.'));
    $persona = chatPersona();

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Estoy agotado por el turno'], chatCabeceras($persona))
        ->assertCreated()
        ->assertJsonPath('data.usuario.texto', 'Estoy agotado por el turno')
        ->assertJsonPath('data.asistente.texto', 'Qué bueno que lo cuentas.')
        ->assertJsonPath('data.riesgo', false);

    expect($ia->llamadas)->toBe(1)
        ->and(DB::table('mensajes_ia')->pluck('contenido')->implode(' '))->not->toContain('agotado')
        ->and($persona->casos()->count())->toBe(0);

    $this->getJson('/api/v1/asistente', chatCabeceras($persona))
        ->assertOk()
        ->assertJsonPath('data.disponible', true)
        ->assertJsonCount(2, 'data.mensajes');
});

test('el historial va a la IA sin datos personales y empezando por la persona', function () {
    $ia = chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();
    $cabeceras = chatCabeceras($persona);

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Mi RUT es 12.345.678-5 y mi correo ana@ejemplo.cl'], $cabeceras)->assertCreated();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Sigo cansado'], $cabeceras)->assertCreated();

    $enviado = json_encode($ia->mensajes);

    expect($ia->mensajes)->toHaveCount(3)
        ->and($ia->mensajes[0]['rol'])->toBe('usuario')
        ->and($ia->mensajes[2]['texto'])->toBe('Sigo cansado')
        ->and($enviado)->not->toContain('12.345.678-5')
        ->and($enviado)->not->toContain('ana@ejemplo.cl')
        ->and($enviado)->toContain('[rut]');
});

test('el contexto incluye el check-in de hoy', function () {
    $ia = chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();
    CheckIn::factory()->create(['app_user_id' => $persona->id, 'estado' => EstadoCheckIn::MalEmocional, 'nota' => 'Día difícil', 'registrado_at' => now()]);

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($persona))->assertCreated();

    expect($ia->instrucciones)->toContain('mal_emocional')->toContain('Día difícil');
});

test('sin consentimiento, apagado, fuera de jornada o con caso rojo el chat no está disponible', function () {
    $ia = chatProveedorFalso(chatRespuesta());

    $sinPermiso = chatPersona(consiente: false);
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($sinPermiso))
        ->assertForbidden()->assertJsonPath('motivo', 'sin_permiso');

    $conRojo = chatPersona();
    Caso::factory()->for($conRojo)->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($conRojo))
        ->assertForbidden()->assertJsonPath('motivo', 'caso_rojo');

    $persona = chatPersona();
    config(['asistente.habilitado' => false]);
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($persona))
        ->assertForbidden()->assertJsonPath('motivo', 'apagado');
    config(['asistente.habilitado' => true]);

    $this->travelTo(now()->setDate(2026, 11, 21)->setTime(10, 0)); // sábado
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($persona))
        ->assertForbidden()->assertJsonPath('motivo', 'fuera_de_jornada');

    expect($ia->llamadas)->toBe(0);
});

test('hay un máximo de mensajes por día', function () {
    chatProveedorFalso(chatRespuesta());
    config(['asistente.chat.maximo_diario' => 2]);
    $persona = chatPersona();
    $cabeceras = chatCabeceras($persona);

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Uno'], $cabeceras)->assertCreated();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Dos'], $cabeceras)->assertCreated();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Tres'], $cabeceras)->assertForbidden()->assertJsonPath('motivo', 'limite');
});

test('una señal de riesgo abre un caso rojo, responde con texto fijo y no llama a la IA', function () {
    $ia = chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();
    DestinoDerivacion::create(['nombre' => 'Línea de ayuda ficticia', 'tipo' => 'linea_ayuda', 'telefono' => '*4141']);

    $respuesta = $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Ya no quiero vivir, quiero hacerme daño'], chatCabeceras($persona))
        ->assertCreated()
        ->assertJsonPath('data.riesgo', true)
        ->assertJsonPath('data.ofrecer_profesional', true);

    $caso = $persona->casos()->sole();

    expect($ia->llamadas)->toBe(0)
        ->and($respuesta->json('data.asistente.texto'))->toContain('institución de prevención')
        ->and(collect($respuesta->json('data.recursos'))->pluck('nombre')->all())->toContain('Línea de ayuda ficticia')
        ->and($caso->nivel)->toBe(NivelCaso::Rojo)
        ->and($caso->motivos()->pluck('nombre')->all())->toBe([AsistenteService::MOTIVO_RIESGO])
        ->and(MensajeIa::query()->where('es_crisis', true)->count())->toBe(2);
});

test('una señal de riesgo escala un caso amarillo existente sin duplicarlo', function () {
    chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();
    $amarillo = Caso::factory()->for($persona)->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'pienso en el suicidio'], chatCabeceras($persona))->assertCreated();

    expect($persona->casos()->count())->toBe(1)
        ->and($amarillo->fresh()->nivel)->toBe(NivelCaso::Rojo);
});

test('si la IA falla no se guarda nada y la persona recibe un aviso', function () {
    chatProveedorFalso(new RuntimeException('caída del proveedor'));
    $persona = chatPersona();

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($persona))
        ->assertStatus(503)
        ->assertJsonPath('mensaje', fn (string $mensaje): bool => str_contains($mensaje, 'Necesito ayuda'));

    expect(MensajeIa::query()->count())->toBe(0);
});

test('una respuesta que no es JSON se muestra igual como texto', function () {
    chatProveedorFalso('Respira profundo un minuto.');

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras(chatPersona()))
        ->assertCreated()
        ->assertJsonPath('data.asistente.texto', 'Respira profundo un minuto.')
        ->assertJsonPath('data.ofrecer_profesional', false);
});

test('el mensaje es obligatorio y tiene un largo máximo', function () {
    chatProveedorFalso(chatRespuesta());
    $cabeceras = chatCabeceras(chatPersona());

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => ''], $cabeceras)->assertUnprocessable();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => str_repeat('a', 501)], $cabeceras)->assertUnprocessable();
});

test('solo se ofrece hablar con un profesional cuando la IA lo sugiere, no de entrada', function () {
    chatProveedorFalso(chatRespuesta('Te escucho.', ofrecer: true));
    $persona = chatPersona();
    CheckIn::factory()->create(['app_user_id' => $persona->id, 'estado' => EstadoCheckIn::Cansado, 'registrado_at' => now()]);
    $cabeceras = chatCabeceras($persona);

    $this->getJson('/api/v1/asistente', $cabeceras)->assertJsonPath('data.ofrecer_profesional', false);

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], $cabeceras)->assertJsonPath('data.ofrecer_profesional', true);
    $this->getJson('/api/v1/asistente', $cabeceras)->assertJsonPath('data.ofrecer_profesional', true);
});

test('tras el check-in la IA abre la conversación con un saludo y no lo repite', function () {
    $ia = chatProveedorFalso(chatRespuesta('Hola, vi que hoy te sientes cansado. ¿Qué tal va el turno?'));
    $persona = chatPersona();
    CheckIn::factory()->create(['app_user_id' => $persona->id, 'estado' => EstadoCheckIn::Cansado, 'nota' => 'Mucho trabajo', 'registrado_at' => now()]);
    $cabeceras = chatCabeceras($persona);

    $this->getJson('/api/v1/asistente', $cabeceras)->assertJsonPath('data.puede_iniciar', true);

    $this->postJson('/api/v1/asistente/iniciar', [], $cabeceras)
        ->assertOk()
        ->assertJsonPath('data.puede_iniciar', false)
        ->assertJsonCount(1, 'data.mensajes')
        ->assertJsonPath('data.mensajes.0.rol', 'asistente');

    $this->postJson('/api/v1/asistente/iniciar', [], $cabeceras)->assertJsonCount(1, 'data.mensajes');

    expect($ia->llamadas)->toBe(1)
        ->and($ia->mensajes[0]['texto'])->toBe(AsistenteService::APERTURA)
        ->and($ia->instrucciones)->toContain('cansado');

    // Al responder, el saludo viaja como contexto y la conversación parte por un turno de la persona.
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Bien, algo pesado'], $cabeceras)->assertCreated();

    expect($ia->mensajes)->toHaveCount(3)
        ->and($ia->mensajes[0]['rol'])->toBe('usuario')
        ->and($ia->mensajes[1]['rol'])->toBe('asistente')
        ->and($ia->mensajes[2]['texto'])->toBe('Bien, algo pesado');
});

test('sin check-in de hoy o con el chat bloqueado la IA no abre la conversación', function () {
    $ia = chatProveedorFalso(chatRespuesta());

    $sinCheckIn = chatPersona();
    $this->postJson('/api/v1/asistente/iniciar', [], chatCabeceras($sinCheckIn))->assertOk()->assertJsonCount(0, 'data.mensajes');

    $sinPermiso = chatPersona(consiente: false);
    CheckIn::factory()->create(['app_user_id' => $sinPermiso->id, 'estado' => EstadoCheckIn::Bien, 'registrado_at' => now()]);
    $this->postJson('/api/v1/asistente/iniciar', [], chatCabeceras($sinPermiso))->assertOk()->assertJsonPath('data.disponible', false);

    expect($ia->llamadas)->toBe(0);
});

test('si la IA falla al abrir, no se guarda nada y la persona puede escribir', function () {
    chatProveedorFalso(new RuntimeException('caída'));
    $persona = chatPersona();
    CheckIn::factory()->create(['app_user_id' => $persona->id, 'estado' => EstadoCheckIn::Bien, 'registrado_at' => now()]);

    $this->postJson('/api/v1/asistente/iniciar', [], chatCabeceras($persona))
        ->assertOk()
        ->assertJsonPath('data.disponible', true)
        ->assertJsonCount(0, 'data.mensajes');

    expect(MensajeIa::query()->count())->toBe(0);
});

test('pedir un profesional abre un caso amarillo con el motivo y no depende del permiso de IA', function () {
    $persona = chatPersona(consiente: false);

    $this->postJson('/api/v1/asistente/profesional', ['modalidad' => 'presencial'], chatCabeceras($persona))
        ->assertCreated()
        ->assertJsonPath('registrada', true);

    $caso = $persona->casos()->sole();

    expect($caso->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos()->pluck('nombre')->all())->toBe([ModalidadAtencion::Presencial->motivo()]);
});

test('pedir un profesional con un caso abierto le suma el motivo sin duplicar ni cambiar el nivel', function () {
    $persona = chatPersona();
    $rojo = Caso::factory()->for($persona)->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);

    $this->postJson('/api/v1/asistente/profesional', ['modalidad' => 'en_linea'], chatCabeceras($persona))->assertCreated();

    expect($persona->casos()->count())->toBe(1)
        ->and($rojo->fresh()->nivel)->toBe(NivelCaso::Rojo)
        ->and($rojo->motivos()->pluck('nombre')->all())->toContain(ModalidadAtencion::EnLinea->motivo());
});

test('pedir un profesional fuera de la jornada no abre un caso', function () {
    $this->travelTo(now()->setDate(2026, 11, 21)->setTime(10, 0)); // sábado
    $persona = chatPersona();

    $this->postJson('/api/v1/asistente/profesional', ['modalidad' => 'en_linea'], chatCabeceras($persona))->assertForbidden();
    $this->postJson('/api/v1/asistente/profesional', ['modalidad' => 'otra'], chatCabeceras($persona))->assertUnprocessable();

    expect($persona->casos()->count())->toBe(0);
});

test('el chat exige sesión', function () {
    $this->getJson('/api/v1/asistente')->assertUnauthorized();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'])->assertUnauthorized();
    $this->postJson('/api/v1/asistente/iniciar')->assertUnauthorized();
    $this->postJson('/api/v1/asistente/profesional', ['modalidad' => 'en_linea'])->assertUnauthorized();
});

test('la purga de una cuenta borra sus conversaciones con el asistente', function () {
    chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Hola'], chatCabeceras($persona))->assertCreated();
    $persona->delete();

    app(PurgaDatosService::class)->purgar(AppUser::onlyTrashed()->get(), 'prueba');

    expect(DB::table('conversaciones_ia')->count())->toBe(0)
        ->and(DB::table('mensajes_ia')->count())->toBe(0);
});

test('los temas mencionados en el chat quedan en la línea de tiempo del caso abierto sin repetirse y sin el texto', function () {
    chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();
    $caso = Caso::factory()->for($persona)->create(['nivel' => NivelCaso::Amarillo, 'estado' => EstadoCaso::Nuevo, 'asignado_a' => null]);

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'No puedo dormir y mi jefe me grita'], chatCabeceras($persona))->assertCreated();
    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Sigo con insomnio, además tengo estrés'], chatCabeceras($persona))->assertCreated();

    $detalles = $caso->eventos()->where('tipo', TipoEventoCaso::TemaChat)->orderBy('id')->pluck('detalle')->all();

    expect($detalles)->toBe(['Sueño, Conflicto en el trabajo', 'Ansiedad o estrés'])
        ->and(implode(' ', $detalles))->not->toContain('jefe')
        ->and($caso->fresh()->nivel)->toBe(NivelCaso::Amarillo);
});

test('sin un caso abierto los temas no se anotan en ninguna parte', function () {
    chatProveedorFalso(chatRespuesta());
    $persona = chatPersona();

    $this->postJson('/api/v1/asistente/mensajes', ['mensaje' => 'Tengo insomnio'], chatCabeceras($persona))->assertCreated();

    expect(DB::table('caso_eventos')->count())->toBe(0);
});

test('el detector reconoce temas sin importar tildes ni mayúsculas', function () {
    expect(TemaChat::detectar('ESTOY AGOTADA, sin ganas y con DEUDAS... una DEUDA'))
        ->toBe([TemaChat::CargaLaboral, TemaChat::AnimoBajo, TemaChat::Economico])
        ->and(TemaChat::detectar('Hoy fue un día tranquilo'))->toBe([]);
});
