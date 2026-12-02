<?php
/**
 * Barra superior institucional RaízLab · Docentes (Colegio Antonio Varas · Vicuña).
 */

declare(strict_types=1);

$paginaActiva = $paginaActiva ?? 'banco';
$nombreDocente = $docente['nombre'] ?? 'Docente RaízLab';

if (!isset($totalPreguntas)) {
    $totalPreguntas = 0;
    if (isset($docente['id']) && function_exists('obtener_conexion_pdo')) {
        try {
            $pdoNav = obtener_conexion_pdo();
            $stmtNav = $pdoNav->prepare(
                'SELECT COUNT(*) FROM banco_preguntas WHERE profesor_id = :profesor_id AND curso_nivel = :curso_nivel'
            );
            $stmtNav->execute([
                ':profesor_id' => (int) $docente['id'],
                ':curso_nivel' => (string) ($docente['curso_asignado'] ?? '5° Básico'),
            ]);
            $totalPreguntas = (int) $stmtNav->fetchColumn();
        } catch (Throwable $ex) {
            $totalPreguntas = 0;
        }
    }
}
?>
<header class="rl-header">
  <div class="rl-header-top">
    <div class="rl-brand">
      <div class="rl-logo-badge" aria-hidden="true">ƒ</div>
      <div>
        <h1 class="rl-brand-title">
          <span>RaízLab <span class="acento-dorado">· Docentes</span></span>
          <span class="rl-nivel-pill">5.° A 8.° BÁSICO</span>
        </h1>
        <p class="rl-brand-sub">
          Colegio Antonio Varas · Banco Formativo &amp; Generador IA · <?= e($nombreDocente) ?>
        </p>
      </div>
    </div>

    <div class="rl-header-actions">
      <span class="rl-stat-pill">
        Curso: <strong><?= e($docente['curso_asignado'] ?? '5° Básico') ?></strong>
      </span>
      <span class="rl-stat-pill" id="nav-total-preguntas">
        Banco activo: <strong><?= (int) $totalPreguntas ?></strong> preguntas
      </span>
      <button type="button" id="btn-restaurar-base" class="rl-btn rl-btn-ghost">
        Restaurar Base
      </button>
      <a href="logout.php" class="rl-btn rl-btn-ghost">
        Salir
      </a>
    </div>
  </div>

  <nav class="rl-nav-tabs" aria-label="Navegación principal del módulo docente">
    <a
      href="banco_preguntas.php"
      class="rl-tab <?= $paginaActiva === 'banco' ? 'is-active' : '' ?>"
    >
      Banco de Preguntas
    </a>
    <a
      href="crear_ejercicio_ia.php"
      class="rl-tab <?= $paginaActiva === 'generador' ? 'is-active' : '' ?>"
    >
      Generador con IA
    </a>
    <a
      href="banco_preguntas.php#chatbot-pedagogico"
      class="rl-tab <?= $paginaActiva === 'chatbot' ? 'is-active' : '' ?>"
    >
      Chatbot Pedagógico
    </a>
    <a
      href="banco_preguntas.php#exportar-xampp"
      class="rl-tab <?= $paginaActiva === 'exportar' ? 'is-active' : '' ?>"
    >
      Exportar XAMPP / SQL / JSON
    </a>
  </nav>
</header>
<script defer src="assets/js/navbar.js"></script>
