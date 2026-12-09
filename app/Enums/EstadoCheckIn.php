<?php

namespace App\Enums;

enum EstadoCheckIn: string
// ": string" indica que cada caso tiene un valor de texto, se guarda en la en la columna de la bd
{
    case Bien = 'bien';
    case Cansado = 'cansado';
    case MalEmocional = 'mal_emocional';
    case MalFisico = 'mal_fisico';
    case Mal = 'mal';
    case Omitido = 'omitido';

    // teto para mostrar en panel
    public function etiqueta(): string
    {
        return match ($this) {
            self::Bien => 'Bien',
            self::Cansado => 'Cansado',
            self::MalEmocional => 'Mal Emocional',
            self::MalFisico => 'Mal Físico',
            self::Mal => 'Mal',
            self::Omitido => 'Sin respuesta',
        };
    }

    /**
     * Estados que la app ofrece hoy: solo «bien» o «mal»; el detalle de lo que pasa va en el motivo.
     * «Cansado», «mal emocional» y «mal físico» se conservan solo por los registros anteriores y el triaje.
     *
     * @return list<self>
     */
    public static function ofrecidos(): array
    {
        return [self::Bien, self::Mal];
    }

    /**
     * Verdadero para los estados que cuentan como una respuesta negativa (los actuales y los anteriores).
     */
    public function esNegativo(): bool
    {
        return in_array($this, [self::Mal, self::MalEmocional, self::MalFisico, self::Cansado], true);
    }

    // "match" es como un switch que devuelve un valor
    // "self" se refiere al propio enum
}
