<?php
/**
 * Endpoint API: Restaura un conjunto base de ejercicios formativos (5° a 8° Básico)
 * para el docente autenticado sin duplicar títulos existentes.
 * Método: POST
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/auth_docente.php';

$docente = requerir_docente_api();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder_json([
        'success' => false,
        'error' => 'Método no permitido. Se requiere POST.',
    ], 405);
}

$ejerciciosBase = [
    [
        'titulo' => 'Fracciones equivalentes en la huerta escolar',
        'curso_nivel' => '5° Básico',
        'eje_tematico' => 'Números y Operaciones',
        'dificultad' => 'Básica',
        'tipo_respuesta' => 'opcion_multiple',
        'enunciado' => 'En la huerta del colegio, $\frac{3}{4}$ de una parcela tiene lechugas. ¿Cuál de las siguientes fracciones representa exactamente la misma porción de terreno?',
        'alternativas' => [
            ['letra' => 'A', 'texto' => '$\frac{6}{12}$', 'es_correcta' => false],
            ['letra' => 'B', 'texto' => '$\frac{9}{12}$', 'es_correcta' => true],
            ['letra' => 'C', 'texto' => '$\frac{6}{4}$', 'es_correcta' => false],
            ['letra' => 'D', 'texto' => '$\frac{4}{3}$', 'es_correcta' => false],
        ],
        'respuesta_correcta' => 'B',
        'pistas' => [
            'Para obtener una fracción equivalente, amplifica multiplicando el numerador y el denominador por el mismo número natural.',
            'Prueba amplificar $\frac{3}{4}$ multiplicando arriba y abajo por $3$: calcula $3 \times 3$ y $4 \times 3$.',
        ],
        'solucion_paso_a_paso' => "1. Identificamos la fracción original: $\\frac{3}{4}$.\n2. Amplificamos por $3$ numerador y denominador: $\\frac{3 \\times 3}{4 \\times 3} = \\frac{9}{12}$.\n3. Por lo tanto, la alternativa correcta es B ($\\frac{9}{12}$).",
        'estado' => 'publicado',
    ],
    [
        'titulo' => 'Área de un triángulo en el patio techado',
        'curso_nivel' => '6° Básico',
        'eje_tematico' => 'Medición',
        'dificultad' => 'Media',
        'tipo_respuesta' => 'numerica',
        'enunciado' => 'Se quiere pintar un banderín triangular de base $b = 12\text{ cm}$ y altura $h = 9\text{ cm}$. ¿Cuál es el área del triángulo en $\text{cm}^2$?',
        'alternativas' => [],
        'respuesta_correcta' => '54',
        'pistas' => [
            'Recuerda que el área de un triángulo corresponde a la mitad del producto entre su base y su altura.',
            'Plantea la expresión $A = \frac{12 \times 9}{2}$ y resuelve primero la multiplicación.',
        ],
        'solucion_paso_a_paso' => "1. Usamos la fórmula del área del triángulo: $A = \\frac{b \\times h}{2}$.\n2. Sustituimos los datos: $A = \\frac{12 \\times 9}{2} = \\frac{108}{2}$.\n3. Dividimos por $2$ y obtenemos $54\\text{ cm}^2$.",
        'estado' => 'publicado',
    ],
    [
        'titulo' => 'Ecuación lineal con balanza equilibrada',
        'curso_nivel' => '7° Básico',
        'eje_tematico' => 'Patrones y Álgebra',
        'dificultad' => 'Media',
        'tipo_respuesta' => 'opcion_multiple',
        'enunciado' => 'Una balanza equilibrada representa la ecuación $3x + 5 = 26$. ¿Cuál es el valor de $x$ que mantiene el equilibrio?',
        'alternativas' => [
            ['letra' => 'A', 'texto' => '$x = 6$', 'es_correcta' => false],
            ['letra' => 'B', 'texto' => '$x = 7$', 'es_correcta' => true],
            ['letra' => 'C', 'texto' => '$x = 10$', 'es_correcta' => false],
            ['letra' => 'D', 'texto' => '$x = 21$', 'es_correcta' => false],
        ],
        'respuesta_correcta' => 'B',
        'pistas' => [
            'Aplica la operación inversa: resta $5$ en ambos lados de la igualdad para despejar el término con $x$.',
            'Al restar $5$ obtienes $3x = 21$. Ahora divide ambos lados por $3$.',
        ],
        'solucion_paso_a_paso' => "1. Restamos $5$ en ambos lados: $3x + 5 - 5 = 26 - 5 \\Rightarrow 3x = 21$.\n2. Dividimos por $3$: $x = \\frac{21}{3} = 7$.\n3. Comprobamos: $3(7) + 5 = 21 + 5 = 26$. Alternativa correcta: B.",
        'estado' => 'publicado',
    ],
    [
        'titulo' => 'Ángulos complementarios en una escuadra de dibujo',
        'curso_nivel' => '5° Básico',
        'eje_tematico' => 'Geometría',
        'dificultad' => 'Media',
        'tipo_respuesta' => 'numerica',
        'enunciado' => 'Dos ángulos son complementarios (suman $90^\circ$). Si uno de ellos mide $35^\circ$, ¿cuántos grados mide el otro ángulo?',
        'alternativas' => [],
        'respuesta_correcta' => '55',
        'pistas' => [
            'Recuerda que dos ángulos complementarios forman juntos un ángulo recto de $90^\circ$.',
            'Plantea la resta $90 - 35$ para encontrar la medida faltante.',
        ],
        'solucion_paso_a_paso' => "1. Dos ángulos complementarios cumplen $\\alpha + \\beta = 90^\\circ$.\n2. Reemplazamos el ángulo conocido: $35^\\circ + \\beta = 90^\\circ$.\n3. Restamos: $\\beta = 90^\\circ - 35^\\circ = 55^\\circ$.",
        'estado' => 'publicado',
    ],
    [
        'titulo' => 'Probabilidad simple con fichas de colores',
        'curso_nivel' => '8° Básico',
        'eje_tematico' => 'Datos y Probabilidades',
        'dificultad' => 'Básica',
        'tipo_respuesta' => 'opcion_multiple',
        'enunciado' => 'En una bolsa hay $3$ fichas burdeo, $5$ fichas doradas y $2$ fichas blancas. Si se extrae una ficha al azar, ¿cuál es la probabilidad de obtener una ficha dorada?',
        'alternativas' => [
            ['letra' => 'A', 'texto' => '$\frac{1}{5}$', 'es_correcta' => false],
            ['letra' => 'B', 'texto' => '$\frac{3}{10}$', 'es_correcta' => false],
            ['letra' => 'C', 'texto' => '$\frac{1}{2}$', 'es_correcta' => true],
            ['letra' => 'D', 'texto' => '$\frac{5}{8}$', 'es_correcta' => false],
        ],
        'respuesta_correcta' => 'C',
        'pistas' => [
            'Usa la regla de Laplace: divide los casos favorables entre los casos totales.',
            'Suma todas las fichas para hallar el total ($3 + 5 + 2$) y simplifica la fracción $\frac{5}{10}$.',
        ],
        'solucion_paso_a_paso' => "1. Casos totales: $3 + 5 + 2 = 10$ fichas.\n2. Casos favorables (fichas doradas): $5$.\n3. Probabilidad: $P = \\frac{5}{10} = \\frac{1}{2}$. Alternativa correcta: C.",
        'estado' => 'borrador',
    ],
];

try {
    $pdo = obtener_conexion_pdo();
    $stmtExiste = $pdo->prepare(
        'SELECT id FROM banco_preguntas WHERE profesor_id = :profesor_id AND titulo = :titulo LIMIT 1'
    );
    $stmtInsert = $pdo->prepare(
        'INSERT INTO banco_preguntas (
            profesor_id, titulo, curso_nivel, eje_tematico, dificultad, tipo_respuesta,
            enunciado, alternativas_json, respuesta_correcta, pistas_json,
            solucion_paso_a_paso, estado, creado_con_ia
        ) VALUES (
            :profesor_id, :titulo, :curso_nivel, :eje_tematico, :dificultad, :tipo_respuesta,
            :enunciado, :alternativas_json, :respuesta_correcta, :pistas_json,
            :solucion_paso_a_paso, :estado, 0
        )'
    );

    $insertados = 0;
    foreach ($ejerciciosBase as $ej) {
        $stmtExiste->execute([
            ':profesor_id' => $docente['id'],
            ':titulo' => $ej['titulo'],
        ]);
        if ($stmtExiste->fetch()) {
            continue;
        }

        $alternativasJson = $ej['tipo_respuesta'] === 'opcion_multiple'
            ? json_encode($ej['alternativas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        $stmtInsert->execute([
            ':profesor_id' => $docente['id'],
            ':titulo' => $ej['titulo'],
            ':curso_nivel' => $ej['curso_nivel'],
            ':eje_tematico' => $ej['eje_tematico'],
            ':dificultad' => $ej['dificultad'],
            ':tipo_respuesta' => $ej['tipo_respuesta'],
            ':enunciado' => $ej['enunciado'],
            ':alternativas_json' => $alternativasJson,
            ':respuesta_correcta' => $ej['respuesta_correcta'],
            ':pistas_json' => json_encode($ej['pistas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':solucion_paso_a_paso' => $ej['solucion_paso_a_paso'],
            ':estado' => $ej['estado'],
        ]);
        $insertados++;
    }

    $stmtTotal = $pdo->prepare('SELECT COUNT(*) FROM banco_preguntas WHERE profesor_id = :profesor_id');
    $stmtTotal->execute([':profesor_id' => $docente['id']]);
    $total = (int) $stmtTotal->fetchColumn();

    responder_json([
        'success' => true,
        'insertados' => $insertados,
        'total' => $total,
        'message' => $insertados > 0
            ? "Se restauraron {$insertados} ejercicio(s) base de 5° a 8° Básico."
            : 'Los ejercicios base ya estaban cargados en tu Banco de Preguntas.',
    ]);
} catch (Throwable $ex) {
    responder_json([
        'success' => false,
        'error' => 'No se pudo restaurar la base de ejercicios: ' . $ex->getMessage(),
    ], 500);
}
