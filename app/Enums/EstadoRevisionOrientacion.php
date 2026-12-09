<?php

namespace App\Enums;

enum EstadoRevisionOrientacion: string
{
    case Pendiente = 'pendiente';
    case Confirmada = 'confirmada';
    case Descartada = 'descartada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de revisión',
            self::Confirmada => 'Confirmada por el profesional',
            self::Descartada => 'Descartada por el profesional',
        };
    }
}
