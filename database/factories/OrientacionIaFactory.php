<?php

namespace Database\Factories;

use App\Enums\EstadoRevisionOrientacion;
use App\Enums\NivelOrientacion;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\OrientacionIa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrientacionIa>
 */
class OrientacionIaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'caso_id' => Caso::factory(),
            'check_in_id' => CheckIn::factory(),
            'nivel_sugerido' => NivelOrientacion::Amarillo,
            'resumen' => 'Resumen ficticio: la persona refiere cansancio sostenido.',
            'senales' => ['Cansancio varios días seguidos'],
            'modelo' => 'modelo-ficticio',
            'version_prompt' => 'v1',
            'estado_revision' => EstadoRevisionOrientacion::Pendiente,
        ];
    }
}
