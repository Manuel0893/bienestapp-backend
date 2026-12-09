<?php

namespace Database\Factories;

use App\Models\Identidad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Identidad>
 */
class IdentidadFactory extends Factory
{
    /**
     * Todo ficticio. Para unirla a un AppUser: Identidad::factory()->create(['codigo_interno' => $appUser->codigo_interno]).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo_interno' => fake()->uuid(),
            'correo' => fake()->unique()->safeEmail(),
            'telefono' => fake()->numerify('+569########'),
            'nombre_completo' => fake()->name(),
            'rut' => fake()->numerify('##.###.###-#'),
        ];
    }
}
