<?php

namespace App\Enums;

enum RolTurno: string
{
    case Titular = 'titular';
    case Respaldo = 'respaldo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Titular => 'Titular',
            self::Respaldo => 'Respaldo',
        };
    }
}
