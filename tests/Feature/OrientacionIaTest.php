<?php

use App\Contracts\ProveedorIa;
use App\Enums\EstadoCheckIn;
use App\Enums\NivelCaso;
use App\Enums\NivelOrientacion;
use App\Jobs\GenerarOrientacionIa;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Identidad;
use App\Models\TipoConsentimiento;
use App\Services\CheckInService;
use App\Services\ConsentimientoService;
use App\Services\Ia\BedrockProveedorIa;
use App\Services\OrientacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['asistente.habilitado' => true]);
});

/** Registra un proveedor de IA falso. Devuelve un objeto con `llamadas` y `ultimaEntrada`. */
function iaProveedorFalso(string|Throwable $respuesta): object
{
    $falso = new class($respuesta) implements ProveedorIa
    {
        public int $llamadas = 0;

        public ?string $ultimaEntrada = null;

        public function __construct(private string|Throwable $respuesta) {}

        public function generar(string $instrucciones, string $entrada): string
        {
            $this->llamadas++;
            $this->ultimaEntrada = $entrada;

            if ($this->respuesta instanceof Throwable) {
                throw $this->respuesta;
            }

            return $this->respuesta;
        }

        public function conversar(string $instrucciones, array $mensajes): string
        {
            return $this->generar($instrucciones, json_encode($mensajes));
        }

        public function modelo(): string
        {
            return 'modelo-de-prueba';
        }
    };

    app()->instance(ProveedorIa::class, $falso);

    return $falso;
}

function iaRespuesta(string $nivel, string $resumen = 'Resumen de prueba.'): string
{
    return json_encode(['nivel_sugerido' => $nivel, 'resumen' => $resumen, 'senales' => ['Señal de prueba']]);
}

/** Persona ficticia con o sin el consentimiento de la IA. */
function iaPersona(bool $consiente = true): AppUser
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

function iaCheckIn(AppUser $persona, EstadoCheckIn $estado = EstadoCheckIn::Cansado, ?string $nota = null): CheckIn
{
    return CheckIn::factory()->create(['app_user_id' => $persona->id, 'estado' => $estado, 'nota' => $nota]);
}

test('con consentimiento y una señal, abre un caso amarillo y deja la orientación pendiente de revisión', function () {
    iaProveedorFalso(iaRespuesta('amarillo', 'Cansancio sostenido.'));
    $persona = iaPersona();

    $orientacion = app(OrientacionService::class)->generarPara(iaCheckIn($persona));

    $caso = $persona->casos()->sole();

    expect($orientacion->caso_id)->toBe($caso->id)
        ->and($caso->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos->pluck('nombre')->all())->toBe([OrientacionService::MOTIVO_IA])
        ->and($orientacion->estado_revision->value)->toBe('pendiente')
        ->and($orientacion->nivel_sugerido)->toBe(NivelOrientacion::Amarillo)
        ->and($orientacion->resumen)->toBe('Cansancio sostenido.')
        ->and($orientacion->modelo)->toBe('modelo-de-prueba');
});

test('el resumen y las señales se guardan cifrados', function () {
    iaProveedorFalso(iaRespuesta('amarillo', 'Texto reservado del resumen'));

    app(OrientacionService::class)->generarPara(iaCheckIn(iaPersona()));

    $fila = DB::table('orientaciones_ia')->first();

    expect($fila->resumen)->not->toContain('Texto reservado')
        ->and($fila->senales)->not->toContain('Señal de prueba');
});

test('sin consentimiento no se llama a la IA', function () {
    $ia = iaProveedorFalso(iaRespuesta('amarillo'));

    $resultado = app(OrientacionService::class)->generarPara(iaCheckIn(iaPersona(consiente: false)));

    expect($resultado)->toBeNull()
        ->and($ia->llamadas)->toBe(0)
        ->and(Caso::query()->count())->toBe(0);
});

test('con el consentimiento revocado tampoco se llama a la IA', function () {
    $ia = iaProveedorFalso(iaRespuesta('amarillo'));
    $persona = iaPersona();
    app(ConsentimientoService::class)->revocar($persona, ConsentimientoService::USAR_ASISTENTE_IA);

    expect(app(OrientacionService::class)->generarPara(iaCheckIn($persona)))->toBeNull()
        ->and($ia->llamadas)->toBe(0);
});

test('con un caso rojo abierto no se usa IA', function () {
    $ia = iaProveedorFalso(iaRespuesta('rojo'));
    $persona = iaPersona();
    Caso::factory()->create(['app_user_id' => $persona->id, 'nivel' => NivelCaso::Rojo]);

    expect(app(OrientacionService::class)->generarPara(iaCheckIn($persona)))->toBeNull()
        ->and($ia->llamadas)->toBe(0);
});

