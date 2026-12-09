<?php

namespace Database\Factories;

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Caso>
 */
class CasoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'app_user_id' => AppUser::factory(),
            'asignado_a' => null,
            'nivel' => fake()->randomElement(NivelCaso::cases()),
            'estado' => EstadoCaso::Nuevo,
            'abierto_at' => now(),
            'cerrado_at' => null,
            'resuelto_verde' => false,
        ];
    }

    // Estado reutilizable: Caso::factory()->cerrado()->create()
    public function cerrado(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoCaso::Cerrado,
            'cerrado_at' => now(),
            'resuelto_verde' => true,
        ]);
    }
}
