<?php
/**
 * Vista Docente: Generador de Ejercicios con IA (Google Gemini) + Editor + Vista Previa KaTeX.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth_docente.php';
require_once __DIR__ . '/includes/validacion_ejercicio.php';

$docente = requerir_docente_pagina();
$paginaActiva = 'generador';
$cursoAsignado = $docente['curso_asignado'] ?? '5° Básico';

$ejercicioInicial = null;
$errorCarga = '';
$modoDuplicar = false;

$idSolicitado = 0;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $idSolicitado = (int) $_GET['id'];
} elseif (isset($_GET['duplicar']) && is_numeric($_GET['duplicar'])) {
    $idSolicitado = (int) $_GET['duplicar'];
    $modoDuplicar = true;
}

if ($idSolicitado > 0) {
    try {
        $pdo = obtener_conexion_pdo();
        $cargado = obtener_ejercicio_docente($pdo, $idSolicitado, $docente['id']);

        if ($cargado !== null) {
            if ($modoDuplicar) {
                $cargado['id'] = 0;
                $cargado['titulo'] = mb_substr($cargado['titulo'] . ' (Copia)', 0, 255, 'UTF-8');
                $cargado['estado'] = 'borrador';
            }
            $ejercicioInicial = $cargado;
        } else {
            $errorCarga = 'No se encontró el ejercicio solicitado o no pertenece a tu cuenta.';
        }
    } catch (Throwable $ex) {
        $errorCarga = 'No se pudo cargar el ejercicio desde la base de datos.';
    }
}

$catalogo = obtener_catalogo_curricular();
$cursos = $catalogo['cursos'];
$ejes = $catalogo['ejes'];
$dificultades = $catalogo['dificultades'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Generador de Ejercicios con IA — RaízLab</title>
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
    <div class="rl-page-head">
      <div>
        <h1 class="rl-page-title">Generador de Ejercicios con IA</h1>
        <p class="rl-page-subtitle">
          Describe el ejercicio en lenguaje natural, ajusta el contenido pedagógico, pruébalo en modo estudiante y guárdalo en el Banco de Preguntas.
        </p>
      </div>
      <a href="banco_preguntas.php" class="rl-btn rl-btn-secondary">Ver Banco de Preguntas</a>
    </div>

    <?php if ($errorCarga !== ''): ?>
      <div class="rl-alert rl-alert-error"><?= e($errorCarga) ?></div>
    <?php endif; ?>

    <div id="rl-alert-global" class="rl-alert rl-hidden" role="status"></div>

    <!-- Barra de generación con IA -->
    <section class="rl-card rl-gen-bar" aria-label="Generación con IA">
      <div class="rl-card-header">
        <h2 class="rl-card-title">1. Solicitud a la IA (Google Gemini)</h2>
        <span class="rl-badge rl-badge-dorado">Enfoque Formativo · LaTeX + Pistas</span>
      </div>

      <div class="rl-form-grid" style="margin-bottom: 14px;">
        <div class="rl-field">
          <label class="rl-label" for="gen-curso">Curso / Nivel</label>
          <select id="gen-curso" class="rl-select">
            <?php foreach ($cursos as $curso): ?>
              <option value="<?= e($curso) ?>" <?= $curso === $cursoAsignado ? 'selected' : '' ?>>
                <?= e($curso) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field">
          <label class="rl-label" for="gen-eje">Eje temático</label>
          <select id="gen-eje" class="rl-select">
            <?php foreach ($ejes as $eje): ?>
              <option value="<?= e($eje) ?>"><?= e($eje) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field">
          <label class="rl-label" for="gen-dificultad">Dificultad</label>
          <select id="gen-dificultad" class="rl-select">
            <?php foreach ($dificultades as $dif): ?>
              <option value="<?= e($dif) ?>" <?= $dif === 'Media' ? 'selected' : '' ?>>
                <?= e($dif) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rl-field">
          <label class="rl-label" for="gen-tipo">Tipo de respuesta</label>
          <select id="gen-tipo" class="rl-select">
            <option value="opcion_multiple">Opción múltiple (A, B, C, D)</option>
            <option value="numerica">Numérica</option>
          </select>
        </div>
      </div>

      <div class="rl-prompt-row">
        <div class="rl-field" style="margin-bottom: 0;">
          <label class="rl-label" for="gen-prompt">
            Prompt pedagógico
            <span class="rl-label-hint">Describe objetivo, contexto o tipo de problema</span>
          </label>
          <textarea
            id="gen-prompt"
            class="rl-textarea"
            rows="2"
            placeholder="Ej: Crea un problema contextualizado sobre estimación de raíces cuadradas no exactas entre dos enteros consecutivos para 8° Básico."
          ></textarea>
        </div>

        <button type="button" id="btn-generar-ia" class="rl-btn rl-btn-primary" style="height: 46px;">
          <span id="gen-spinner" class="rl-spinner rl-hidden" aria-hidden="true"></span>
          <span id="gen-btn-text">Generar con IA</span>
        </button>
      </div>

      <div class="rl-chips" aria-label="Ejemplos rápidos de prompt">
        <button
          type="button"
          class="rl-chip"
          data-prompt="Problema contextualizado de estimación de raíces cuadradas no exactas (como $\sqrt{50}$) ubicándola entre dos enteros consecutivos."
          data-curso="8° Básico"
          data-eje="Números y Operaciones"
          data-dificultad="Media"
          data-tipo="opcion_multiple"
        >
          Raíces cuadradas (8° Básico)
        </button>
        <button
          type="button"
          class="rl-chip"
          data-prompt="Ejercicio de ecuación lineal de primer grado con paréntesis e incógnita en ambos lados, con respuesta numérica entera."
          data-curso="1° Medio"
          data-eje="Patrones y Álgebra"
          data-dificultad="Media"
          data-tipo="numerica"
        >
          Ecuación lineal numérica (1° Medio)
        </button>
        <button
          type="button"
          class="rl-chip"
          data-prompt="Problema aplicado del Teorema de Pitágoras para calcular la altura de una rampa escolar con medidas enteras."
          data-curso="8° Básico"
          data-eje="Geometría"
          data-dificultad="Básica"
          data-tipo="opcion_multiple"
        >
          Pitágoras aplicado (8° Básico)
        </button>
      </div>
    </section>

    <!-- Espacio de trabajo: Editor (izq) + Vista Previa (der) -->
    <div class="rl-workspace">
      <!-- Panel Izquierdo: Editor -->
      <section class="rl-card" aria-label="Editor del ejercicio">
        <div class="rl-card-header">
          <h2 class="rl-card-title">2. Editor del Ejercicio</h2>
          <span id="editor-estado-badge" class="rl-badge rl-badge-muted">Nuevo ejercicio</span>
        </div>

        <input type="hidden" id="edit-id" value="0">
        <input type="hidden" id="edit-creado-ia" value="1">

        <div class="rl-field">
          <label class="rl-label" for="edit-titulo">Título del ejercicio</label>
          <input
            type="text"
            id="edit-titulo"
            class="rl-input"
            placeholder="Ej: Estimación de raíces cuadradas en la recta numérica"
          >
        </div>

        <div class="rl-form-grid" style="margin-bottom: 14px;">
          <div class="rl-field" style="margin-bottom: 0;">
            <label class="rl-label" for="edit-curso">Curso / Nivel</label>
            <select id="edit-curso" class="rl-select">
              <?php foreach ($cursos as $curso): ?>
                <option value="<?= e($curso) ?>" <?= $curso === $cursoAsignado ? 'selected' : '' ?>>
                  <?= e($curso) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="rl-field" style="margin-bottom: 0;">
            <label class="rl-label" for="edit-eje">Eje temático</label>
            <select id="edit-eje" class="rl-select">
              <?php foreach ($ejes as $eje): ?>
                <option value="<?= e($eje) ?>"><?= e($eje) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="rl-field" style="margin-bottom: 0;">
            <label class="rl-label" for="edit-dificultad">Dificultad</label>
            <select id="edit-dificultad" class="rl-select">
              <?php foreach ($dificultades as $dif): ?>
                <option value="<?= e($dif) ?>" <?= $dif === 'Media' ? 'selected' : '' ?>>
                  <?= e($dif) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="rl-field" style="margin-bottom: 0;">
            <label class="rl-label" for="edit-tipo">Tipo de respuesta</label>
            <select id="edit-tipo" class="rl-select">
              <option value="opcion_multiple">Opción múltiple</option>
              <option value="numerica">Numérica</option>
            </select>
          </div>
        </div>

        <div class="rl-field">
          <label class="rl-label" for="edit-enunciado">
            Enunciado
            <span class="rl-label-hint">Usa LaTeX entre $...$ o $$...$$</span>
          </label>
          <textarea
            id="edit-enunciado"
            class="rl-textarea"
            rows="4"
            placeholder="Ej: ¿Entre qué par de números enteros consecutivos se ubica $\sqrt{42}$?"
          ></textarea>
        </div>

        <!-- Bloque Opción Múltiple -->
        <div id="bloque-alternativas" class="rl-field">
          <label class="rl-label">
            Alternativas
            <span class="rl-label-hint">Marca el círculo de la respuesta correcta</span>
          </label>
          <div class="rl-alt-list" id="lista-alternativas">
            <?php foreach (['A', 'B', 'C', 'D'] as $idx => $letra): ?>
              <div class="rl-alt-item <?= $idx === 0 ? 'is-correct' : '' ?>" data-index="<?= $idx ?>">
                <input
                  type="radio"
                  name="alt-correcta"
                  value="<?= $letra ?>"
                  aria-label="Marcar alternativa <?= $letra ?> como correcta"
                  <?= $idx === 0 ? 'checked' : '' ?>
                >
                <span class="rl-alt-letter"><?= $letra ?></span>
                <input
                  type="text"
                  class="rl-input rl-alt-input"
                  data-letra="<?= $letra ?>"
                  placeholder="Texto de la alternativa <?= $letra ?> (admite $LaTeX$)"
                >
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Bloque Numérica -->
        <div id="bloque-numerica" class="rl-field rl-hidden">
          <label class="rl-label" for="edit-respuesta-numerica">
            Respuesta numérica correcta
            <span class="rl-label-hint">Ej: 12 o 3.5</span>
          </label>
          <input
            type="text"
            id="edit-respuesta-numerica"
            class="rl-input"
            placeholder="Ingresa el valor numérico exacto"
          >
        </div>

        <div class="rl-field">
          <div class="rl-field-head">
            <label class="rl-label" for="edit-pista-1">Pista 1 (primer reintento formativo)</label>
            <div class="rl-field-ai-actions" data-campo-group="pista_1">
              <button
                type="button"
                class="rl-micro-btn js-asistir-ia"
                data-campo="pista_1"
                data-accion="sugerir"
              >✨ Sugerir con IA</button>
              <button
                type="button"
                class="rl-micro-btn rl-micro-btn-improve js-asistir-ia"
                data-campo="pista_1"
                data-accion="mejorar"
              >🪄 Mejorar redacción</button>
            </div>
          </div>
          <textarea
            id="edit-pista-1"
            class="rl-textarea"
            rows="2"
            placeholder="Orientación inicial sin revelar la respuesta."
          ></textarea>
        </div>

        <div class="rl-field">
          <div class="rl-field-head">
            <label class="rl-label" for="edit-pista-2">Pista 2 (segundo reintento formativo)</label>
            <div class="rl-field-ai-actions" data-campo-group="pista_2">
              <button
                type="button"
                class="rl-micro-btn js-asistir-ia"
                data-campo="pista_2"
                data-accion="sugerir"
              >✨ Sugerir con IA</button>
              <button
                type="button"
                class="rl-micro-btn rl-micro-btn-improve js-asistir-ia"
                data-campo="pista_2"
                data-accion="mejorar"
              >🪄 Mejorar redacción</button>
            </div>
          </div>
          <textarea
            id="edit-pista-2"
            class="rl-textarea"
            rows="2"
            placeholder="Indicación más específica para encaminar al estudiante."
          ></textarea>
        </div>

        <div class="rl-field">
          <div class="rl-field-head">
            <label class="rl-label" for="edit-solucion">Solución paso a paso</label>
            <div class="rl-field-ai-actions" data-campo-group="solucion">
              <button
                type="button"
                class="rl-micro-btn js-asistir-ia"
                data-campo="solucion"
                data-accion="sugerir"
              >✨ Sugerir con IA</button>
              <button
                type="button"
                class="rl-micro-btn rl-micro-btn-improve js-asistir-ia"
                data-campo="solucion"
                data-accion="mejorar"
              >🪄 Mejorar redacción</button>
            </div>
          </div>
          <textarea
            id="edit-solucion"
            class="rl-textarea"
            rows="4"
            placeholder="Desarrollo matemático completo con pasos claros y LaTeX."
          ></textarea>
        </div>
      </section>

      <!-- Panel Derecho: Vista Previa Modo Estudiante -->
      <aside class="rl-card rl-preview-sticky" aria-label="Vista previa en modo estudiante">
        <div class="rl-card-header">
          <h2 class="rl-card-title">3. Vista Previa · Modo Estudiante</h2>
          <button type="button" id="btn-reiniciar-preview" class="rl-btn rl-btn-secondary rl-btn-sm">
            Reiniciar prueba
          </button>
        </div>

        <div class="rl-student-box">
          <div class="rl-badges">
            <span id="prev-curso" class="rl-badge rl-badge-burdeo"><?= e($cursoAsignado) ?></span>
            <span id="prev-eje" class="rl-badge rl-badge-info">Números y Operaciones</span>
            <span id="prev-dificultad" class="rl-badge rl-badge-dorado">Media</span>
          </div>

          <h3 id="prev-titulo" style="margin: 12px 0 6px; font-size: 1.1rem;">
            Título del ejercicio
          </h3>

          <div id="prev-enunciado" class="rl-statement">
            Aquí aparecerá el enunciado con renderizado matemático KaTeX en vivo.
          </div>

          <!-- Respuesta estudiante: Opción múltiple -->
          <div id="prev-opciones" class="rl-preview-options"></div>

          <!-- Respuesta estudiante: Numérica -->
          <div id="prev-numerica-box" class="rl-field rl-hidden" style="margin-bottom: 14px;">
            <label class="rl-label" for="prev-input-numerico">Tu respuesta numérica:</label>
            <input
              type="text"
              id="prev-input-numerico"
              class="rl-input"
              placeholder="Escribe el número aquí..."
            >
          </div>

          <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <button type="button" id="btn-comprobar-preview" class="rl-btn rl-btn-primary">
              Comprobar respuesta
            </button>
            <button type="button" id="btn-revelar-pista" class="rl-btn rl-btn-gold rl-btn-sm">
              Pedir pista (<span id="prev-pistas-restantes">2</span>)
            </button>
            <button type="button" id="btn-ver-solucion" class="rl-btn rl-btn-secondary rl-btn-sm">
              Ver solución
            </button>
          </div>

          <div id="prev-feedback" class="rl-feedback rl-hidden"></div>
          <div id="prev-pistas-container"></div>
          <div id="prev-solucion-container" class="rl-solution-card rl-hidden"></div>
        </div>

        <!-- Acciones de guardado -->
        <div class="rl-save-bar">
          <span class="rl-label-hint" id="save-status-hint">
            Revisa y prueba el ejercicio antes de publicar.
          </span>
          <div class="rl-save-actions">
            <button type="button" id="btn-guardar-borrador" class="rl-btn rl-btn-secondary">
              Guardar Borrador
            </button>
            <button type="button" id="btn-guardar-banco" class="rl-btn rl-btn-gold">
              Guardar en Banco de Preguntas
            </button>
          </div>
        </div>
      </aside>
    </div>
  </main>

  <script>
    window.RAIZLAB_CURSO_DOCENTE = <?= json_encode($cursoAsignado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    window.RAIZLAB_INITIAL_EXERCISE = <?= json_encode($ejercicioInicial, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js" crossorigin="anonymous"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js" crossorigin="anonymous"></script>
  <script defer src="assets/js/katex_utils.js"></script>
  <script defer src="assets/js/generador_ia.js"></script>
</body>
</html>
