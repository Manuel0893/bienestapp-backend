<?php

namespace Database\Factories;

use App\Enums\TipoOrganizacion;
use App\Models\Organizacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organizacion>
 */
class OrganizacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Organización '.fake()->unique()->word(),
            'tipo' => TipoOrganizacion::Empresa,
            'codigo_invitacion' => Organizacion::generarCodigo(),
            'activa' => true,
        ];
    }

    public function escuela(): static
    {
        return $this->state(['tipo' => TipoOrganizacion::Escuela]);
    }
}
