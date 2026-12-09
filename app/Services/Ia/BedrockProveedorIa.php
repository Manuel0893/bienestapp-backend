<?php

namespace App\Services\Ia;

use App\Contracts\ProveedorIa;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Amazon Bedrock mediante la API "Converse", autenticada con una clave de API de Bedrock
 * (cabecera Bearer). No usa el SDK de AWS, solo el cliente HTTP de Laravel.
 */
class BedrockProveedorIa implements ProveedorIa
{
    public function __construct(
        private string $region,
        private string $modelo,
        private string $apiKey,
        private int $timeout = 20,
        private int $maxTokens = 600,
    ) {}

    public function generar(string $instrucciones, string $entrada): string
    {
        return $this->invocar($instrucciones, [['rol' => 'usuario', 'texto' => $entrada]], 0.0);
    }

    public function conversar(string $instrucciones, array $mensajes): string
    {
        // En una conversación se permite algo de variedad en la redacción.
        return $this->invocar($instrucciones, $mensajes, 0.4);
    }

    /**
     * @param  list<array{rol: string, texto: string}>  $mensajes
     */
    private function invocar(string $instrucciones, array $mensajes, float $temperatura): string
    {
        // El ID del modelo puede llevar ":" o "/", por eso se codifica en la URL.
        $url = sprintf(
            'https://bedrock-runtime.%s.amazonaws.com/model/%s/converse',
            $this->region,
            rawurlencode($this->modelo),
        );

        $respuesta = Http::withToken($this->apiKey)
            ->timeout($this->timeout)
            ->acceptJson()
            ->post($url, [
                'system' => [['text' => $instrucciones]],
                // Bedrock llama "user" y "assistant" a los roles; aquí se traducen.
                'messages' => array_map(fn (array $mensaje): array => [
                    'role' => $mensaje['rol'] === 'asistente' ? 'assistant' : 'user',
                    'content' => [['text' => $mensaje['texto']]],
                ], $mensajes),
                'inferenceConfig' => ['maxTokens' => $this->maxTokens, 'temperature' => $temperatura],
            ])
            ->throw();

        // `data_get` lee una ruta con puntos y devuelve null si no existe (como `a?.b?.c` en TS).
        $texto = data_get($respuesta->json(), 'output.message.content.0.text');

        if (! is_string($texto) || $texto === '') {
            throw new RuntimeException('Bedrock respondió sin texto.');
        }

        return $texto;
    }

    public function modelo(): string
    {
        return $this->modelo;
    }
}
