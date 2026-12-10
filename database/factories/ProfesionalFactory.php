<?php

namespace Database\Factories;

use App\Models\Profesional;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profesional>
 */
class ProfesionalFactory extends Factory
{
    /**
     * Datos ficticios: el registro SIS es un código inventado.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'titulo' => 'Psicólogo/a clínico/a',
            'registro_sis' => fake()->unique()->numerify('SIS-######'),
            'limite_casos' => 10,
            'es_supervisor' => false,
            'validado_at' => now(),
        ];
    }

    /**
     * Profesional que puede planificar la guardia. Su cuenta ya tiene el 2FA confirmado, que el rol exige.
     * Usa `supervisorSinDosFactores()` para probar justo la falta del segundo factor.
     */
    public function supervisor(): static
    {
        // `state` reemplaza atributos de la definición (como `{...base, es_supervisor: true}` en TS).
        return $this->state(fn (): array => [
            'es_supervisor' => true,
            'user_id' => User::factory()->withTwoFactor(),
        ]);
    }

    public function supervisorSinDosFactores(): static
    {
        return $this->state(fn (): array => ['es_supervisor' => true]);
    }
}
