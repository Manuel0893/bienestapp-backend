<?php

namespace Database\Factories;

use App\Enums\RolMensajeIa;
use App\Models\ConversacionIa;
use App\Models\MensajeIa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MensajeIa>
 */
class MensajeIaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversacion_id' => ConversacionIa::factory(),
            'rol' => RolMensajeIa::Usuario,
            'contenido' => 'Mensaje ficticio de prueba.',
        ];
    }
}
