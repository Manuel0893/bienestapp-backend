<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\Identidad;
use App\Models\OtpCodigo;
use App\Models\Profesional;
use App\Models\TipoConsentimiento;
use App\Services\ConsentimientoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/** Buzón en memoria; `ultimoCodigo()` devuelve el código del último correo. */
function cuentaSmsFalso(): object
{
    return buzonFalso();
}

/** Persona con identidad, dos consentimientos y un caso rojo abierto. */
function cuentaCompleta(string $correo = 'ana@ejemplo.test'): AppUser
{
    $appUser = AppUser::factory()->create(['alias' => 'AliasFicticio']);
    Identidad::factory()->create(['codigo_interno' => $appUser->codigo_interno, 'correo' => $correo, 'telefono' => '+56911112222', 'nombre_completo' => 'Persona Ficticia', 'rut' => '22.222.222-2']);

    foreach ([ConsentimientoService::COMPARTIR_PROFESIONAL, ConsentimientoService::IDENTIDAD_EMERGENCIA] as $codigo) {
        TipoConsentimiento::firstOrCreate(['codigo' => $codigo], ['descripcion' => 'Descripción de prueba']);
        app(ConsentimientoService::class)->otorgar($appUser, $codigo);
    }

    Caso::factory()->for($appUser)->create(['nivel' => NivelCaso::Rojo, 'estado' => EstadoCaso::Nuevo]);

    return $appUser;
}

/** Pide el código y confirma la eliminación; devuelve la respuesta del DELETE. */
function cuentaEliminarCon(object $sms, AppUser $appUser, ?string $codigo = null)
{
    $cabeceras = ['Authorization' => 'Bearer '.$appUser->createToken('movil')->plainTextToken];
    test()->postJson('/api/v1/cuenta/eliminacion/codigo', [], $cabeceras)->assertStatus(202);

    return test()->deleteJson('/api/v1/cuenta', ['codigo' => $codigo ?? $sms->ultimoCodigo()], $cabeceras);
}

test('con el codigo correcto la cuenta queda oculta pero sus filas se conservan', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();

    cuentaEliminarCon($sms, $appUser)->assertOk();

    expect(AppUser::count())->toBe(0)
        ->and(AppUser::withTrashed()->count())->toBe(1)
        ->and(AppUser::withTrashed()->first()->eliminado_at)->not->toBeNull()
        ->and(Identidad::count())->toBe(0)
        ->and(Identidad::withTrashed()->sole()->correo_hash)->toBeNull()
        ->and(Caso::count())->toBe(1)
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);
});

test('se revocan los consentimientos, conservando el historial', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();

    cuentaEliminarCon($sms, $appUser)->assertOk();

    $consentimientos = DB::table('consentimientos')->where('app_user_id', $appUser->id)->get();

    expect($consentimientos)->toHaveCount(2)
        ->and($consentimientos->whereNull('revocado_at'))->toBeEmpty();
});

test('un codigo incorrecto o sin pedirlo no elimina nada', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();
    $cabeceras = ['Authorization' => 'Bearer '.$appUser->createToken('movil')->plainTextToken];

    $this->deleteJson('/api/v1/cuenta', ['codigo' => '123456'], $cabeceras)->assertUnprocessable();

    $this->postJson('/api/v1/cuenta/eliminacion/codigo', [], $cabeceras)->assertStatus(202);
    $malo = $sms->ultimoCodigo() === '000000' ? '111111' : '000000';
    $this->deleteJson('/api/v1/cuenta', ['codigo' => $malo], $cabeceras)->assertUnprocessable();
    $this->deleteJson('/api/v1/cuenta', [], $cabeceras)->assertJsonValidationErrors('codigo');

    expect(AppUser::count())->toBe(1)->and(Identidad::count())->toBe(1);
});

test('exige sesion y borra los codigos pendientes del correo', function () {
    $sms = cuentaSmsFalso();
    $this->postJson('/api/v1/cuenta/eliminacion/codigo')->assertUnauthorized();
    $this->deleteJson('/api/v1/cuenta', ['codigo' => '123456'])->assertUnauthorized();

    $appUser = cuentaCompleta();
    cuentaEliminarCon($sms, $appUser)->assertOk();

    expect(OtpCodigo::count())->toBe(0);
});

test('el token de una cuenta eliminada deja de funcionar', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();
    $token = $appUser->createToken('otro')->plainTextToken;

    cuentaEliminarCon($sms, $appUser)->assertOk();

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/yo')->assertUnauthorized();
});

test('no se puede iniciar sesion con el correo de una cuenta eliminada, pero si registrarse de nuevo', function () {
    $sms = cuentaSmsFalso();
    cuentaEliminarCon($sms, cuentaCompleta('ana@ejemplo.test'))->assertOk();
    $enviados = count($sms->mensajes);

    $this->postJson('/api/v1/otp/solicitar', ['correo' => 'ana@ejemplo.test'])->assertStatus(202);
    expect($sms->mensajes)->toHaveCount($enviados);

    $this->postJson('/api/v1/registro/solicitar', ['correo' => 'ana@ejemplo.test'])->assertStatus(202);
    expect($sms->mensajes)->toHaveCount($enviados + 1);
});

test('no se consulta la identidad de una cuenta eliminada', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();
    $caso = $appUser->casos()->sole();
    $envios = count($sms->mensajes);

    cuentaEliminarCon($sms, $appUser)->assertOk();

    expect(app(ConsentimientoService::class)->tiene($caso->fresh()->appUser, ConsentimientoService::IDENTIDAD_EMERGENCIA))->toBeFalse();
    expect(count($sms->mensajes))->toBe($envios + 1); // solo el código de confirmación
});

test('el panel sigue mostrando el caso, con el alias y la marca de cuenta eliminada', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();
    $caso = $appUser->casos()->sole();
    $profesional = Profesional::factory()->create()->user;

    cuentaEliminarCon($sms, $appUser)->assertOk();
    $this->app['auth']->forgetGuards();

    $this->actingAs($profesional, 'web')->get(route('panel.casos.show', $caso))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('caso.alias', 'AliasFicticio')->where('caso.cuenta_eliminada', true));

    $this->actingAs($profesional, 'web')->get(route('panel.casos.index'))
        ->assertInertia(fn (Assert $page) => $page->where('casos.data.0.cuenta_eliminada', true));
});

test('los comandos programados ignoran las cuentas eliminadas', function () {
    $sms = cuentaSmsFalso();
    $appUser = cuentaCompleta();
    cuentaEliminarCon($sms, $appUser)->assertOk();

    $this->artisan('checkins:registrar-omitidos')->expectsOutputToContain('Omitidos registrados: 0')->assertSuccessful();
});
