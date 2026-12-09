<?php

namespace Database\Seeders;

use App\Enums\RolTurno;
use App\Models\Profesional;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Profesionales ficticios para entrar al panel (solo desarrollo).
 * Todos usan la contraseña "password", que define UserFactory.
 */
class UserSeeder extends Seeder
{
    /**
     * Crea tres profesionales y un turno vigente: el primero es titular (y supervisor) y el segundo respaldo.
     * El tercero no tiene turno, para probar la bandeja sin guardia.
     */
    public function run(): void
    {
        $profesionales = [
            ['Profesional Demo Uno', 'profesional1@example.com'],
            ['Profesional Demo Dos', 'profesional2@example.com'],
            ['Profesional Demo Tres', 'profesional3@example.com'],
        ];

        $fichas = [];
        foreach ($profesionales as [$nombre, $correo]) {
            // `?? ...` devuelve lo de la derecha si lo de la izquierda es null (igual que en TS).
            // La factory deja el correo verificado, que el panel exige (middleware `verified`).
            $user = User::query()->where('email', $correo)->first()
                ?? User::factory()->create(['name' => $nombre, 'email' => $correo]);

            $fichas[] = Profesional::query()->where('user_id', $user->id)->first()
                ?? Profesional::factory()->create(['user_id' => $user->id]);
        }

        // El primero también es supervisor: puede planificar la guardia.
        $fichas[0]->update(['es_supervisor' => true]);

        // Turno vigente de una semana. Si ya hay uno que cubre hoy, no se duplica.
        $turno = Turno::query()
            ->where('inicio', '<=', now())
            ->where('fin', '>=', now())
            ->first() ?? Turno::query()->create([
                'inicio' => now()->subDay(),
                'fin' => now()->addWeek(),
            ]);

        // syncWithoutDetaching agrega las filas de la tabla intermedia sin borrar las existentes.
        $turno->profesionales()->syncWithoutDetaching([
            $fichas[0]->id => ['rol' => RolTurno::Titular->value],
            $fichas[1]->id => ['rol' => RolTurno::Respaldo->value],
        ]);
    }
}
