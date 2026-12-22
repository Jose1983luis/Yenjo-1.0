
<?php

/**
 * Configuración centralizada de seguridad de sesiones.
 */
function iniciarSesionSegura(): void
{
    // Evitar iniciar una sesión que ya está activa.
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Protección contra identificadores de sesión no inicializados.
    ini_set('session.use_strict_mode', '1');

    // Permitir exclusivamente el uso de cookies para sesiones.
    ini_set('session.use_only_cookies', '1');

    // Detectar si la conexión utiliza HTTPS.
    $esHTTPS = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    // Configurar los parámetros de la cookie de sesión.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $esHTTPS,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Iniciar la sesión con la configuración establecida.
    session_start();
}
