<?php

namespace App\Services\Ia;

use Illuminate\Support\Str;

/**
 * Quita datos personales del texto antes de enviarlo a un proveedor de IA.
 */
class Anonimizador
{
    /**
     * Reemplaza correos, RUT y teléfonos que la persona haya escrito, y limita el largo.
     * Es un método `static`: se llama sin crear un objeto, `Anonimizador::limpiar($texto)`
     * (en TS sería una función exportada de un módulo).
     */
    public static function limpiar(?string $texto, int $maximo = 1000): ?string
    {
        if (blank($texto)) {
            return null;
        }

        $texto = preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/u', '[correo]', $texto);
        $texto = preg_replace('/\b\d{1,2}\.?\d{3}\.?\d{3}-[\dkK]\b/u', '[rut]', $texto);
        $texto = preg_replace('/\+?\d[\d\s-]{7,}\d/u', '[teléfono]', $texto);

        return Str::limit($texto, $maximo, '');
    }
}
