<?php

namespace App\Contracts;

/**
 * Modelo de IA que genera texto. Cada proveedor (Amazon Bedrock, el simulado de desarrollo)
 * implementa esta interfaz, igual que `EnviadorSms`: el resto de la app no sabe cuál se usa.
 */
interface ProveedorIa
{
    /**
     * Envía las instrucciones (prompt de sistema) y la entrada, y devuelve el texto del modelo.
     *
     * @throws \Throwable Si el proveedor falla (red, límites, configuración).
     */
    public function generar(string $instrucciones, string $entrada): string;

    /**
     * Conversa: recibe las instrucciones y el historial (de más antiguo a más nuevo; el último mensaje
     * es de la persona) y devuelve la respuesta del modelo.
     *
     * @param  list<array{rol: string, texto: string}>  $mensajes  `rol` es "usuario" o "asistente".
     *
     * @throws \Throwable Si el proveedor falla.
     */
    public function conversar(string $instrucciones, array $mensajes): string;

    /**
     * Identificador del modelo, para dejarlo registrado en cada orientación.
     */
    public function modelo(): string;
}
