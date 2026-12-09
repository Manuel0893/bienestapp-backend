<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos base del sistema (regiones, comunas, rubros, consentimientos, motivos y destinos).
 * Es idempotente: se puede ejecutar varias veces sin duplicar filas.
 */
class CatalogosSeeder extends Seeder
{
    /**
     * Inserta los catálogos y vincula los destinos de red pública con las comunas.
     */
    public function run(): void
    {
        $regionId = $this->asegurar('regiones', ['nombre' => 'Arica y Parinacota']);

        $comunaIds = [];
        foreach (['Arica', 'Camarones', 'Putre', 'General Lagos'] as $comuna) {
            $comunaIds[] = $this->asegurar('comunas', ['region_id' => $regionId, 'nombre' => $comuna]);
        }

        // Cargos por tipo de organización (provisorios hasta que cada organización los valide).
        $cargos = [
            'empresa' => ['Operario/a', 'Técnico/a', 'Administrativo/a', 'Supervisor/a o jefatura', 'Profesional', 'Gerencia o dirección', 'Otro'],
            'escuela' => ['Docente', 'Asistente de la educación', 'Educador/a de párvulos', 'Directivo/a', 'Profesional de apoyo', 'Administrativo/a', 'Otro'],
        ];
        foreach ($cargos as $tipo => $nombres) {
            foreach ($nombres as $nombre) {
                $this->asegurar('cargos', ['tipo_organizacion' => $tipo, 'nombre' => $nombre]);
            }
        }

        foreach (['Colegio', 'Educación', 'Salud', 'Comercio', 'Construcción', 'Minería', 'Servicios públicos', 'Otro'] as $rubro) {
            $this->asegurar('rubros', ['nombre' => $rubro]);
        }

        $tipos = [
            'compartir_profesional' => 'Compartir datos del caso con el profesional asignado',
            'identidad_emergencia' => 'Usar la identidad real en situaciones de emergencia',
            'usar_asistente_ia' => 'Usar una IA para orientar al equipo y conversar conmigo en el chat de apoyo. Si tengo un caso abierto, el equipo verá los temas generales que mencione, no mis mensajes. No diagnostica. Se procesa en AWS sin mi nombre, RUT ni teléfono.',
        ];
        foreach ($tipos as $codigo => $descripcion) {
            $this->asegurar('tipos_consentimiento', ['codigo' => $codigo], ['descripcion' => $descripcion]);
        }

        foreach (['Tendencia de ánimo', 'Check-ins omitidos', 'Solicitud directa del usuario', 'Cuestionario', 'Señal de la IA'] as $motivo) {
            $this->asegurar('motivos', ['nombre' => $motivo]);
        }

        // [nombre, tipo, teléfono, ¿atiende en cada comuna?]
        $destinos = [
            ['Mutual de Seguridad CChC', 'mutual', null, false],
            ['ACHS', 'mutual', null, false],
            ['IST', 'mutual', null, false],
        ];
        // `[$nombre, ...] ` en el foreach "desestructura" cada fila, como `const [a, b] = fila` en TS.
        foreach ($destinos as [$nombre, $tipo, $telefono, $porComuna]) {
            $destinoId = $this->asegurar('destinos_derivacion', ['nombre' => $nombre], [
                'tipo' => $tipo,
                'telefono' => $telefono,
            ]);

            // La red pública solo se sugiere en las comunas donde atiende (ver DerivacionService).
            if ($porComuna) {
                foreach ($comunaIds as $comunaId) {
                    DB::table('comuna_destino_derivacion')->insertOrIgnore([
                        'comuna_id' => $comunaId,
                        'destino_derivacion_id' => $destinoId,
                    ]);
                }
            }
        }
    }

    /**
     * Devuelve el id de la fila que coincide con `$clave`; si no existe, la crea.
     * Si existe, actualiza `$valores`. Así el seeder no duplica filas al repetirse.
     *
     * @param  array<string, mixed>  $clave  Columnas que identifican la fila (clave natural).
     * @param  array<string, mixed>  $valores  Columnas adicionales a guardar o actualizar.
     */
    private function asegurar(string $tabla, array $clave, array $valores = []): int
    {
        $existente = DB::table($tabla)->where($clave)->first();

        if ($existente !== null) {
            if ($valores !== []) {
                DB::table($tabla)->where('id', $existente->id)->update([...$valores, 'updated_at' => now()]);
            }

            return $existente->id;
        }

        // `...$clave` esparce el array dentro de otro, igual que `{ ...clave }` en TypeScript.
        return DB::table($tabla)->insertGetId([
            ...$clave,
            ...$valores,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
