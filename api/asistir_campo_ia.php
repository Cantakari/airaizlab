<?php
/**
 * Endpoint API: Asistencia pedagógica independiente con IA para Pista 1, Pista 2 y Solución paso a paso.
 * Método: POST (application/json)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/validacion_ejercicio.php';
require_once __DIR__ . '/../includes/gemini_client.php';

requerir_docente_api();

$input = leer_json_post();

$campo = trim((string) ($input['campo'] ?? ''));
$accion = trim((string) ($input['accion'] ?? ''));
$enunciado = trim((string) ($input['enunciado'] ?? ''));
$respuestaCorrecta = trim((string) ($input['respuesta_correcta'] ?? ''));
$cursoNivel = trim((string) ($input['curso_nivel'] ?? '8° Básico'));
$textoActual = trim((string) ($input['texto_actual'] ?? ''));

$camposPermitidos = ['pista_1', 'pista_2', 'solucion'];
if (!in_array($campo, $camposPermitidos, true)) {
    responder_json([
        'success' => false,
        'error' => 'Campo inválido. Debe ser pista_1, pista_2 o solucion.',
    ], 400);
}

if (!in_array($accion, ['sugerir', 'mejorar'], true)) {
    responder_json([
        'success' => false,
        'error' => 'Acción inválida. Debe ser sugerir o mejorar.',
    ], 400);
}

if ($enunciado === '') {
    responder_json([
        'success' => false,
        'error' => 'Escribe primero el enunciado del ejercicio para que la IA pueda ayudarte.',
    ], 400);
}

if ($accion === 'mejorar' && $textoActual === '') {
    responder_json([
        'success' => false,
        'error' => 'Escribe primero un borrador en este campo para mejorar su redacción, o usa "Sugerir con IA".',
    ], 400);
}

$reglasPorCampo = [
    'pista_1' => 'Genera o mejora una orientación conceptual inicial (máximo 2 o 3 líneas) que guíe al estudiante sobre qué propiedad matemática, concepto o primer paso usar, SIN revelar la respuesta ni realizar el cálculo final. Usa formato LaTeX estándar ($...$) para expresiones matemáticas.',
    'pista_2' => 'Genera o mejora una pista procedimental más específica (2 o 3 líneas) que muestre el planteamiento intermedio o la transformación clave del problema, dejando únicamente el cálculo final al estudiante y sin entregar la respuesta final. Usa formato LaTeX estándar ($...$).',
    'solucion' => 'Genera o mejora el desarrollo matemático paso a paso completo, numerado (1., 2., 3., ...), claro, riguroso y con enfoque formativo, usando sintaxis LaTeX estándar ($...$) para todas las fórmulas y operaciones hasta llegar al resultado final.',
];

$systemInstruction = 'Eres el asistente pedagógico de RaízLab, una plataforma interactiva de matemáticas para enseñanza básica y media en Chile. '
    . 'Tu tarea es redactar o mejorar un único bloque pedagógico del ejercicio con lenguaje cercano, formativo y sin tono punitivo. '
    . 'Instrucción específica para este campo: ' . $reglasPorCampo[$campo] . ' '
    . 'Responde ÚNICAMENTE con un objeto JSON válido con la clave "texto" (string), sin bloques markdown ni texto fuera del JSON.';

$contexto = [
    "Nivel educativo: {$cursoNivel}",
    "Enunciado del ejercicio:\n{$enunciado}",
];

if ($respuestaCorrecta !== '') {
    $contexto[] = "Respuesta correcta de referencia:\n{$respuestaCorrecta}";
}

if ($accion === 'mejorar') {
    $contexto[] = "Texto actual escrito por el docente (mejóralo pedagógicamente conservando su intención y agregando LaTeX limpio entre \$...\$ donde corresponda):\n{$textoActual}";
} else {
    $contexto[] = 'Acción solicitada: Sugerir desde cero el contenido óptimo para este campo basándote en el enunciado.';
}

$userPrompt = implode("\n\n", $contexto);

$responseSchema = [
    'type' => 'OBJECT',
    'properties' => [
        'texto' => ['type' => 'STRING'],
    ],
    'required' => ['texto'],
];

$jsonLimpio = llamar_gemini_generate_content($systemInstruction, $userPrompt, [
    'temperature' => 0.35,
    'responseMimeType' => 'application/json',
    'responseSchema' => $responseSchema,
]);

$decodificado = json_decode($jsonLimpio, true);
$textoFinal = is_array($decodificado) && isset($decodificado['texto'])
    ? trim((string) $decodificado['texto'])
    : '';

if ($textoFinal === '') {
    responder_json([
        'success' => false,
        'error' => 'La IA no devolvió texto válido para este campo.',
    ], 502);
}

$textoFinal = limpiar_cercas_markdown($textoFinal);

responder_json([
    'success' => true,
    'texto' => $textoFinal,
]);
