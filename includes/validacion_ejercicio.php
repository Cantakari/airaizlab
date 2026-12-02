<?php
/**
 * Catálogo curricular y validación de ejercicios para RaízLab.
 */

declare(strict_types=1);

if (!function_exists('e')) {
    function e(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Lee y decodifica el cuerpo JSON de una petición HTTP POST.
 *
 * @return array<string, mixed>
 */
function leer_json_post(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        responder_json([
            'success' => false,
            'error' => 'Método no permitido. Se requiere POST.',
        ], 405);
    }

    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        responder_json([
            'success' => false,
            'error' => 'El cuerpo de la petición está vacío.',
        ], 400);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        responder_json([
            'success' => false,
            'error' => 'El cuerpo de la petición no es un JSON válido.',
        ], 400);
    }

    return $data;
}

/**
 * Retorna el catálogo de cursos, ejes temáticos y dificultades soportados.
 *
 * @return array{cursos: string[], ejes: string[], dificultades: string[]}
 */
function obtener_catalogo_curricular(): array
{
    return [
        'cursos' => [
            '5° Básico',
            '6° Básico',
            '7° Básico',
            '8° Básico',
            '1° Medio',
        ],
        'ejes' => [
            'Números y Operaciones',
            'Patrones y Álgebra',
            'Geometría',
            'Medición',
            'Datos y Probabilidades',
            'Números',
            'Álgebra y Funciones',
        ],
        'dificultades' => [
            'Básica',
            'Media',
            'Desafío',
        ],
    ];
}

/**
 * Valida y normaliza la estructura de un ejercicio generado por IA o enviado por el editor.
 *
 * @param array<string, mixed> $entrada
 * @return array{ok: bool, error?: string, ejercicio?: array<string, mixed>}
 */
