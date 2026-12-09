<?php

namespace App\Enums;

// Enum respaldado por string: cada caso se guarda en la BD como ese texto.
// En TypeScript sería: enum RangoEdad { Entre18y29 = '18-29', ... }
enum RangoEdad: string
{
    case Entre18y29 = '18-29';
    case Entre30y44 = '30-44';
    case Entre45y59 = '45-59';
    case Mas60 = '60+';
}
