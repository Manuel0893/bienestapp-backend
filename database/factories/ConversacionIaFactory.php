<?php

namespace Database\Factories;

use App\Models\AppUser;
use App\Models\ConversacionIa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversacionIa>
 */
class ConversacionIaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['app_user_id' => AppUser::factory(), 'fecha' => today()];
    }
}
