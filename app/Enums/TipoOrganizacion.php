<?php

namespace App\Enums;

/**
 * Tipo de organización a la que pertenece una persona. Define qué lista de cargos se le ofrece.
 */
enum TipoOrganizacion: string
{
    case Empresa = 'empresa';
    case Escuela = 'escuela';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Empresa => 'Empresa',
            self::Escuela => 'Escuela',
        };
    }
}
