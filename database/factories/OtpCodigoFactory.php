<?php

namespace Database\Factories;

use App\Models\OtpCodigo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OtpCodigo>
 */
class OtpCodigoFactory extends Factory
{
    /**
     * Estado por defecto: un código vigente, sin intentos. Todo ficticio.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'correo_hash' => hash('sha256', fake()->unique()->safeEmail()),
            'codigo_hash' => hash('sha256', fake()->numerify('######')),
            'intentos' => 0,
            'expira_at' => now()->addMinutes(5),
            'consumido_at' => null,
        ];
    }

    /**
     * Estado: código ya vencido.
     */
    public function vencido(): static
    {
        return $this->state(fn (): array => ['expira_at' => now()->subMinute()]);
    }

    /**
     * Estado: código ya usado.
     */
    public function consumido(): static
    {
        return $this->state(fn (): array => ['consumido_at' => now()]);
    }
}
