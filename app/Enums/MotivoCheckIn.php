<?php

namespace App\Enums;

/**
 * Motivo que la persona elige al enviar un estado que no es «bien».
 * Es el «por qué» del estado: sirve para que el equipo entienda el contexto y para las métricas del piloto.
 */
enum MotivoCheckIn: string
{
    case SobrecargaLaboral = 'sobrecarga_laboral';
    case ConvivenciaLaboral = 'convivencia_laboral';
    case PersonalEnHogar = 'personal_en_hogar';
    case Otro = 'otro';

    /** Texto para el panel y la app. */
    public function etiqueta(): string
    {
        return match ($this) {
            self::SobrecargaLaboral => 'Sobrecarga laboral',
            self::ConvivenciaLaboral => 'Convivencia laboral',
            self::PersonalEnHogar => 'Problema personal en el hogar',
            self::Otro => 'Otro',
        };
    }

    /**
     * Subopciones para especificar el motivo (clave => texto). «Otro» no tiene: se explica con la descripción.
     * Provisional hasta que el equipo psicológico las valide. En TypeScript sería un `Record<string, string>`.
     *
     * @return array<string, string>
     */
    public function subopciones(): array
    {
        return match ($this) {
            self::SobrecargaLaboral => [
                'exceso_de_tareas' => 'Demasiadas tareas',
                'plazos_ajustados' => 'Plazos muy ajustados',
                'jornada_extensa' => 'Jornada muy extensa',
                'faltan_recursos' => 'Faltan recursos o personal',
            ],
            self::ConvivenciaLaboral => [
                'personas_especificas' => 'Problemas con personas específicas en el trabajo',
                'hostigamiento' => 'Hostigamiento',
                'grupos_o_burlas' => 'Con grupos o burlas',
            ],
            self::PersonalEnHogar => [
                'economico' => 'Problemas económicos',
                'problemas_de_casa' => 'Problemas específicos de casa',
            ],
            self::Otro => [],
        };
    }

    /**
     * «Otro» obliga a explicar el motivo (con la nota del check-in); en los demás la descripción es opcional.
     */
    public function exigeDescripcion(): bool
    {
        return $this === self::Otro;
    }

    /**
     * Estados en los que se pide un motivo: los que se ofrecen en la app, menos «bien».
     *
     * @return list<EstadoCheckIn>
     */
    public static function estadosQueLoPiden(): array
    {
        return [EstadoCheckIn::Mal];
    }
}
