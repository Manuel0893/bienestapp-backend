<?php

namespace Database\Factories;

use App\Enums\TipoOrganizacion;
use App\Models\Cargo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cargo>
 */
class CargoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo_organizacion' => TipoOrganizacion::Empresa,
            'nombre' => 'Cargo '.fake()->unique()->word(),
        ];
    }

    public function escuela(): static
    {
        return $this->state(['tipo_organizacion' => TipoOrganizacion::Escuela]);
    }
}
