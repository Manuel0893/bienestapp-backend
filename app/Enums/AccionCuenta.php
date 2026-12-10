<?php

namespace App\Enums;

/**
 * Acciones de administración sobre una cuenta del panel, tal como quedan en la auditoría.
 */
enum AccionCuenta: string
{
    case Creada = 'creada';
    case Desactivada = 'desactivada';
    case Reactivada = 'reactivada';
    case SupervisorOtorgado = 'supervisor_otorgado';
    case SupervisorRetirado = 'supervisor_retirado';
    case DosFactoresRestablecidos = 'dos_factores_restablecidos';
    case InvitacionReenviada = 'invitacion_reenviada';
    case AccesoExcepcionalAbierto = 'acceso_excepcional_abierto';
    case AccesoExcepcionalCerrado = 'acceso_excepcional_cerrado';
    case CasoConsultado = 'caso_consultado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Creada => 'Cuenta creada',
            self::Desactivada => 'Cuenta desactivada',
            self::Reactivada => 'Cuenta reactivada',
            self::SupervisorOtorgado => 'Rol de supervisor otorgado',
            self::SupervisorRetirado => 'Rol de supervisor retirado',
            self::DosFactoresRestablecidos => 'Verificación en dos pasos restablecida',
            self::InvitacionReenviada => 'Invitación reenviada',
            self::AccesoExcepcionalAbierto => 'Acceso excepcional a casos abierto',
            self::AccesoExcepcionalCerrado => 'Acceso excepcional a casos cerrado',
            self::CasoConsultado => 'Caso consultado con acceso excepcional',
        };
    }
}
