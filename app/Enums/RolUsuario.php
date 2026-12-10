<?php

namespace App\Enums;

/**
 * Rol de una cuenta del panel. El administrador gestiona cuentas y catálogos y no tiene ficha
 * profesional, así que no ve casos ni datos clínicos. «Supervisor» no es un rol aparte: es una marca
 * de la ficha del profesional (`profesionales.es_supervisor`).
 */
enum RolUsuario: string
{
    case Administrador = 'administrador';
    case Profesional = 'profesional';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador/a',
            self::Profesional => 'Profesional',
        };
    }
}
