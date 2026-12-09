<?php

namespace Database\Factories;

use App\Enums\RangoEdad;
use App\Models\AppUser;
use App\Models\Comuna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppUser>
 */
class AppUserFactory extends Factory
{
    /**
     * `codigo_interno` no se define aquí: lo genera el modelo al crear.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'comuna_id' => Comuna::factory(),
            'rubro_id' => null,
            'alias' => fake()->unique()->userName(),
            'rango_edad' => fake()->randomElement(RangoEdad::cases()),
            'hora_checkin' => '17:00:00',
            // Jornada laboral por defecto (lunes a viernes, 08:00 a 18:00).
            'jornada_dias' => '1,2,3,4,5',
            'jornada_inicio' => '08:00:00',
            'jornada_fin' => '18:00:00',
            'pausado_hasta' => null,
        ];
    }
}
