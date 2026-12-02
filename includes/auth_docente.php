<?php
/**
 * Acceso directo de docente ya autenticado en RaízLab (sin pantalla de login).
 */

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function responder_json(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!function_exists('e')) {
    function e(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Obtiene el docente activo desde RaízLab o un contexto local por defecto.
 *
 * @return array{id: int, nombre: string, email: string, curso_asignado: string}
 */
function obtener_docente_activo(): array
{
    $cursoSolicitado = isset($_GET['curso']) && trim((string) $_GET['curso']) !== ''
        ? trim((string) $_GET['curso'])
        : (string) ($_SESSION['raizlab_curso_asignado'] ?? '5° Básico');

    $_SESSION['raizlab_curso_asignado'] = $cursoSolicitado;

    return [
        'id' => (int) ($_SESSION['raizlab_profesor_id'] ?? 1),
        'nombre' => (string) ($_SESSION['raizlab_profesor_nombre'] ?? 'Docente RaízLab'),
        'email' => (string) ($_SESSION['raizlab_profesor_email'] ?? 'profesor@raizlab.cl'),
        'curso_asignado' => $cursoSolicitado,
    ];
}

function requerir_docente_pagina(): array
{
    return obtener_docente_activo();
}

function requerir_docente_api(): array
{
    return obtener_docente_activo();
}
