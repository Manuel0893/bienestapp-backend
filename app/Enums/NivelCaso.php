<?php

namespace App\Enums;

enum NivelCaso: string
{
    case Amarillo = 'amarillo';
    case Rojo = 'rojo';

    /**
     * Indica si, en este nivel, el profesional asignado puede consultar la identidad (protocolo de emergencia).
     * El rojo siempre; el amarillo mientras `panel.identidad_en_amarillo` esté activo.
     * `config()` lee config/panel.php (en TypeScript sería como leer un objeto de configuración global).
     */
    public function permiteVerIdentidad(): bool
    {
        return match ($this) {
            self::Rojo => true,
            self::Amarillo => (bool) config('panel.identidad_en_amarillo'),
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Amarillo => 'Amarillo',
            self::Rojo => 'Rojo',
        };
    }
}
