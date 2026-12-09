<?php

namespace Database\Factories;

use App\Models\Comuna;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comuna>
 */
class ComunaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'region_id' => Region::factory(),
            'nombre' => fake()->unique()->city(),
        ];
    }
}
