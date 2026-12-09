<?php

namespace Database\Seeders;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Models\AppUser;
use App\Models\Comuna;
use App\Models\Identidad;
use App\Models\Rubro;
use App\Models\TipoConsentimiento;
use App\Services\ConsentimientoService;
use Illuminate\Database\Seeder;

/**
 * Usuario de prueba para la app móvil: `usuario1` (contraseña "password" con el acceso de demostración,
 * ver config/seguimiento.php), de la organización "Colegio". Datos totalmente ficticios.
 * Es idempotente: si ya existe, no hace nada.
 */
class UsuarioMovilSeeder extends Seeder
{
    /** Teléfono ficticio, solo para el login por SMS de desarrollo (+56 9 0000 0001). */
    public const CORREO = 'usuario1@ejemplo.test';

    public const TELEFONO = '+56900000001';

    public function run(): void
    {
        if (AppUser::query()->where('alias', 'usuario1')->exists()) {
            return;
        }

        $rubro = Rubro::query()->firstOrCreate(['nombre' => 'Colegio']);
        $comuna = Comuna::query()->orderBy('id')->firstOrFail();

        $appUser = AppUser::create([
            'comuna_id' => $comuna->id,
            'rubro_id' => $rubro->id,
            'alias' => 'usuario1',
            'rango_edad' => '30-44',
            'hora_checkin' => '17:00',
            'jornada_dias' => [1, 2, 3, 4, 5],
            'jornada_inicio' => '08:00',
            'jornada_fin' => '18:00',
        ]);

        Identidad::create([
            'codigo_interno' => $appUser->codigo_interno,
            'correo' => self::CORREO,
            'telefono' => self::TELEFONO,
            'nombre_completo' => 'Usuario Ficticio Uno',
            'rut' => '11.111.111-1',
        ]);

        foreach ([ConsentimientoService::COMPARTIR_PROFESIONAL] as $codigo) {
            if (TipoConsentimiento::query()->where('codigo', $codigo)->exists()) {
                app(ConsentimientoService::class)->otorgar($appUser, $codigo);
            }
        }

        // Historial: los últimos días laborales, sin el de hoy (para poder probar el check-in).
        // Cada «mal» lleva su motivo, como lo pide la app.
        $estados = [
            [EstadoCheckIn::Bien, null], [EstadoCheckIn::Bien, null],
            [EstadoCheckIn::Mal, MotivoCheckIn::SobrecargaLaboral], [EstadoCheckIn::Bien, null],
            [EstadoCheckIn::Mal, MotivoCheckIn::ConvivenciaLaboral], [EstadoCheckIn::Bien, null],
            [EstadoCheckIn::Bien, null], [EstadoCheckIn::Mal, MotivoCheckIn::PersonalEnHogar],
        ];
        $dia = now()->subDay();
        foreach ($estados as [$estado, $motivo]) {
            while ($dia->isWeekend()) {
                $dia = $dia->subDay();
            }
            $appUser->checkIns()->create([
                'estado' => $estado,
                'motivo' => $motivo,
                'registrado_at' => $dia->setTime(17, 0),
            ]);
            $dia = $dia->subDay();
        }
    }
}
