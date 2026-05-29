<?php
/**
 * index.php — Entry point radice del progetto.
 *
 * Redirige automaticamente:
 *  - utenti loggati  → dashboard
 *  - utenti anonimi  → login
 *
 * In questo modo l'URL radice (es. http://localhost/gestionale/)
 * funziona sempre correttamente.
 */

require_once __DIR__ . '/includes/session.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard/index.php');
} else {
    header('Location: ' . APP_URL . '/auth/login.php');
}
exit;
