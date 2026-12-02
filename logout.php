<?php
/**
 * Reinicia la sesión local y regresa al Banco de Preguntas docente.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_docente.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();
header('Location: banco_preguntas.php');
exit;
