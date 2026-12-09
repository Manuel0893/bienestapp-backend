<?php

namespace App\Enums;

enum EstadoCaso: string
{
    case Nuevo = 'nuevo';
    case EnContacto = 'en_contacto';
    case EnSeguimiento = 'en_seguimiento';
    case Derivado = 'derivado';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Nuevo => 'Nuevo',
            self::EnContacto => 'En contacto',
            self::EnSeguimiento => 'En seguimiento',
            self::Derivado => 'Derivado',
            self::Cerrado => 'Cerrado',
        };
    }

    /**
     * Indica si un caso en este estado puede pasar a "en seguimiento":
     * solo desde "en contacto" o "derivado". La usan CasoService y CasoPolicy.
     */
    public function permiteSeguimiento(): bool
    {
        return in_array($this, [self::EnContacto, self::Derivado], true);
    }
}
