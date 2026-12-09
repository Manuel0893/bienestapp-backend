<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('el sistema responde en español por defecto', function () {
    expect(app()->getLocale())->toBe('es')
        ->and(__('Profile updated.'))->toBe('Perfil actualizado.')
        ->and(__('Password updated.'))->toBe('Contraseña actualizada.')
        ->and(__('auth.failed'))->toBe('Estas credenciales no coinciden con nuestros registros.');
});

test('los errores de validación del perfil salen en español', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('profile.update'), ['name' => '', 'email' => 'no-es-correo'])
        ->assertSessionHasErrors([
            'name' => 'El campo nombre es obligatorio.',
            'email' => 'El campo correo electrónico debe ser un correo electrónico válido.',
        ]);
});
