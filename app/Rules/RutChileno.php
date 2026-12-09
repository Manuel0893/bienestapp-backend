<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Valida un RUT chileno con el dígito verificador (algoritmo módulo 11).
 * Acepta "12.345.678-5", "12345678-5" o "123456785".
 */
class RutChileno implements ValidationRule
{
    /**
     * Deja solo dígitos y K, en mayúscula y sin puntos ni guion: "12.345.678-k" => "12345678K".
     */
    public static function limpiar(string $rut): string
    {
        return strtoupper(preg_replace('/[^0-9kK]/', '', $rut) ?? '');
    }

    /**
     * Formato canónico para guardar: "12345678-5".
     */
    public static function normalizar(string $rut): string
    {
        $limpio = self::limpiar($rut);

        return substr($limpio, 0, -1).'-'.substr($limpio, -1);
    }

    public static function esValido(string $rut): bool
    {
        $limpio = self::limpiar($rut);

        // Cuerpo de 7 u 8 dígitos + dígito verificador.
        if (! preg_match('/^\d{7,8}[0-9K]$/', $limpio)) {
            return false;
        }

        $cuerpo = substr($limpio, 0, -1);
        $suma = 0;
        $factor = 2;

        // Se recorre el cuerpo de derecha a izquierda con factores 2,3,4,5,6,7,2,3...
        // `strrev` invierte el string, como `[...s].reverse().join('')` en TS.
        foreach (str_split(strrev($cuerpo)) as $digito) {
            $suma += (int) $digito * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);
        $esperado = match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };

        return $esperado === substr($limpio, -1);
    }

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::esValido($value)) {
            $fail('El RUT no es válido. Revisa el número y el dígito verificador.');
        }
    }
}