function validar_y_normalizar_ejercicio(array $entrada, bool $exigirCamposCompletos = false): array
{
    $catalogo = obtener_catalogo_curricular();

    $titulo = trim((string) ($entrada['titulo'] ?? ''));
    if ($titulo === '') {
        if ($exigirCamposCompletos) {
            return ['ok' => false, 'error' => 'El ejercicio debe incluir un título.'];
        }
        $titulo = 'Ejercicio de práctica formativa';
    }
    $titulo = mb_substr($titulo, 0, 255, 'UTF-8');

    $curso = trim((string) ($entrada['curso_nivel'] ?? '5° Básico'));
    if (!in_array($curso, $catalogo['cursos'], true)) {
        $curso = '5° Básico';
    }

    $eje = trim((string) ($entrada['eje_tematico'] ?? 'Números y Operaciones'));
    if (!in_array($eje, $catalogo['ejes'], true)) {
        $eje = 'Números y Operaciones';
    }

    $dificultad = trim((string) ($entrada['dificultad'] ?? 'Media'));
    if (!in_array($dificultad, $catalogo['dificultades'], true)) {
        $dificultad = 'Media';
    }

    $tipoRespuesta = trim((string) ($entrada['tipo_respuesta'] ?? 'opcion_multiple'));
    if (!in_array($tipoRespuesta, ['opcion_multiple', 'numerica'], true)) {
        $tipoRespuesta = 'opcion_multiple';
    }

    $enunciado = trim((string) ($entrada['enunciado'] ?? ''));
    if ($enunciado === '') {
        return ['ok' => false, 'error' => 'El ejercicio generado no incluye enunciado.'];
    }

    $alternativas = null;
    $respuestaCorrecta = trim((string) ($entrada['respuesta_correcta'] ?? ''));

    if ($tipoRespuesta === 'opcion_multiple') {
        $letras = ['A', 'B', 'C', 'D'];
        $rawAlts = is_array($entrada['alternativas'] ?? null) ? $entrada['alternativas'] : [];
        $normalizadas = [];
        $letraCorrecta = '';

        foreach ($letras as $idx => $letra) {
            $item = is_array($rawAlts[$idx] ?? null) ? $rawAlts[$idx] : [];
            $textoAlt = trim((string) ($item['texto'] ?? ''));
            $esCorrecta = !empty($item['es_correcta']) || strtoupper($respuestaCorrecta) === $letra;

            if ($esCorrecta && $letraCorrecta === '') {
                $letraCorrecta = $letra;
            }

            $normalizadas[] = [
                'letra' => $letra,
                'texto' => $textoAlt !== '' ? $textoAlt : "Opción {$letra}",
                'es_correcta' => false,
            ];
        }

        if ($letraCorrecta === '') {
            $letraCorrecta = 'A';
        }

        foreach ($normalizadas as &$altRef) {
            if ($altRef['letra'] === $letraCorrecta) {
                $altRef['es_correcta'] = true;
            }
        }
        unset($altRef);

        $alternativas = $normalizadas;
        $respuestaCorrecta = $letraCorrecta;
    } else {
        if ($respuestaCorrecta === '') {
            return ['ok' => false, 'error' => 'El ejercicio numérico no incluye respuesta correcta.'];
        }
    }

    $rawPistas = is_array($entrada['pistas'] ?? null) ? $entrada['pistas'] : [];
    $pista1 = trim((string) ($rawPistas[0] ?? ''));
    $pista2 = trim((string) ($rawPistas[1] ?? ''));

    if ($pista1 === '') {
        $pista1 = 'Identifica primero los datos del problema y qué operación o estrategia se relaciona con el eje temático.';
    }
    if ($pista2 === '') {
        $pista2 = 'Revisa el cálculo paso a paso evitando invertir el orden de los términos o unidades.';
    }

    $solucion = trim((string) ($entrada['solucion_paso_a_paso'] ?? ''));
    if ($solucion === '') {
        $solucion = "1. Analizamos los datos entregados en el enunciado.\n2. Aplicamos el procedimiento correspondiente a {$eje} en {$curso}.\n3. Verificamos la respuesta correcta: {$respuestaCorrecta}.";
    }

    return [
        'ok' => true,
        'ejercicio' => [
            'id' => 0,
            'titulo' => $titulo,
            'curso_nivel' => $curso,
            'eje_tematico' => $eje,
            'dificultad' => $dificultad,
            'tipo_respuesta' => $tipoRespuesta,
            'enunciado' => $enunciado,
            'alternativas' => $alternativas,
            'respuesta_correcta' => $respuestaCorrecta,
            'pistas' => [$pista1, $pista2],
            'solucion_paso_a_paso' => $solucion,
            'estado' => 'borrador',
            'creado_con_ia' => 1,
        ],
    ];
}

/**
 * Obtiene un ejercicio del banco perteneciente al docente autenticado.
 *
 * @return array<string, mixed>|null
 */
function obtener_ejercicio_docente(PDO $pdo, int $ejercicioId, int $profesorId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM banco_preguntas WHERE id = :id AND profesor_id = :profesor_id LIMIT 1'
    );
    $stmt->execute([
        'id' => $ejercicioId,
        'profesor_id' => $profesorId,
    ]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        return null;
    }

    $alternativas = null;
    if (!empty($fila['alternativas_json'])) {
        $decodedAlts = json_decode((string) $fila['alternativas_json'], true);
        if (is_array($decodedAlts)) {
            $alternativas = $decodedAlts;
        }
    }

    $pistas = ['', ''];
    if (!empty($fila['pistas_json'])) {
        $decodedPistas = json_decode((string) $fila['pistas_json'], true);
        if (is_array($decodedPistas)) {
            $pistas = [
                (string) ($decodedPistas[0] ?? ''),
                (string) ($decodedPistas[1] ?? ''),
            ];
        }
    }

    $fila['id'] = (int) $fila['id'];
    $fila['profesor_id'] = (int) $fila['profesor_id'];
    $fila['creado_con_ia'] = (int) $fila['creado_con_ia'];
    $fila['alternativas'] = $alternativas;
    $fila['pistas'] = $pistas;

    return $fila;
}
