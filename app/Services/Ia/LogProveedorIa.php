<?php

namespace App\Services\Ia;

use App\Contracts\ProveedorIa;

/**
 * Proveedor simulado para desarrollo y pruebas: no llama a ningún servicio ni registra nada.
 * Responde con reglas muy simples sobre la entrada, solo para poder probar el flujo completo.
 */
class LogProveedorIa implements ProveedorIa
{
    public function generar(string $instrucciones, string $entrada): string
    {
        $nivel = str_contains($entrada, '"estado":"mal_emocional"') ? 'amarillo' : 'verde';

        return json_encode([
            'nivel_sugerido' => $nivel,
            'resumen' => 'Orientación simulada (proveedor de desarrollo).',
            'senales' => $nivel === 'verde' ? [] : ['Estado de ánimo bajo'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function conversar(string $instrucciones, array $mensajes): string
    {
        return json_encode([
            'respuesta' => 'Gracias por contarme. (Respuesta simulada del proveedor de desarrollo, esto es solo una PRUEBA). Si quieres, puedo sugerirte una pausa breve para respirar o conectarte con un profesional.',
            'ofrecer_profesional' => false,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function modelo(): string
    {
        return 'simulado';
    }
}
