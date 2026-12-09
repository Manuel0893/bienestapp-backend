<?php

namespace App\Enums;

enum TipoEventoCaso: string
{
    case Creado = 'creado';
    case Tomado = 'tomado';
    case Devuelto = 'devuelto';
    case Reclasificado = 'reclasificado';
    case Derivado = 'derivado';
    case SeguimientoIniciado = 'seguimiento_iniciado';
    case IdentidadConsultada = 'identidad_consultada';
    /** Heredado del módulo de contactos de confianza (retirado): ya no se genera, pero los casos antiguos pueden tenerlo. */
    case ContactosAlertados = 'contactos_alertados';
    case Reabierto = 'reabierto';
    case Reasignado = 'reasignado';
    case LlamadaRegistrada = 'llamada_registrada';
    case TemaChat = 'tema_chat';
    case AyudaHabilitada = 'ayuda_habilitada';
    case Cerrado = 'cerrado';

    /**
     * Texto para mostrar en la línea de tiempo del caso.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Creado => 'Caso creado',
            self::Tomado => 'Caso tomado',
            self::Devuelto => 'Caso devuelto a la bandeja',
            self::Reclasificado => 'Caso reclasificado',
            self::Derivado => 'Caso derivado',
            self::SeguimientoIniciado => 'Seguimiento iniciado',
            self::IdentidadConsultada => 'Identidad consultada (emergencia)',
            self::ContactosAlertados => 'Contactos de confianza avisados',
            self::Reabierto => 'Caso reabierto',
            self::Reasignado => 'Caso reasignado',
            self::LlamadaRegistrada => 'Llamada registrada',
            self::TemaChat => 'Temas mencionados en el chat de apoyo',
            self::AyudaHabilitada => 'Botón de ayuda habilitado',
            self::Cerrado => 'Caso cerrado',
        };
    }
}
