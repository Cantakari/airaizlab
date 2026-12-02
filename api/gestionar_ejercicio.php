<?php
/**
 * Endpoint API: Acciones de gestión sobre ejercicios del Banco de Preguntas.
 * Acciones soportadas (POST JSON):
 * - cambiar_estado: borrador <-> publicado
 * - duplicar: crea una copia en estado borrador
 * - eliminar: elimina el ejercicio del docente
 * - asignar: registra reutilización del ejercicio en guía, evaluación o ticket de salida
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/validacion_ejercicio.php';

$docente = requerir_docente_api();
$input = leer_json_post();

$accion = trim((string) ($input['accion'] ?? ''));
$ejercicioId = isset($input['id']) && is_numeric($input['id']) ? (int) $input['id'] : 0;

if ($ejercicioId <= 0) {
    responder_json([
        'success' => false,
        'error' => 'ID de ejercicio inválido.',
    ], 400);
}

try {
    $pdo = obtener_conexion_pdo();
    $ejercicio = obtener_ejercicio_docente($pdo, $ejercicioId, $docente['id']);

    if ($ejercicio === null) {
        responder_json([
            'success' => false,
            'error' => 'No se encontró el ejercicio o no tienes permisos sobre él.',
        ], 404);
    }

    switch ($accion) {
        case 'cambiar_estado':
            $nuevoEstado = trim((string) ($input['estado'] ?? ''));
            if (!in_array($nuevoEstado, ['borrador', 'publicado'], true)) {
                $nuevoEstado = $ejercicio['estado'] === 'publicado' ? 'borrador' : 'publicado';
            }

            $stmt = $pdo->prepare(
                'UPDATE banco_preguntas
                 SET estado = :estado
                 WHERE id = :id AND profesor_id = :profesor_id'
            );
            $stmt->execute([
                ':estado' => $nuevoEstado,
                ':id' => $ejercicioId,
                ':profesor_id' => $docente['id'],
            ]);

            responder_json([
                'success' => true,
                'id' => $ejercicioId,
                'estado' => $nuevoEstado,
                'message' => $nuevoEstado === 'publicado'
                    ? 'Ejercicio publicado correctamente.'
                    : 'Ejercicio movido a borradores.',
            ]);

        case 'duplicar':
            $tituloCopia = mb_substr($ejercicio['titulo'] . ' (Copia)', 0, 255, 'UTF-8');
            $alternativasJson = $ejercicio['tipo_respuesta'] === 'opcion_multiple'
                ? json_encode($ejercicio['alternativas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
            $pistasJson = json_encode($ejercicio['pistas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $stmt = $pdo->prepare(
                'INSERT INTO banco_preguntas (
                    profesor_id, titulo, curso_nivel, eje_tematico, dificultad, tipo_respuesta,
                    enunciado, alternativas_json, respuesta_correcta, pistas_json,
                    solucion_paso_a_paso, estado, creado_con_ia
                ) VALUES (
                    :profesor_id, :titulo, :curso_nivel, :eje_tematico, :dificultad, :tipo_respuesta,
                    :enunciado, :alternativas_json, :respuesta_correcta, :pistas_json,
                    :solucion_paso_a_paso, :estado, :creado_con_ia
                )'
            );
            $stmt->execute([
                ':profesor_id' => $docente['id'],
                ':titulo' => $tituloCopia,
                ':curso_nivel' => $ejercicio['curso_nivel'],
                ':eje_tematico' => $ejercicio['eje_tematico'],
                ':dificultad' => $ejercicio['dificultad'],
                ':tipo_respuesta' => $ejercicio['tipo_respuesta'],
                ':enunciado' => $ejercicio['enunciado'],
                ':alternativas_json' => $alternativasJson,
                ':respuesta_correcta' => $ejercicio['respuesta_correcta'],
                ':pistas_json' => $pistasJson,
                ':solucion_paso_a_paso' => $ejercicio['solucion_paso_a_paso'],
                ':estado' => 'borrador',
                ':creado_con_ia' => $ejercicio['creado_con_ia'],
            ]);

            $nuevoId = (int) $pdo->lastInsertId();
            responder_json([
                'success' => true,
                'id' => $nuevoId,
                'message' => "Ejercicio duplicado como borrador (#{$nuevoId}).",
            ]);

        case 'eliminar':
            $stmt = $pdo->prepare(
                'DELETE FROM banco_preguntas WHERE id = :id AND profesor_id = :profesor_id'
            );
            $stmt->execute([
                ':id' => $ejercicioId,
                ':profesor_id' => $docente['id'],
            ]);

            responder_json([
                'success' => true,
                'id' => $ejercicioId,
                'message' => 'Ejercicio eliminado del Banco de Preguntas.',
            ]);

        case 'asignar':
            $tipoActividad = trim((string) ($input['tipo_actividad'] ?? 'guia_practica'));
            if (!in_array($tipoActividad, ['guia_practica', 'evaluacion', 'ticket_salida'], true)) {
                responder_json([
                    'success' => false,
                    'error' => 'Tipo de actividad inválido.',
                ], 400);
            }

            $nombreActividad = trim((string) ($input['nombre_actividad'] ?? ''));
            $cursoDestino = trim((string) ($input['curso_destino'] ?? $ejercicio['curso_nivel']));

            if ($nombreActividad === '') {
                responder_json([
                    'success' => false,
                    'error' => 'Ingresa un nombre para la guía, práctica o evaluación.',
                ], 400);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO asignaciones_ejercicios (
                    ejercicio_id, profesor_id, tipo_actividad, nombre_actividad, curso_destino
                ) VALUES (
                    :ejercicio_id, :profesor_id, :tipo_actividad, :nombre_actividad, :curso_destino
                )'
            );
            $stmt->execute([
                ':ejercicio_id' => $ejercicioId,
                ':profesor_id' => $docente['id'],
                ':tipo_actividad' => $tipoActividad,
                ':nombre_actividad' => mb_substr($nombreActividad, 0, 180, 'UTF-8'),
                ':curso_destino' => mb_substr($cursoDestino !== '' ? $cursoDestino : $ejercicio['curso_nivel'], 0, 50, 'UTF-8'),
            ]);

            $asigId = (int) $pdo->lastInsertId();
            responder_json([
                'success' => true,
                'asignacion_id' => $asigId,
                'message' => "Ejercicio asignado a \"{$nombreActividad}\" ({$cursoDestino}).",
            ]);

        default:
            responder_json([
                'success' => false,
                'error' => 'Acción no reconocida.',
            ], 400);
    }
} catch (Throwable $ex) {
    responder_json([
        'success' => false,
        'error' => 'Error al procesar la acción: ' . $ex->getMessage(),
    ], 500);
}
