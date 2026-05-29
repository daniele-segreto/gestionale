<?php
/**
 * config/app.php
 * Configurazione generale applicazione.
 * Includi QUESTO file per avere sia le costanti app che la connessione DB.
 * (database.php viene incluso automaticamente qui sotto.)
 */

// ── Percorsi ──────────────────────────────────────────────
define('ROOT_PATH', dirname(__DIR__));          // /path/to/gestionale
define('CONFIG_PATH', __DIR__);                 // /path/to/gestionale/config
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH',   ROOT_PATH . '/assets');

// ── Timezone ─────────────────────────────────────────────
date_default_timezone_set('Europe/Rome');

// ── Gestione errori ───────────────────────────────────────
// In produzione: error_reporting(0); ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('display_errors', '1');

// ── Carica configurazione database (definisce getDB() e costanti) ──
require_once __DIR__ . '/database.php';

// ── Upload (per future espansioni) ───────────────────────
define('UPLOAD_PATH',     ROOT_PATH . '/assets/images/uploads');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);   // 5 MB
define('UPLOAD_ALLOWED',  ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);

// ── Paginazione (override se necessario) ─────────────────
if (!defined('RECORDS_PER_PAGE')) {
    define('RECORDS_PER_PAGE', 10);
}
