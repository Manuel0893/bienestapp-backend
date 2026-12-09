<?php

namespace App\Enums;

/**
 * Con quién se comunica el profesional durante un caso rojo. Las decisiones y las diligencias
 * corresponden a la institución de prevención (ACHS, Mutual de Seguridad CChC o IST), que cuenta con
 * sus propios recursos clínicos; el sistema no incluye servicios de emergencia ni líneas de ayuda.
 */
enum DestinatarioLlamada: string
{
    case Persona = 'persona';
    case Achs = 'achs';
    case Mutual = 'mutual';
    case Ist = 'ist';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Persona => 'La persona',
            self::Achs => 'ACHS',
            self::Mutual => 'Mutual de Seguridad CChC',
            self::Ist => 'IST',
            self::Otro => 'Otro',
        };
    }

    /**
     * Número fijo para marcar. Ya no hay números predefinidos: siempre null.
     * Se mantiene para no cambiar el formato que consume el panel.
     */
    public function telefono(): ?string
    {
        return null;
    }
}
