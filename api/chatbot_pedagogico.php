<?php
/**
 * Endpoint API: Chatbot Pedagógico RaízLab para docentes (5° a 8° Básico y Media).
 * Método: POST (application/json)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/validacion_ejercicio.php';
require_once __DIR__ . '/../includes/gemini_client.php';

requerir_docente_api();
$input = leer_json_post();

$mensaje = trim((string) ($input['mensaje'] ?? ''));
$curso = trim((string) ($input['curso_nivel'] ?? '5° a 8° Básico'));

if ($mensaje === '') {
    responder_json([
        'success' => false,
        'error' => 'Escribe una consulta pedagógica para el asistente.',
    ], 400);
}

$systemInstruction = 'Eres el Chatbot Pedagógico de RaízLab para docentes del Colegio Antonio Varas (Vicuña, Chile), especializado en matemáticas de 5° a 8° Básico y Enseñanza Media. '
    . 'Responde con claridad didáctica, ejemplos concretos, errores frecuentes de estudiantes, sugerencias de pistas formativas y notación matemática LaTeX entre signos $...$. '
    . 'Sé conciso, práctico y directo (máximo 220 palabras).';

$userPrompt = "Nivel de referencia: {$curso}\nConsulta del docente:\n{$mensaje}";

$respuesta = llamar_gemini_generate_content($systemInstruction, $userPrompt, [
    'temperature' => 0.45,
]);

responder_json([
    'success' => true,
    'respuesta' => $respuesta,
]);
