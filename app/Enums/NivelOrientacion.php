<?php

namespace App\Enums;

/**
 * Nivel que sugiere la IA. A diferencia de `NivelCaso`, incluye verde (sin caso).
 */
enum NivelOrientacion: string
{
    case Verde = 'verde';
    case Amarillo = 'amarillo';
    case Rojo = 'rojo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Verde => 'Verde',
            self::Amarillo => 'Amarillo',
            self::Rojo => 'Rojo',
        };
    }

    /**
     * Gravedad para comparar niveles (como un número en TS: `peso > otroPeso`).
     */
    public function peso(): int
    {
        return match ($this) {
            self::Verde => 0,
            self::Amarillo => 1,
            self::Rojo => 2,
        };
    }

    /**
     * Equivalente de un caso abierto (`null` = sin caso = verde).
     */
    public static function desdeCaso(?NivelCaso $nivel): self
    {
        return match ($nivel) {
            NivelCaso::Rojo => self::Rojo,
            NivelCaso::Amarillo => self::Amarillo,
            null => self::Verde,
        };
    }
}
