<?php

// El registro público no existe: las cuentas las crea un administrador (o el comando de la primera cuenta).
test('la pantalla de registro y el alta responden 404', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Intruso',
        'email' => 'intruso@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
});
