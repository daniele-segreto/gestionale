<?php
/**
 * config/database.php
 * Configurazione connessione database via PDO.
 * Modifica le costanti in base al tuo ambiente.
 */

// ── Parametri connessione ──────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'gestionale_db');
define('DB_USER',    'root');          // ← modifica in produzione
define('DB_PASS',    '');             // ← modifica in produzione
define('DB_CHARSET', 'utf8mb4');

// ── Parametri applicazione ─────────────────────────────────
define('APP_NAME',    'Gestionale Pro');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/gestionale');  // nessun slash finale
define('APP_DEBUG',   true);   // false in produzione

// ── Sessioni ──────────────────────────────────────────────
define('SESSION_TIMEOUT', 1800);  // 30 minuti in secondi
define('SESSION_NAME',    'GSESSION');

// ── Paginazione ───────────────────────────────────────────
define('RECORDS_PER_PAGE', 10);

/**
 * Restituisce l'istanza PDO (singleton).
 * Lancia eccezione in caso di errore — catturata nei controller.
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // prepared statements reali
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (APP_DEBUG) {
                die('<pre style="color:red">DB Error: ' . htmlspecialchars($e->getMessage()) . '</pre>');
            }
            die('Errore di connessione al database. Contatta l\'amministratore.');
        }
    }

    return $pdo;
}
