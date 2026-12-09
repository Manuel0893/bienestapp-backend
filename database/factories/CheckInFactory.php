<?php

namespace Database\Factories;

use App\Enums\EstadoCheckIn;
use App\Models\AppUser;
use App\Models\CheckIn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CheckIn>
 */
class CheckInFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'app_user_id' => AppUser::factory(),
            'estado' => fake()->randomElement(EstadoCheckIn::cases()),
            'motivo' => null,
            'nota' => null,
            'registrado_at' => now(),
        ];
    }
}
