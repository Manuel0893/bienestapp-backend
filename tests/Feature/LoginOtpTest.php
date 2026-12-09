<?php

use App\Mail\CodigoAccesoMail;
use App\Models\AppUser;
use App\Models\Dispositivo;
use App\Models\Identidad;
use App\Models\OtpCodigo;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Buzón en memoria para los códigos por correo.
 * Devuelve un objeto con `mensajes` (lista de [correo, texto]) y `ultimoCodigo()`.
 */
function smsFalso(): object
{
    return buzonFalso();
}

/** Persona ficticia con identidad y correo propio. */
function personaConCorreo(string $correo = 'ana@ejemplo.test'): AppUser
{
    $appUser = AppUser::factory()->create();
    Identidad::factory()->create(['codigo_interno' => $appUser->codigo_interno, 'correo' => $correo]);

    return $appUser;
}

/** @return array<string, string> */
function cuerpoVerificar(string $codigo, string $correo = 'ana@ejemplo.test', string $dispositivo = 'disp-1'): array
{
    return ['correo' => $correo, 'codigo' => $codigo, 'dispositivo_id' => $dispositivo, 'dispositivo_nombre' => 'Teléfono de prueba'];
}

test('un correo registrado recibe un codigo y en la base solo quedan hashes', function () {
    $sms = smsFalso();
    personaConCorreo();

    $this->postJson('/api/v1/otp/solicitar', ['correo' => ' ANA@ejemplo.test'])->assertStatus(202);

    expect($sms->mensajes)->toHaveCount(1)
        ->and($sms->mensajes[0][0])->toBe('ana@ejemplo.test');

    $otp = OtpCodigo::query()->sole();

    expect($otp->codigo_hash)->not->toContain($sms->ultimoCodigo())
        ->and($otp->correo_hash)->toBe(Identidad::hashDeCorreo('ana@ejemplo.test'))
        ->and($otp->expira_at->isFuture())->toBeTrue();
});

test('un correo desconocido recibe la misma respuesta pero no se envia nada', function () {
    $sms = smsFalso();
    personaConCorreo();

    $conocido = $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $desconocido = $this->postJson('/api/v1/otp/solicitar', ['correo' => 'nadie@ejemplo.test']);

    expect($desconocido->status())->toBe($conocido->status())
        ->and($desconocido->json())->toBe($conocido->json())
        ->and($sms->mensajes)->toHaveCount(1)
        ->and(OtpCodigo::count())->toBe(1);
});

test('el codigo correcto entrega un token que abre la api', function () {
    $sms = smsFalso();
    $appUser = personaConCorreo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);

    $respuesta = $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($sms->ultimoCodigo()))
        ->assertOk()
        ->assertJsonPath('tipo', 'Bearer')
        ->assertJsonPath('dispositivo_nuevo', true);

    $this->withToken($respuesta->json('token'))->getJson('/api/v1/yo')->assertOk()->assertJson(['alias' => $appUser->alias]);

    expect(OtpCodigo::query()->sole()->estaConsumido())->toBeTrue();
});

test('un codigo no se puede usar dos veces', function () {
    $sms = smsFalso();
    personaConCorreo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $codigo = $sms->ultimoCodigo();

    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($codigo))->assertOk();
    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($codigo))->assertUnprocessable();
});

test('todos los fallos dan el mismo mensaje', function () {
    $sms = smsFalso();
    personaConCorreo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $malo = $sms->ultimoCodigo() === '000000' ? '111111' : '000000';

    $codigoMalo = $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($malo));
    $sinCodigoPedido = $this->postJson('/api/v1/otp/verificar', cuerpoVerificar('123456', 'nadie@ejemplo.test'));

    expect($codigoMalo->status())->toBe(422)
        ->and($sinCodigoPedido->status())->toBe(422)
        ->and($sinCodigoPedido->json())->toBe($codigoMalo->json());
});

test('tras los intentos maximos ni el codigo correcto sirve', function () {
    $sms = smsFalso();
    personaConCorreo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $correcto = $sms->ultimoCodigo();
    $malo = $correcto === '000000' ? '111111' : '000000';

    foreach (range(1, config('otp.max_intentos')) as $intento) {
        $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($malo))->assertUnprocessable();
    }

    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($correcto))->assertUnprocessable();
});

test('un codigo vencido se rechaza', function () {
    $sms = smsFalso();
    personaConCorreo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);

    $this->travel(config('otp.expira_minutos') + 1)->minutes();

    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($sms->ultimoCodigo()))->assertUnprocessable();
});

test('pedir otro codigo invalida el anterior', function () {
    $sms = smsFalso();
    personaConCorreo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $primero = $sms->ultimoCodigo();
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $segundo = $sms->ultimoCodigo();

    if ($primero !== $segundo) {
        $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($primero))->assertUnprocessable();
    }

    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($segundo))->assertOk();
});

test('el dispositivo se registra hasheado y solo el primero es nuevo', function () {
    $sms = smsFalso();
    $appUser = personaConCorreo();

    foreach ([true, false] as $esperadoNuevo) {
        $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
        $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($sms->ultimoCodigo()))
            ->assertJsonPath('dispositivo_nuevo', $esperadoNuevo);
    }

    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test']);
    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar($sms->ultimoCodigo(), dispositivo: 'disp-2'))
        ->assertJsonPath('dispositivo_nuevo', true);

    expect(Dispositivo::where('app_user_id', $appUser->id)->count())->toBe(2)
        ->and(Dispositivo::query()->pluck('identificador_hash')->contains('disp-1'))->toBeFalse();
});

test('se limitan las solicitudes por correo', function () {
    smsFalso();
    personaConCorreo();

    foreach (range(1, config('otp.solicitudes_por_correo')) as $i) {
        $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test'])->assertStatus(202);
    }

    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test'])->assertStatus(429);
    // Otro correo no comparte el límite.
    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'nadie@ejemplo.test'])->assertStatus(202);
});

test('se valida el formato del correo y del codigo', function () {
    smsFalso();

    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'abc'])->assertJsonValidationErrors('correo');
    $this->postJson('/api/v1/otp/verificar', cuerpoVerificar('12'))->assertJsonValidationErrors('codigo');
});

test('cerrar sesion revoca solo el token usado', function () {
    $appUser = AppUser::factory()->create();
    $token = $appUser->createToken('movil')->plainTextToken;
    $appUser->createToken('otro');

    $this->withToken($token)->postJson('/api/v1/salir')->assertOk();

    expect($appUser->tokens()->count())->toBe(1);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/yo')->assertUnauthorized();
});

test('el correo con el codigo va por la cola y cifrado', function () {
    expect(new CodigoAccesoMail('123456', 5))
        ->toBeInstanceOf(ShouldQueue::class)
        ->toBeInstanceOf(ShouldBeEncrypted::class);
});