test('un "bien" sin nota y un omitido no llaman a la IA', function () {
    $ia = iaProveedorFalso(iaRespuesta('verde'));
    $persona = iaPersona();

    app(OrientacionService::class)->generarPara(iaCheckIn($persona, EstadoCheckIn::Bien));
    app(OrientacionService::class)->generarPara(iaCheckIn($persona, EstadoCheckIn::Omitido));

    expect($ia->llamadas)->toBe(0);
});

test('un "bien" con nota sí se analiza', function () {
    $ia = iaProveedorFalso(iaRespuesta('verde'));

    app(OrientacionService::class)->generarPara(iaCheckIn(iaPersona(), EstadoCheckIn::Bien, 'Un día tranquilo'));

    expect($ia->llamadas)->toBe(1);
});

test('la IA nunca baja el nivel: con un caso amarillo y una sugerencia verde, sigue amarillo', function () {
    iaProveedorFalso(iaRespuesta('verde'));
    $persona = iaPersona();
    $caso = Caso::factory()->create(['app_user_id' => $persona->id, 'nivel' => NivelCaso::Amarillo]);

    $orientacion = app(OrientacionService::class)->generarPara(iaCheckIn($persona));

    expect($orientacion->caso_id)->toBe($caso->id)
        ->and($caso->fresh()->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->fresh()->estado->value)->toBe('nuevo');
});

test('verde sin caso no abre nada ni guarda nada', function () {
    iaProveedorFalso(iaRespuesta('verde'));
    $persona = iaPersona();

    expect(app(OrientacionService::class)->generarPara(iaCheckIn($persona)))->toBeNull()
        ->and($persona->casos()->count())->toBe(0)
        ->and(DB::table('orientaciones_ia')->count())->toBe(0);
});

test('si la IA sugiere rojo solo se abre amarillo: subir a rojo lo decide un profesional', function () {
    iaProveedorFalso(iaRespuesta('rojo'));
    $persona = iaPersona();

    $orientacion = app(OrientacionService::class)->generarPara(iaCheckIn($persona));

    expect($orientacion->nivel_sugerido)->toBe(NivelOrientacion::Rojo)
        ->and($persona->casos()->sole()->nivel)->toBe(NivelCaso::Amarillo);
});

test('con un caso amarillo y una sugerencia roja no se escala solo', function () {
    iaProveedorFalso(iaRespuesta('rojo'));
    $persona = iaPersona();
    $caso = Caso::factory()->create(['app_user_id' => $persona->id, 'nivel' => NivelCaso::Amarillo]);

    app(OrientacionService::class)->generarPara(iaCheckIn($persona));

    expect($caso->fresh()->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos()->pluck('nombre')->all())->toBe([OrientacionService::MOTIVO_IA]);
});

test('si el proveedor falla no se lanza excepción y no queda nada guardado', function () {
    iaProveedorFalso(new RuntimeException('Bedrock caído'));
    $persona = iaPersona();

    expect(app(OrientacionService::class)->generarPara(iaCheckIn($persona)))->toBeNull()
        ->and($persona->casos()->count())->toBe(0);
});

test('una respuesta con formato inválido se descarta', function (string $respuesta) {
    iaProveedorFalso($respuesta);

    expect(app(OrientacionService::class)->generarPara(iaCheckIn(iaPersona())))->toBeNull()
        ->and(DB::table('orientaciones_ia')->count())->toBe(0);
})->with([
    'no es JSON' => 'Claro, aquí tienes mi análisis',
    'nivel inventado' => '{"nivel_sugerido":"morado","resumen":"x","senales":[]}',
    'sin resumen' => '{"nivel_sugerido":"amarillo","senales":[]}',
]);

test('acepta el JSON aunque venga dentro de un bloque de código', function () {
    iaProveedorFalso("```json\n".iaRespuesta('amarillo')."\n```");

    expect(app(OrientacionService::class)->generarPara(iaCheckIn(iaPersona())))->not->toBeNull();
});

