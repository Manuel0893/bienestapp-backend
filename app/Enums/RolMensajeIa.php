<?php

namespace App\Enums;

/**
 * Quién escribió un mensaje del chat de apoyo.
 */
enum RolMensajeIa: string
{
    case Usuario = 'usuario';
    case Asistente = 'asistente';
}
