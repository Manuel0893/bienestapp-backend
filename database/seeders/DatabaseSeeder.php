<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Puebla la base de datos con catálogos y datos ficticios de desarrollo.
     * No usa WithoutModelEvents: AppUser e Identidad necesitan sus eventos
     * para generar `codigo_interno` y `correo_hash`.
     * El orden importa: cada seeder depende de los anteriores.
     */
    public function run(): void
    {
        // En producción solo se cargan los catálogos: los demás seeders crean cuentas ficticias con
        // contraseñas conocidas. Las cuentas reales se crean con `php artisan panel:crear-profesional`.
        if (app()->isProduction()) {
            $this->call([CatalogosSeeder::class]);

            return;
        }

        $this->call([
            CatalogosSeeder::class, // regiones, comunas, rubros, motivos, destinos
            UserSeeder::class,      // profesionales del panel y sus turnos
            DemoSeeder::class,      // usuarios de la app, check-ins y casos
            UsuarioMovilSeeder::class, // usuario1 (colegio) para probar la app móvil
        ]);
    }
}