test('lo que se envía a la IA no incluye identidad y se quitan datos personales de la nota', function () {
    $ia = iaProveedorFalso(iaRespuesta('amarillo'));
    $persona = iaPersona();
    Identidad::factory()->create(['codigo_interno' => $persona->codigo_interno, 'nombre_completo' => 'Nombre Ficticio Apellido']);

    app(OrientacionService::class)->generarPara(iaCheckIn(
        $persona,
        EstadoCheckIn::MalEmocional,
        'Llámame al +56 9 1234 5678 o a persona@ejemplo.cl, mi rut es 12.345.678-5',
    ));

    expect($ia->ultimaEntrada)
        ->toContain('[teléfono]', '[correo]', '[rut]')
        ->not->toContain('1234 5678')
        ->not->toContain('persona@ejemplo.cl')
        ->not->toContain('12.345.678')
        ->not->toContain('Nombre Ficticio')
        ->not->toContain($persona->alias)
        ->not->toContain($persona->codigo_interno);
});

test('también envía los check-ins previos como contexto', function () {
    $ia = iaProveedorFalso(iaRespuesta('amarillo'));
    $persona = iaPersona();
    CheckIn::factory()->create(['app_user_id' => $persona->id, 'estado' => EstadoCheckIn::MalFisico, 'registrado_at' => now()->subDays(2)]);

    app(OrientacionService::class)->generarPara(iaCheckIn($persona));

    expect(json_decode($ia->ultimaEntrada, true)['ultimos_check_ins'])->toBe([['hace_dias' => 2, 'estado' => 'mal_fisico']]);
});

test('con el asistente apagado no se llama a la IA', function () {
    $persona = iaPersona();
    config(['asistente.habilitado' => false]);
    $ia = iaProveedorFalso(iaRespuesta('amarillo'));

    expect(app(OrientacionService::class)->generarPara(iaCheckIn($persona)))->toBeNull()
        ->and($ia->llamadas)->toBe(0);
});

test('registrar un check-in encola la orientación solo si el asistente está encendido', function () {
    Queue::fake();
    $persona = iaPersona();

    app(CheckInService::class)->registrar($persona, EstadoCheckIn::Cansado);
    Queue::assertPushed(GenerarOrientacionIa::class, 1);

    Queue::fake();
    config(['asistente.habilitado' => false]);
    app(CheckInService::class)->registrar(iaPersona(consiente: false), EstadoCheckIn::Cansado);
    Queue::assertNothingPushed();
});

test('de punta a punta: el check-in queda guardado aunque la IA falle', function () {
    iaProveedorFalso(new RuntimeException('Bedrock caído'));
    $persona = iaPersona();

    $checkIn = app(CheckInService::class)->registrar($persona, EstadoCheckIn::Cansado, 'Muy cansado');

    expect($checkIn->exists)->toBeTrue()
        ->and(DB::table('orientaciones_ia')->count())->toBe(0);
});

test('de punta a punta: el check-in genera la orientación', function () {
    iaProveedorFalso(iaRespuesta('amarillo'));
    $persona = iaPersona();

    app(CheckInService::class)->registrar($persona, EstadoCheckIn::MalEmocional, 'Mal día');

    expect(DB::table('orientaciones_ia')->count())->toBe(1);
});

test('Bedrock: llama a la API Converse con la clave y devuelve el texto del modelo', function () {
    Http::fake(['bedrock-runtime.sa-east-1.amazonaws.com/*' => Http::response([
        'output' => ['message' => ['content' => [['text' => '{"ok":true}']]]],
    ])]);

    $proveedor = new BedrockProveedorIa('sa-east-1', 'modelo/ficticio:0', 'clave-ficticia');

    expect($proveedor->generar('Instrucciones', 'Entrada'))->toBe('{"ok":true}');

    Http::assertSent(fn ($peticion) => $peticion->url() === 'https://bedrock-runtime.sa-east-1.amazonaws.com/model/modelo%2Fficticio%3A0/converse'
        && $peticion->hasHeader('Authorization', 'Bearer clave-ficticia')
        && $peticion['system'][0]['text'] === 'Instrucciones'
        && $peticion['messages'][0]['content'][0]['text'] === 'Entrada');
});

test('Bedrock: un error de la API lanza excepción', function () {
    Http::fake(['*' => Http::response(['message' => 'denegado'], 403)]);

    (new BedrockProveedorIa('us-east-1', 'modelo', 'clave'))->generar('a', 'b');
})->throws(RequestException::class);

test('el driver bedrock exige modelo y clave', function () {
    config(['asistente.driver' => 'bedrock', 'asistente.bedrock.modelo' => null, 'asistente.bedrock.api_key' => null]);

    app(ProveedorIa::class);
})->throws(RuntimeException::class);

test('el driver simulado no se puede usar en producción', function () {
    config(['asistente.driver' => 'log']);
    app()->detectEnvironment(fn () => 'production');

    app(ProveedorIa::class);
})->throws(RuntimeException::class);
