<?php

use App\Models\AppUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sin token la api rechaza con 401 en json', function () {
    $this->getJson('/api/v1/yo')->assertUnauthorized();
});

test('un app user con token accede y solo ve datos no sensibles', function () {
    $appUser = AppUser::factory()->create(['alias' => 'Ficticio']);
    $token = $appUser->createToken('movil')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/yo')
        ->assertOk()
        ->assertJson(['alias' => 'Ficticio'])
        ->assertJsonMissingPath('codigo_interno')
        ->assertJsonMissingPath('id');
});

test('el token se guarda hasheado y expira segun la configuracion', function () {
    $appUser = AppUser::factory()->create();
    $nuevo = $appUser->createToken('movil');

    expect($nuevo->accessToken->token)->not->toBe($nuevo->plainTextToken);

    $this->travel(91)->days();

    $this->withToken($nuevo->plainTextToken)->getJson('/api/v1/yo')->assertUnauthorized();
});

test('la sesion web de un psicologo no abre la api movil', function () {
    $this->actingAs(User::factory()->create())->getJson('/api/v1/yo')->assertUnauthorized();
});

test('un token revocado deja de funcionar', function () {
    $appUser = AppUser::factory()->create();
    $token = $appUser->createToken('movil')->plainTextToken;

    $appUser->tokens()->delete();

    $this->withToken($token)->getJson('/api/v1/yo')->assertUnauthorized();
});
