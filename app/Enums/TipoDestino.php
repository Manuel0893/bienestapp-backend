<?php

namespace App\Enums;

enum TipoDestino: string
{
    case Mutual = 'mutual';
    case RedPublica = 'red_publica';
    case LineaAyuda = 'linea_ayuda';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Mutual => 'Mutual',
            self::RedPublica => 'Red pública',
            self::LineaAyuda => 'Línea de ayuda',
            self::Otro => 'Otro',
        };
    }
}
