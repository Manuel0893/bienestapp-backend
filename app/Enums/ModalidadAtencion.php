<?php

namespace App\Enums;

/**
 * Cómo pide la persona que la atienda un profesional.
 */
enum ModalidadAtencion: string
{
    case EnLinea = 'en_linea';
    case Presencial = 'presencial';

    /**
     * Motivo que se anota en el caso (lo ve el profesional en el panel).
     */
    public function motivo(): string
    {
        return match ($this) {
            self::EnLinea => 'Pide hablar con un profesional (en línea)',
            self::Presencial => 'Pide atención presencial en el lugar de trabajo',
        };
    }
}
