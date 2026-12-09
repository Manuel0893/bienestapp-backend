<?php

use App\Models\AppUser;
use App\Models\Dispositivo;
use App\Models\Identidad;
use App\Models\OtpCodigo;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('la identidad calcula su correo_hash al guardarse', function () {
    $identidad = Identidad::factory()->create(['correo' => 'ana@ejemplo.test']);

    expect($identidad->correo_hash)
        ->toBe(Identidad::hashDeCorreo('ana@ejemplo.test'))
        ->toHaveLength(64);
});

test('el hash ignora mayusculas y espacios del correo', function () {
    expect(Identidad::hashDeCorreo('  Ana@Ejemplo.Test '))
        ->toBe(Identidad::hashDeCorreo('ana@ejemplo.test'));
});

test('se encuentra una identidad por correo aunque este cifrado', function () {
    $identidad = Identidad::factory()->create(['correo' => 'uno@ejemplo.test']);
    Identidad::factory()->create(['correo' => 'dos@ejemplo.test']);

    expect(Identidad::conCorreo('UNO@ejemplo.test')->first()->id)->toBe($identidad->id)
        ->and(DB::table('identidades')->where('id', $identidad->id)->value('correo'))->not->toContain('uno@');
});

test('al cambiar el correo se recalcula el hash', function () {
    $identidad = Identidad::factory()->create(['correo' => 'uno@ejemplo.test']);

    $identidad->update(['correo' => 'nuevo@ejemplo.test']);

    expect($identidad->correo_hash)->toBe(Identidad::hashDeCorreo('nuevo@ejemplo.test'));
});

test('el correo y su hash no salen al serializar la identidad', function () {
    $identidad = Identidad::factory()->create();

    expect($identidad->toArray())->not->toHaveKeys(['correo', 'correo_hash', 'telefono']);
});

test('sin pepper configurado el hash falla en vez de usar una clave vacia', function () {
    config(['otp.pepper' => null]);

    Identidad::hashDeCorreo('ana@ejemplo.test');
})->throws(RuntimeException::class);

test('el scope vigentes excluye codigos vencidos y consumidos', function () {
    $vigente = OtpCodigo::factory()->create();
    OtpCodigo::factory()->vencido()->create();
    OtpCodigo::factory()->consumido()->create();

    expect(OtpCodigo::vigentes()->pluck('id')->all())->toBe([$vigente->id]);
});

test('el codigo otp guarda hashes y no sale al serializar', function () {
    $otp = OtpCodigo::factory()->create();

    expect($otp->toArray())->not->toHaveKeys(['correo_hash', 'codigo_hash'])
        ->and(DB::table('otp_codigos')->where('id', $otp->id)->value('codigo_hash'))->toHaveLength(64);
});

test('un app user tiene dispositivos y un dispositivo no se repite', function () {
    $appUser = AppUser::factory()->create();
    $dispositivo = Dispositivo::factory()->create(['app_user_id' => $appUser->id]);

    expect($appUser->dispositivos->pluck('id')->all())->toBe([$dispositivo->id])
        ->and($dispositivo->appUser->is($appUser))->toBeTrue();

    Dispositivo::factory()->create([
        'app_user_id' => $appUser->id,
        'identificador_hash' => $dispositivo->identificador_hash,
    ]);
})->throws(QueryException::class);
