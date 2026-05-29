<?php
/**
 * auth/logout.php
 * Distrugge la sessione e redirige al login.
 */
require_once __DIR__ . '/../includes/session.php';

if (isLoggedIn()) {
    logAccess(currentUserId(), 'logout');
}

session_unset();
session_destroy();

// Invalida il cookie di sessione
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

header('Location: ' . APP_URL . '/auth/login.php');
exit;
