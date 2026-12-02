<?php
/**
 * Endpoint API: Genera un ejercicio matemático formativo con Google Gemini.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/gemini_client.php';
require_once __DIR__ . '/../includes/validacion_ejercicio.php';

$docente = requerir_docente_api();
$payload = leer_json_post();

$promptUsuario = trim((string) ($payload['prompt'] ?? ''));
if ($promptUsuario === '') {
    responder_json(['success' => false, 'error' => 'Debes indicar una solicitud o tema para generar el ejercicio.'], 400);
}

$catalogo = obtener_catalogo_curricular();
$curso = trim((string) ($payload['curso_nivel'] ?? '5° Básico'));
if (!in_array($curso, $catalogo['cursos'], true)) {
    $curso = '5° Básico';
}

$eje = trim((string) ($payload['eje_tematico'] ?? 'Números y Operaciones'));
if (!in_array($eje, $catalogo['ejes'], true)) {
    $eje = 'Números y Operaciones';
}

$dificultad = trim((string) ($payload['dificultad'] ?? 'Media'));
if (!in_array($dificultad, $catalogo['dificultades'], true)) {
    $dificultad = 'Media';
}

$tipoRespuesta = trim((string) ($payload['tipo_respuesta'] ?? 'opcion_multiple'));
if (!in_array($tipoRespuesta, ['opcion_multiple', 'numerica'], true)) {
    $tipoRespuesta = 'opcion_multiple';
}

$systemInstruction = <<<SYS
Eres un diseñador instruccional y profesor de Matemática en Chile especializado en retroalimentación formativa no punitiva.
Responde ÚNICAMENTE con un objeto JSON válido (sin texto adicional ni markdown) con esta estructura exacta:
{
  "titulo": "Título breve y claro",
  "curso_nivel": "{$curso}",
  "eje_tematico": "{$eje}",
  "dificultad": "{$dificultad}",
  "tipo_respuesta": "{$tipoRespuesta}",
  "enunciado": "Enunciado con LaTeX entre signos $...$ cuando corresponda",
  "alternativas": [
    {"letra": "A", "texto": "...", "es_correcta": true},
    {"letra": "B", "texto": "...", "es_correcta": false},
    {"letra": "C", "texto": "...", "es_correcta": false},
    {"letra": "D", "texto": "...", "es_correcta": false}
  ],
  "respuesta_correcta": "A",
  "pistas": [
    "Pista 1: orienta el primer paso sin entregar la respuesta",
    "Pista 2: guía el procedimiento o identifica un error frecuente"
  ],
  "solucion_paso_a_paso": "Desarrollo claro paso a paso"
}
Si "tipo_respuesta" es "numerica", establece "alternativas": null y pon en "respuesta_correcta" solo el número exacto (ej: "27" o "3.5").
Si "tipo_respuesta" es "opcion_multiple", asegúrate de que exactamente una alternativa tenga "es_correcta": true y que "respuesta_correcta" coincida con su "letra" ("A", "B", "C" o "D").
Adapta el vocabulario y la complejidad al nivel "{$curso}" y al eje "{$eje}".
SYS;

$userPrompt = "Solicitud del docente: {$promptUsuario}\nCurso: {$curso}\nEje temático: {$eje}\nDificultad: {$dificultad}\nTipo de respuesta: {$tipoRespuesta}";

$textoGemini = llamar_gemini_generate_content($systemInstruction, $userPrompt, [
    'temperature' => 0.5,
    'responseMimeType' => 'application/json',
]);

$datosGenerados = json_decode($textoGemini, true);
if (!is_array($datosGenerados)) {
    responder_json([
        'success' => false,
        'error' => 'La respuesta de Gemini no contenía un JSON válido.',
    ], 502);
}

$datosGenerados['curso_nivel'] = $curso;
$datosGenerados['eje_tematico'] = $eje;
$datosGenerados['dificultad'] = $dificultad;
$datosGenerados['tipo_respuesta'] = $tipoRespuesta;

$validacion = validar_y_normalizar_ejercicio($datosGenerados);
if (!$validacion['ok'] || !isset($validacion['ejercicio'])) {
    responder_json([
        'success' => false,
        'error' => $validacion['error'] ?? 'No se pudo validar el ejercicio generado.',
    ], 422);
}

responder_json([
    'success' => true,
    'ejercicio' => $validacion['ejercicio'],
]);
