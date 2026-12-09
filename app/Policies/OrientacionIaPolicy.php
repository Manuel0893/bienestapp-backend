<?php

namespace App\Policies;

use App\Models\OrientacionIa;
use App\Models\User;

/**
 * La orientación resume texto de la persona, así que se trata como una nota clínica:
 * solo la ve y la revisa el profesional asignado al caso (mientras el caso siga abierto).
 */
class OrientacionIaPolicy
{
    public function revisar(User $user, OrientacionIa $orientacion): bool
    {
        return $user->can('update', $orientacion->caso);
    }
}
