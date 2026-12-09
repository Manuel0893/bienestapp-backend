<?php

return [

    /*
    | MÓDULO AISLADO (implementación futura). Orientación y chat de apoyo con IA.
    | Apagada por defecto: no hay presupuesto para contratar una IA, así que el piloto corre sin ella.
    | Con false: no se llama a ningún proveedor, no se ofrece el permiso «usar_asistente_ia», el chat
    | responde «no disponible» y la métrica de coincidencia IA–profesional sale pendiente.
    | Se enciende con ASISTENTE_IA_HABILITADO=true y un driver real (ver docs/ia-modulo-futuro.md).
    | Solo se usa con el consentimiento de la persona y nunca en casos rojos.
    */
    'habilitado' => (bool) env('ASISTENTE_IA_HABILITADO', false),

    /*
    | Quién genera la orientación: "log" (simulado, solo desarrollo) o "bedrock" (Amazon Bedrock).
    */
    'driver' => env('ASISTENTE_IA_DRIVER', 'log'),

    /*
    | Versión del prompt (archivo resources/prompts/orientacion-{version}.md). Se guarda en cada
    | orientación para saber con qué instrucciones se generó.
    */
    'version_prompt' => env('ASISTENTE_IA_PROMPT', 'v1'),

    /* Cuántos check-ins previos se envían como contexto. */
    'check_ins_previos' => 7,

    /*
    | Chat de apoyo con la IA. Versión del prompt (resources/prompts/asistente-{version}.md), cuántos
    | mensajes de la conversación se envían como contexto y el máximo de mensajes de la persona por día.
    */
    'chat' => [
        'version_prompt' => env('ASISTENTE_CHAT_PROMPT', 'v1'),
        'contexto_mensajes' => 20,
        'maximo_diario' => 30,
        'maximo_caracteres' => 500,
    ],

    /*
    | Amazon Bedrock (API Converse con clave de API de Bedrock, sin SDK).
    | El modelo se copia desde la consola de Bedrock (ID o perfil de inferencia habilitado en tu cuenta).
    */
    'bedrock' => [
        'region' => env('AWS_BEDROCK_REGION', 'us-east-1'),
        'modelo' => env('BEDROCK_MODEL_ID'),
        'api_key' => env('AWS_BEARER_TOKEN_BEDROCK'),
        'timeout' => 20,
        'max_tokens' => 600,
    ],

];
