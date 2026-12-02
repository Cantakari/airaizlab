<?php
/**
 * Endpoint de exportación del Banco de Preguntas en formato JSON o SQL (para XAMPP / phpMyAdmin).
 * Método: GET (?formato=json|sql)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/auth_docente.php';

$docente = requerir_docente_api();

$formato = strtolower(trim((string) ($_GET['formato'] ?? 'json')));
if (!in_array($formato, ['json', 'sql'], true)) {
    responder_json([
        'success' => false,
        'error' => 'Formato inválido. Usa json o sql.',
    ], 400);
}

try {
    $pdo = obtener_conexion_pdo();
    $stmt = $pdo->prepare(
        'SELECT id, profesor_id, titulo, curso_nivel, eje_tematico, dificultad, tipo_respuesta,
                enunciado, alternativas_json, respuesta_correcta, pistas_json,
                solucion_paso_a_paso, estado, creado_con_ia, fecha_creacion
         FROM banco_preguntas
         WHERE profesor_id = :profesor_id
         ORDER BY id ASC'
    );
    $stmt->execute([':profesor_id' => $docente['id']]);
    $filas = $stmt->fetchAll();

    $fechaTag = date('Ymd_His');

    if ($formato === 'json') {
        $export = array_map(static function (array $fila): array {
            $alts = json_decode((string) ($fila['alternativas_json'] ?? '[]'), true);
            $pistas = json_decode((string) ($fila['pistas_json'] ?? '[]'), true);
            return [
                'id' => (int) $fila['id'],
                'titulo' => $fila['titulo'],
                'curso_nivel' => $fila['curso_nivel'],
                'eje_tematico' => $fila['eje_tematico'],
                'dificultad' => $fila['dificultad'],
                'tipo_respuesta' => $fila['tipo_respuesta'],
                'enunciado' => $fila['enunciado'],
                'alternativas' => is_array($alts) ? $alts : [],
                'respuesta_correcta' => $fila['respuesta_correcta'],
                'pistas' => is_array($pistas) ? $pistas : [],
                'solucion_paso_a_paso' => $fila['solucion_paso_a_paso'],
                'estado' => $fila['estado'],
                'creado_con_ia' => (bool) $fila['creado_con_ia'],
                'fecha_creacion' => $fila['fecha_creacion'],
            ];
        }, $filas);

        header('Content-Type: application/json; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"raizlab_banco_{$fechaTag}.json\"");
        echo json_encode([
            'plataforma' => 'RaízLab · Colegio Antonio Varas',
            'exportado_por' => $docente['nombre'],
            'fecha_exportacion' => date('c'),
            'total' => count($export),
            'preguntas' => $export,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    // Formato SQL compatible con phpMyAdmin / XAMPP
    header('Content-Type: application/sql; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"raizlab_banco_{$fechaTag}.sql\"");

    echo "-- RaízLab · Exportación Banco de Preguntas\n";
    echo "-- Docente: {$docente['nombre']}\n";
    echo '-- Fecha: ' . date('Y-m-d H:i:s') . "\n\n";
    echo "USE `raizlab`;\n\n";

    foreach ($filas as $fila) {
        $altSql = $fila['alternativas_json'] === null ? 'NULL' : $pdo->quote((string) $fila['alternativas_json']);
        echo sprintf(
            "INSERT INTO `banco_preguntas` (`profesor_id`, `titulo`, `curso_nivel`, `eje_tematico`, `dificultad`, `tipo_respuesta`, `enunciado`, `alternativas_json`, `respuesta_correcta`, `pistas_json`, `solucion_paso_a_paso`, `estado`, `creado_con_ia`) VALUES (%d, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %d);\n",
            (int) $fila['profesor_id'],
            $pdo->quote((string) $fila['titulo']),
            $pdo->quote((string) $fila['curso_nivel']),
            $pdo->quote((string) $fila['eje_tematico']),
            $pdo->quote((string) $fila['dificultad']),
            $pdo->quote((string) $fila['tipo_respuesta']),
            $pdo->quote((string) $fila['enunciado']),
            $altSql,
            $pdo->quote((string) $fila['respuesta_correcta']),
            $pdo->quote((string) $fila['pistas_json']),
            $pdo->quote((string) $fila['solucion_paso_a_paso']),
            $pdo->quote((string) $fila['estado']),
            (int) $fila['creado_con_ia']
        );
    }
    exit;
} catch (Throwable $ex) {
    responder_json([
        'success' => false,
        'error' => 'Error al exportar el banco: ' . $ex->getMessage(),
    ], 500);
}
