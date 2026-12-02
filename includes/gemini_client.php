<?php
/**
 * Cliente compartido para llamadas REST a Google Gemini (generateContent).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/ia_config.php';
require_once __DIR__ . '/auth_docente.php';

/**
 * Verifica que GEMINI_API_KEY esté configurada; responde 400 JSON si falta.
 */
function verificar_api_key_gemini(): void
{
    if (
        !defined('GEMINI_API_KEY') ||
        GEMINI_API_KEY === '' ||
        GEMINI_API_KEY === 'PEGA_TU_API_KEY_DE_GEMINI_AQUI'
    ) {
        responder_json([
            'success' => false,
            'error' => 'Falta configurar GEMINI_API_KEY en config/ia_config.php.',
        ], 400);
    }
}

/**
 * Limpia posibles bloques markdown ```json ... ``` o ``` ... ``` de una cadena.
 */
function limpiar_cercas_markdown(string $texto): string
{
    $limpio = trim($texto);
    if (preg_match('/^```(?:[a-zA-Z0-9_-]+)?\s*(.*?)\s*```$/is', $limpio, $coincidencia)) {
        return trim($coincidencia[1]);
    }
    return $limpio;
}

/**
 * Ejecuta una llamada POST cURL a Gemini generateContent y retorna el texto generado.
 *
 * @param array<string, mixed> $generationConfig
 */
function llamar_gemini_generate_content(
    string $systemInstruction,
    string $userPrompt,
    array $generationConfig = []
): string {
    verificar_api_key_gemini();

    $payloadGemini = [
        'system_instruction' => [
            'parts' => [
                ['text' => $systemInstruction],
            ],
        ],
        'contents' => [
            [
                'role' => 'user',
                'parts' => [
                    ['text' => $userPrompt],
                ],
            ],
        ],
        'generationConfig' => $generationConfig,
    ];

    $endpoint = GEMINI_API_BASE_URL . rawurlencode(GEMINI_MODEL) . ':generateContent';

    $ch = curl_init($endpoint);
    if ($ch === false) {
        responder_json([
            'success' => false,
            'error' => 'No se pudo inicializar cURL en PHP.',
        ], 500);
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => GEMINI_TIMEOUT_SECONDS,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . GEMINI_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($payloadGemini, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);

    $respuestaRaw = curl_exec($ch);
    $curlErrno = curl_errno($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respuestaRaw === false || $curlErrno !== 0) {
        $detalle = $curlErrno === 60
            ? 'Error de certificado SSL en cURL local (verifica curl.cainfo en php.ini de XAMPP).'
            : "Error de conexión con Gemini: {$curlError}";
        responder_json([
            'success' => false,
            'error' => $detalle,
        ], 502);
    }

    $respuestaApi = json_decode($respuestaRaw, true);
    if (!is_array($respuestaApi)) {
        responder_json([
            'success' => false,
            'error' => 'La respuesta de Gemini no pudo interpretarse como JSON.',
        ], 502);
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $mensajeApi = (string) ($respuestaApi['error']['message'] ?? "Error HTTP {$httpCode} al consultar Gemini.");
        responder_json([
            'success' => false,
            'error' => $mensajeApi,
        ], $httpCode >= 400 && $httpCode < 500 ? $httpCode : 502);
    }

    $textoGenerado = $respuestaApi['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($textoGenerado) || trim($textoGenerado) === '') {
        $finishReason = (string) ($respuestaApi['candidates'][0]['finishReason'] ?? 'desconocida');
        responder_json([
            'success' => false,
            'error' => "Gemini no devolvió contenido utilizable (razón: {$finishReason}).",
        ], 502);
    }

    return limpiar_cercas_markdown($textoGenerado);
}
