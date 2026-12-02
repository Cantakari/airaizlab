<?php
/**
 * Endpoint API: Guarda o actualiza un ejercicio en la tabla banco_preguntas.
 * Método: POST (application/json)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/validacion_ejercicio.php';

$docente = requerir_docente_api();
$input = leer_json_post();

$estado = trim((string) ($input['estado'] ?? 'borrador'));
if (!in_array($estado, ['borrador', 'publicado'], true)) {
    responder_json([
        'success' => false,
        'error' => 'Estado inválido. Debe ser "borrador" o "publicado".',
    ], 400);
}

$validacion = validar_y_normalizar_ejercicio($input, true);
if (!$validacion['ok']) {
    responder_json([
        'success' => false,
        'error' => $validacion['error'] ?? 'Datos del ejercicio inválidos.',
    ], 400);
}

$ejercicio = $validacion['ejercicio'];
$ejercicioId = isset($input['id']) && is_numeric($input['id']) ? (int) $input['id'] : 0;
$creadoConIa = isset($input['creado_con_ia']) ? ((int) (bool) $input['creado_con_ia']) : 1;

$alternativasJson = $ejercicio['tipo_respuesta'] === 'opcion_multiple'
    ? json_encode($ejercicio['alternativas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    : null;

$pistasJson = json_encode($ejercicio['pistas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

try {
    $pdo = obtener_conexion_pdo();

    if ($ejercicioId > 0) {
        $stmtCheck = $pdo->prepare(
            'SELECT id FROM banco_preguntas WHERE id = :id AND profesor_id = :profesor_id LIMIT 1'
        );
        $stmtCheck->execute([
            ':id' => $ejercicioId,
            ':profesor_id' => $docente['id'],
        ]);

        if (!$stmtCheck->fetch()) {
            responder_json([
                'success' => false,
                'error' => 'No se encontró el ejercicio o no tienes permisos para editarlo.',
            ], 404);
        }

        $stmtUpdate = $pdo->prepare(
            'UPDATE banco_preguntas
             SET titulo = :titulo,
                 curso_nivel = :curso_nivel,
                 eje_tematico = :eje_tematico,
                 dificultad = :dificultad,
                 tipo_respuesta = :tipo_respuesta,
                 enunciado = :enunciado,
                 alternativas_json = :alternativas_json,
                 respuesta_correcta = :respuesta_correcta,
                 pistas_json = :pistas_json,
                 solucion_paso_a_paso = :solucion_paso_a_paso,
                 estado = :estado,
                 creado_con_ia = :creado_con_ia
             WHERE id = :id AND profesor_id = :profesor_id'
        );

        $stmtUpdate->execute([
            ':titulo' => $ejercicio['titulo'],
            ':curso_nivel' => $ejercicio['curso_nivel'],
            ':eje_tematico' => $ejercicio['eje_tematico'],
            ':dificultad' => $ejercicio['dificultad'],
            ':tipo_respuesta' => $ejercicio['tipo_respuesta'],
            ':enunciado' => $ejercicio['enunciado'],
            ':alternativas_json' => $alternativasJson,
            ':respuesta_correcta' => $ejercicio['respuesta_correcta'],
            ':pistas_json' => $pistasJson,
            ':solucion_paso_a_paso' => $ejercicio['solucion_paso_a_paso'],
            ':estado' => $estado,
            ':creado_con_ia' => $creadoConIa,
            ':id' => $ejercicioId,
            ':profesor_id' => $docente['id'],
        ]);

        $idGuardado = $ejercicioId;
    } else {
        $stmtInsert = $pdo->prepare(
            'INSERT INTO banco_preguntas (
                profesor_id,
                titulo,
                curso_nivel,
                eje_tematico,
                dificultad,
                tipo_respuesta,
                enunciado,
                alternativas_json,
                respuesta_correcta,
                pistas_json,
                solucion_paso_a_paso,
                estado,
                creado_con_ia
            ) VALUES (
                :profesor_id,
                :titulo,
                :curso_nivel,
                :eje_tematico,
                :dificultad,
                :tipo_respuesta,
                :enunciado,
                :alternativas_json,
                :respuesta_correcta,
                :pistas_json,
                :solucion_paso_a_paso,
                :estado,
                :creado_con_ia
            )'
        );

        $stmtInsert->execute([
            ':profesor_id' => $docente['id'],
            ':titulo' => $ejercicio['titulo'],
            ':curso_nivel' => $ejercicio['curso_nivel'],
            ':eje_tematico' => $ejercicio['eje_tematico'],
            ':dificultad' => $ejercicio['dificultad'],
            ':tipo_respuesta' => $ejercicio['tipo_respuesta'],
            ':enunciado' => $ejercicio['enunciado'],
            ':alternativas_json' => $alternativasJson,
            ':respuesta_correcta' => $ejercicio['respuesta_correcta'],
            ':pistas_json' => $pistasJson,
            ':solucion_paso_a_paso' => $ejercicio['solucion_paso_a_paso'],
            ':estado' => $estado,
            ':creado_con_ia' => $creadoConIa,
        ]);

        $idGuardado = (int) $pdo->lastInsertId();
    }

    responder_json([
        'success' => true,
        'id' => $idGuardado,
        'estado' => $estado,
        'message' => $estado === 'publicado'
            ? 'Ejercicio publicado en el Banco de Preguntas.'
            : 'Borrador guardado correctamente.',
    ]);
} catch (Throwable $ex) {
    responder_json([
        'success' => false,
        'error' => 'Error al guardar en la base de datos: ' . $ex->getMessage(),
    ], 500);
}
