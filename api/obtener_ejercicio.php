<?php
/**
 * Endpoint API: Obtiene el detalle completo de un ejercicio del Banco de Preguntas
 * (incluyendo alternativas, pistas, solución y asignaciones) para vista previa / prueba.
 * Método: GET (?id=...)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/validacion_ejercicio.php';

$docente = requerir_docente_api();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    responder_json([
        'success' => false,
        'error' => 'Método no permitido. Se requiere GET.',
    ], 405);
}

$ejercicioId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($ejercicioId <= 0) {
    responder_json([
        'success' => false,
        'error' => 'Identificador de ejercicio inválido.',
    ], 400);
}

try {
    $pdo = obtener_conexion_pdo();
    $ejercicio = obtener_ejercicio_docente($pdo, $ejercicioId, $docente['id']);

    if ($ejercicio === null) {
        responder_json([
            'success' => false,
            'error' => 'No se encontró el ejercicio solicitado.',
        ], 404);
    }

    $stmtAsig = $pdo->prepare(
        'SELECT id, tipo_actividad, nombre_actividad, curso_destino, fecha_creacion
         FROM asignaciones_ejercicios
         WHERE ejercicio_id = :ejercicio_id AND profesor_id = :profesor_id
         ORDER BY fecha_creacion DESC, id DESC'
    );
    $stmtAsig->execute([
        ':ejercicio_id' => $ejercicioId,
        ':profesor_id' => $docente['id'],
    ]);
    $asignaciones = $stmtAsig->fetchAll();

    responder_json([
        'success' => true,
        'ejercicio' => $ejercicio,
        'asignaciones' => $asignaciones,
    ]);
} catch (Throwable $ex) {
    responder_json([
        'success' => false,
        'error' => 'Error al consultar el ejercicio: ' . $ex->getMessage(),
    ], 500);
}
