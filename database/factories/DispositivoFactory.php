<?php

namespace Database\Factories;

use App\Models\AppUser;
use App\Models\Dispositivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dispositivo>
 */
class DispositivoFactory extends Factory
{
    /**
     * Estado por defecto. Todo ficticio.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'app_user_id' => AppUser::factory(),
            'nombre' => fake()->randomElement(['Teléfono de prueba', 'Tablet de prueba']),
            'identificador_hash' => hash('sha256', fake()->uuid()),
            'ultimo_acceso_at' => now(),
        ];
    }
}
