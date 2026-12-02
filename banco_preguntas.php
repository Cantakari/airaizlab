<?php
/**
 * Vista Docente: Banco de Preguntas de RaízLab.
 * Permite buscar, filtrar, probar con KaTeX, editar, duplicar, reutilizar/asignar,
 * cambiar estado (borrador/publicado) y eliminar ejercicios.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth_docente.php';
require_once __DIR__ . '/includes/validacion_ejercicio.php';

$docente = requerir_docente_pagina();
$paginaActiva = 'banco';
$cursoAsignado = $docente['curso_asignado'];

$catalogo = obtener_catalogo_curricular();
$cursos = $catalogo['cursos'];
$ejes = $catalogo['ejes'];
$ejesCurriculares = array_slice($ejes, 0, 5);
$dificultades = $catalogo['dificultades'];

$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
$filtroCurso = $cursoAsignado;
$filtroEje = trim((string) ($_GET['eje'] ?? ''));
$filtroDificultad = trim((string) ($_GET['dificultad'] ?? ''));
$busqueda = trim((string) ($_GET['q'] ?? ''));

$preguntas = [];
$conteoPorEje = array_fill_keys($ejesCurriculares, 0);
$totalPreguntas = 0;
$errorBd = '';

try {
    $pdo = obtener_conexion_pdo();

    $stmtEjes = $pdo->prepare(
        'SELECT eje_tematico, COUNT(*) AS total
         FROM banco_preguntas
         WHERE profesor_id = :profesor_id
           AND curso_nivel = :curso_nivel
         GROUP BY eje_tematico'
    );
    $stmtEjes->execute([
        ':profesor_id' => $docente['id'],
        ':curso_nivel' => $cursoAsignado,
    ]);
    foreach ($stmtEjes->fetchAll(PDO::FETCH_ASSOC) as $filaEje) {
        $nombreEje = (string) $filaEje['eje_tematico'];
        $cantidadEje = (int) $filaEje['total'];
        $totalPreguntas += $cantidadEje;
        if (array_key_exists($nombreEje, $conteoPorEje)) {
            $conteoPorEje[$nombreEje] = $cantidadEje;
        }
    }

    $sql = 'SELECT bp.id, bp.titulo, bp.curso_nivel, bp.eje_tematico, bp.dificultad,
                   bp.tipo_respuesta, bp.enunciado, bp.alternativas_json,
                   bp.respuesta_correcta, bp.pistas_json, bp.solucion_paso_a_paso,
                   bp.estado, bp.creado_con_ia, bp.fecha_creacion,
                   COUNT(ae.id) AS total_asignaciones
            FROM banco_preguntas bp
            LEFT JOIN asignaciones_ejercicios ae
              ON ae.ejercicio_id = bp.id AND ae.profesor_id = bp.profesor_id
            WHERE bp.profesor_id = :profesor_id
              AND bp.curso_nivel = :curso';

    $params = [
        ':profesor_id' => $docente['id'],
        ':curso' => $cursoAsignado,
    ];

    if (in_array($filtroEstado, ['borrador', 'publicado'], true)) {
        $sql .= ' AND bp.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    if ($filtroEje !== '') {
        $sql .= ' AND bp.eje_tematico = :eje';
        $params[':eje'] = $filtroEje;
    }

    if (in_array($filtroDificultad, $dificultades, true)) {
        $sql .= ' AND bp.dificultad = :dificultad';
        $params[':dificultad'] = $filtroDificultad;
    }

    if ($busqueda !== '') {
        $sql .= ' AND (bp.titulo LIKE :busqueda_titulo OR bp.enunciado LIKE :busqueda_enunciado)';
        $patron = '%' . $busqueda . '%';
        $params[':busqueda_titulo'] = $patron;
        $params[':busqueda_enunciado'] = $patron;
    }

    $sql .= ' GROUP BY bp.id ORDER BY bp.fecha_creacion DESC, bp.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $preguntas = $stmt->fetchAll();
} catch (Throwable $ex) {
    $errorBd = 'No se pudo consultar el Banco de Preguntas. Verifica la conexión a MySQL.';
}

$hayFiltros = ($filtroEstado !== '' || $filtroEje !== '' || $filtroDificultad !== '' || $busqueda !== '');
$preguntasExport = array_map(static function (array $p): array {
    $alts = json_decode((string) ($p['alternativas_json'] ?? '[]'), true);
    $pistas = json_decode((string) ($p['pistas_json'] ?? '[]'), true);
    return [
        'id' => (int) $p['id'],
        'titulo' => (string) $p['titulo'],
        'curso_nivel' => (string) $p['curso_nivel'],
        'eje_tematico' => (string) $p['eje_tematico'],
        'dificultad' => (string) $p['dificultad'],
        'tipo_respuesta' => (string) $p['tipo_respuesta'],
        'enunciado' => (string) $p['enunciado'],
        'alternativas' => is_array($alts) ? $alts : [],
        'respuesta_correcta' => (string) ($p['respuesta_correcta'] ?? ''),
        'pistas' => is_array($pistas) ? $pistas : [],
        'solucion_paso_a_paso' => (string) ($p['solucion_paso_a_paso'] ?? ''),
        'estado' => (string) $p['estado'],
        'creado_con_ia' => (int) $p['creado_con_ia'],
    ];
}, $preguntas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Banco de Preguntas — RaízLab Docentes</title>
  <link rel="stylesheet" href="assets/css/raizlab.css">
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css"
    crossorigin="anonymous"
  >
</head>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="rl-container">
    <section class="rl-card" aria-label="Resumen de ejes formativos">
      <span class="rl-tag-curriculo">✓ Currículum Mineduc · <?= e($cursoAsignado) ?> Completo (5 Ejes)</span>

      <h2 style="margin: 14px 0 6px; font-size: 1.55rem;">
        Banco de Preguntas con Retroalimentación Formativa
      </h2>
      <p style="margin: 0 0 18px; color: var(--texto-secundario);">
        Cada ítem incluye <strong>Pista progresiva</strong>, <strong>Análisis del error frecuente</strong> y <strong>Variante de reintento inmediato</strong>.
      </p>

      <div style="display: flex; gap: 12px; flex-wrap: wrap;">
        <a href="crear_ejercicio_ia.php" class="rl-btn rl-btn-primary">
          + Crear Nuevo con IA
        </a>
        <?php if ($filtroEje !== ''): ?>
          <a href="banco_preguntas.php" class="rl-btn rl-btn-secondary">
            Ver todos los ejes
          </a>
        <?php endif; ?>
      </div>

      <div class="rl-ejes-grid" id="grid-ejes-5basico">
        <?php foreach ($ejesCurriculares as $ejeNombre): ?>
          <button
            type="button"
            class="rl-eje-card <?= $filtroEje === $ejeNombre ? 'is-selected' : '' ?>"
            data-eje="<?= e($ejeNombre) ?>"
          >
            <span><?= e($ejeNombre) ?></span>
            <span class="rl-eje-count"><?= (int) ($conteoPorEje[$ejeNombre] ?? 0) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </section>

    <div id="rl-bank-alert" class="rl-alert rl-hidden" role="status"></div>

    <!-- Barra de búsqueda y filtros -->
    <section class="rl-card" style="margin-bottom: 18px;" aria-label="Filtros del Banco de Preguntas">
      <form method="GET" action="banco_preguntas.php" class="rl-filter-grid">
        <div class="rl-field" style="margin-bottom: 0;">
          <label class="rl-label" for="filtro-q">Buscar por palabra clave</label>
          <input
            type="search"
            id="filtro-q"
            name="q"
            class="rl-input"
            value="<?= e($busqueda) ?>"
            placeholder="Título, enunciado, raíz, ecuación..."
          >
        </div>

        <div class="rl-field" style="margin-bottom: 0;">
          <label class="rl-label" for="filtro-curso">Curso / Nivel</label>
          <select id="filtro-curso" name="curso" class="rl-select">
            <?php foreach ($cursos as $curso): ?>
              <option value="<?= e($curso) ?>" <?= $cursoAsignado === $curso ? 'selected' : '' ?>>
                <?= e($curso) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field" style="margin-bottom: 0;">
          <label class="rl-label" for="filtro-eje">Eje temático</label>
          <select id="filtro-eje" name="eje" class="rl-select">
            <option value="">Todos los ejes</option>
            <?php foreach ($ejes as $eje): ?>
              <option value="<?= e($eje) ?>" <?= $filtroEje === $eje ? 'selected' : '' ?>>
                <?= e($eje) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field" style="margin-bottom: 0;">
          <label class="rl-label" for="filtro-dificultad">Dificultad</label>
          <select id="filtro-dificultad" name="dificultad" class="rl-select">
            <option value="">Todas</option>
            <?php foreach ($dificultades as $dif): ?>
              <option value="<?= e($dif) ?>" <?= $filtroDificultad === $dif ? 'selected' : '' ?>>
                <?= e($dif) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field" style="margin-bottom: 0;">
          <label class="rl-label" for="filtro-estado">Estado</label>
          <select id="filtro-estado" name="estado" class="rl-select">
            <option value="">Todos</option>
            <option value="publicado" <?= $filtroEstado === 'publicado' ? 'selected' : '' ?>>Publicados</option>
            <option value="borrador" <?= $filtroEstado === 'borrador' ? 'selected' : '' ?>>Borradores</option>
          </select>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
          <button type="submit" class="rl-btn rl-btn-primary">Filtrar</button>
          <?php if ($hayFiltros): ?>
            <a href="banco_preguntas.php" class="rl-btn rl-btn-secondary">Limpiar</a>
          <?php endif; ?>
        </div>
      </form>

      <div style="margin-top: 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
        <span class="rl-label-hint" id="bank-count-label">
          Mostrando <strong><?= count($preguntas) ?></strong> ejercicio(s)
        </span>
      </div>
    </section>

    <?php if ($errorBd !== ''): ?>
      <div class="rl-alert rl-alert-error"><?= e($errorBd) ?></div>
    <?php elseif (empty($preguntas)): ?>
      <section class="rl-card" style="text-align: center; padding: 40px 24px;">
        <h2 class="rl-card-title" style="margin-bottom: 8px;">
          <?= $hayFiltros ? 'No se encontraron ejercicios con esos filtros' : 'Aún no hay ejercicios guardados' ?>
        </h2>
        <p class="rl-page-subtitle" style="margin-bottom: 18px;">
          <?= $hayFiltros
            ? 'Prueba limpiando los filtros o usando otra palabra clave.'
            : 'Genera tu primer ejercicio matemático con Google Gemini y guárdalo aquí.' ?>
        </p>
        <?php if ($hayFiltros): ?>
          <a href="banco_preguntas.php" class="rl-btn rl-btn-secondary">Ver todos</a>
        <?php else: ?>
          <a href="crear_ejercicio_ia.php" class="rl-btn rl-btn-gold">Ir al Generador con IA</a>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <div class="rl-bank-grid" id="bank-list">
        <?php foreach ($preguntas as $p): ?>
          <?php
            $ejId = (int) $p['id'];
            $esPublicado = $p['estado'] === 'publicado';
            $totalAsig = (int) $p['total_asignaciones'];
          ?>
          <article
            class="rl-card rl-bank-item"
            data-id="<?= $ejId ?>"
            data-estado="<?= e($p['estado']) ?>"
            data-pregunta-eje="<?= e($p['eje_tematico']) ?>"
          >
            <div style="flex: 1 1 520px; min-width: 0;">
              <div class="rl-badges" style="margin-bottom: 8px;">
                <span class="rl-badge js-estado-badge <?= $esPublicado ? 'rl-badge-exito' : 'rl-badge-dorado' ?>">
                  <?= $esPublicado ? 'Publicado' : 'Borrador' ?>
                </span>
                <span class="rl-badge rl-badge-burdeo"><?= e($p['curso_nivel']) ?></span>
                <span class="rl-badge rl-badge-info"><?= e($p['eje_tematico']) ?></span>
                <span class="rl-badge rl-badge-muted"><?= e($p['dificultad']) ?></span>
                <span class="rl-badge rl-badge-muted">
                  <?= $p['tipo_respuesta'] === 'numerica' ? 'Numérica' : 'Opción múltiple' ?>
                </span>
                <?php if ((int) $p['creado_con_ia'] === 1): ?>
                  <span class="rl-badge rl-badge-dorado">Creado con IA</span>
                <?php endif; ?>
                <span class="rl-badge rl-badge-muted js-asig-badge">
                  Reutilizado: <?= $totalAsig ?>
                </span>
              </div>

              <h2 style="margin: 0 0 6px; font-size: 1.08rem;">
                #<?= $ejId ?> · <?= e($p['titulo']) ?>
              </h2>

              <div class="rl-katex-render" style="color: var(--rl-tinta); font-size: 0.95rem;">
                <?= e($p['enunciado']) ?>
              </div>
            </div>

            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 6px;">
              <span class="rl-label-hint"><?= e((string) $p['fecha_creacion']) ?></span>
              <div class="rl-bank-actions">
                <button
                  type="button"
                  class="rl-btn rl-btn-primary rl-btn-sm js-btn-detalle"
                  data-id="<?= $ejId ?>"
                >
                  Probar / Ver detalle
                </button>
                <a
                  href="crear_ejercicio_ia.php?id=<?= $ejId ?>"
                  class="rl-btn rl-btn-secondary rl-btn-sm"
                >
                  Editar
                </a>
                <a
                  href="crear_ejercicio_ia.php?duplicar=<?= $ejId ?>"
                  class="rl-btn rl-btn-secondary rl-btn-sm"
                >
                  Duplicar
                </a>
                <button
                  type="button"
                  class="rl-btn rl-btn-gold rl-btn-sm js-btn-asignar"
                  data-id="<?= $ejId ?>"
                  data-titulo="<?= e($p['titulo']) ?>"
                  data-curso="<?= e($p['curso_nivel']) ?>"
                >
                  Reutilizar / Asignar
                </button>
                <button
                  type="button"
                  class="rl-btn rl-btn-secondary rl-btn-sm js-btn-estado"
                  data-id="<?= $ejId ?>"
                >
                  <?= $esPublicado ? 'Pasar a borrador' : 'Publicar' ?>
                </button>
                <button
                  type="button"
                  class="rl-btn rl-btn-danger rl-btn-sm js-btn-eliminar"
                  data-id="<?= $ejId ?>"
                  data-titulo="<?= e($p['titulo']) ?>"
                >
                  Eliminar
                </button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section id="chatbot-pedagogico" class="rl-card" style="margin-top: 24px;" aria-label="Chatbot Pedagógico">
      <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
        <div>
          <h2 style="margin: 0 0 4px; font-size: 1.2rem;">Chatbot Pedagógico (Apoyo Formativo)</h2>
          <p style="margin: 0; color: var(--texto-secundario);">
            Guía al estudiante con pistas graduadas, analiza errores frecuentes en 5.° básico y propone variantes de práctica sin entregar la respuesta de inmediato.
          </p>
        </div>
        <a href="crear_ejercicio_ia.php" class="rl-btn rl-btn-gold">
          Probar en Generador IA
        </a>
      </div>

      <form id="form-chatbot" class="rl-prompt-row" style="margin-top: 16px; margin-bottom: 12px;">
        <div class="rl-form-grid">
          <div class="rl-field" style="margin-bottom: 0;">
            <label class="rl-label" for="chat-curso">Nivel</label>
            <select id="chat-curso" class="rl-select">
              <?php foreach ($cursos as $curso): ?>
                <option value="<?= e($curso) ?>" <?= $curso === '5° Básico' ? 'selected' : '' ?>>
                  <?= e($curso) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="rl-field" style="margin-bottom: 0; grid-column: span 2;">
            <label class="rl-label" for="chat-mensaje">Consulta pedagógica rápida</label>
            <input
              type="text"
              id="chat-mensaje"
              class="rl-input"
              placeholder="Ej: ¿Qué errores frecuentes cometen en 5.° básico con fracciones equivalentes?"
            >
          </div>
        </div>
        <button type="submit" id="chat-btn-enviar" class="rl-btn rl-btn-primary">
          Consultar a la IA
        </button>
      </form>

      <div class="rl-chips">
        <button type="button" class="rl-chip js-chat-chip" data-msg="Dame 3 distractores típicos para ecuaciones o patrones en 5.° básico y cómo retroalimentarlos sin castigar el error.">
          Distractores frecuentes
        </button>
        <button type="button" class="rl-chip js-chat-chip" data-msg="Sugiere una secuencia de pistas graduadas para resolver problemas de área y perímetro en 5.° básico.">
          Pistas graduadas (Medición)
        </button>
      </div>

      <div id="chat-respuesta" class="rl-solution-card rl-hidden" style="white-space: pre-line;"></div>
    </section>

    <section id="exportar-xampp" class="rl-card" aria-label="Exportar para XAMPP">
      <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
        <div>
          <h2 style="margin: 0 0 4px; font-size: 1.2rem;">Exportar para XAMPP (SQL / JSON)</h2>
          <p style="margin: 0; color: var(--texto-secundario);">
            Descarga los ejercicios del banco (o del eje seleccionado) en formato <code>.sql</code> para phpMyAdmin o <code>.json</code> para integraciones locales.
          </p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
          <button type="button" id="btn-exportar-sql" class="rl-btn rl-btn-primary">
            Descargar .SQL
          </button>
          <button type="button" id="btn-exportar-json" class="rl-btn rl-btn-gold">
            Descargar .JSON
          </button>
        </div>
      </div>
    </section>
  </main>

  <!-- Modal: Probar / Ver detalle -->
  <div id="modal-detalle" class="rl-modal-backdrop rl-hidden" role="dialog" aria-modal="true" aria-labelledby="modal-det-titulo">
    <div class="rl-modal">
      <div class="rl-modal-header">
        <div>
          <div class="rl-badges" id="modal-det-badges"></div>
          <h2 id="modal-det-titulo" style="margin: 8px 0 0; font-size: 1.2rem;">Detalle del ejercicio</h2>
        </div>
        <button type="button" class="rl-modal-close" id="modal-det-cerrar" aria-label="Cerrar modal">×</button>
      </div>

      <div id="modal-det-loading" class="rl-label-hint">Cargando ejercicio...</div>

      <div id="modal-det-body" class="rl-hidden">
        <div class="rl-student-box">
          <div id="modal-det-enunciado" class="rl-statement" style="margin-top: 0;"></div>

          <div id="modal-det-opciones" class="rl-preview-options"></div>

          <div id="modal-det-numerica-box" class="rl-field rl-hidden" style="margin-bottom: 14px;">
            <label class="rl-label" for="modal-det-input-num">Tu respuesta numérica:</label>
            <input type="text" id="modal-det-input-num" class="rl-input" placeholder="Escribe el número...">
          </div>

          <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <button type="button" id="modal-det-comprobar" class="rl-btn rl-btn-primary">Comprobar respuesta</button>
            <button type="button" id="modal-det-pista" class="rl-btn rl-btn-gold rl-btn-sm">
              Pedir pista (<span id="modal-det-pistas-restantes">2</span>)
            </button>
            <button type="button" id="modal-det-ver-solucion" class="rl-btn rl-btn-secondary rl-btn-sm">Ver solución</button>
            <button type="button" id="modal-det-copiar" class="rl-btn rl-btn-secondary rl-btn-sm">Copiar LaTeX</button>
          </div>

          <div id="modal-det-feedback" class="rl-feedback rl-hidden"></div>
          <div id="modal-det-pistas"></div>
          <div id="modal-det-solucion" class="rl-solution-card rl-hidden"></div>
        </div>

        <div id="modal-det-asignaciones-wrap" style="margin-top: 16px;">
          <h3 style="margin: 0 0 8px; font-size: 0.96rem;">Reutilización / Asignaciones registradas</h3>
          <div id="modal-det-asignaciones" class="rl-assign-list"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Reutilizar / Asignar ejercicio -->
  <div id="modal-asignar" class="rl-modal-backdrop rl-hidden" role="dialog" aria-modal="true" aria-labelledby="modal-asig-titulo">
    <div class="rl-modal rl-modal-sm">
      <div class="rl-modal-header">
        <div>
          <span class="rl-badge rl-badge-dorado">Reutilizar ejercicio</span>
          <h2 id="modal-asig-titulo" style="margin: 6px 0 0; font-size: 1.12rem;">Asignar a actividad</h2>
        </div>
        <button type="button" class="rl-modal-close" id="modal-asig-cerrar" aria-label="Cerrar modal">×</button>
      </div>

      <form id="form-asignar">
        <input type="hidden" id="asig-ejercicio-id" value="0">

        <p id="asig-ejercicio-nombre" class="rl-page-subtitle" style="margin-bottom: 14px;"></p>

        <div class="rl-field">
          <label class="rl-label" for="asig-tipo">Tipo de recurso</label>
          <select id="asig-tipo" class="rl-select">
            <option value="guia_practica">Guía de práctica</option>
            <option value="evaluacion">Evaluación formativa / sumativa</option>
            <option value="ticket_salida">Ticket de salida</option>
          </select>
        </div>

        <div class="rl-field">
          <label class="rl-label" for="asig-curso">Curso destino</label>
          <select id="asig-curso" class="rl-select">
            <?php foreach ($cursos as $curso): ?>
              <option value="<?= e($curso) ?>"><?= e($curso) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field">
          <label class="rl-label" for="asig-nombre">Nombre de la guía o evaluación</label>
          <input
            type="text"
            id="asig-nombre"
            class="rl-input"
            placeholder="Ej: Guía N°3 — Raíces cuadradas"
            required
          >
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
          <button type="button" id="modal-asig-cancelar" class="rl-btn rl-btn-secondary">Cancelar</button>
          <button type="submit" id="asig-btn-guardar" class="rl-btn rl-btn-primary">Confirmar asignación</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    window.RAIZLAB_PREGUNTAS = <?= json_encode($preguntasExport, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js" crossorigin="anonymous"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js" crossorigin="anonymous"></script>
  <script defer src="assets/js/katex_utils.js"></script>
  <script defer src="assets/js/banco_preguntas.js"></script>
</body>
</html>
