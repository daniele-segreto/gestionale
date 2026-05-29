<?php
/**
 * includes/session.php
 * Avvio sicuro della sessione + funzioni helper autenticazione.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// ── Avvio sessione sicuro ─────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,   // true in produzione HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── Session timeout ──────────────────────────────────────
if (isset($_SESSION['last_activity'])) {
    if ((time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: ' . APP_URL . '/auth/login.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

// ── Helpers ──────────────────────────────────────────────

/** Controlla se l'utente è loggato. */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

/** Richiede login — redirige se non autenticato. */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }
}

/** Richiede ruolo admin. */
function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_ruolo'] !== 'admin') {
        header('Location: ' . APP_URL . '/dashboard/index.php?error=forbidden');
        exit;
    }
}

/** Imposta i dati di sessione dopo login riuscito. */
function setUserSession(array $user): void {
    session_regenerate_id(true);          // previene session fixation
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_nome']   = $user['nome'];
    $_SESSION['user_cognome']= $user['cognome'];
    $_SESSION['user_email']  = $user['email'];
    $_SESSION['user_ruolo']  = $user['ruolo'];
    $_SESSION['last_activity']= time();
}

/** Restituisce l'id utente loggato. */
function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

/** Restituisce il ruolo utente loggato. */
function currentUserRole(): string {
    return $_SESSION['user_ruolo'] ?? '';
}

/** Escape HTML per prevenire XSS. */
function e(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Flash message: imposta. */
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/** Flash message: leggi e cancella. */
function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Log accesso nel database. */
function logAccess(int $userId, string $azione): void {
    try {
        $db   = getDB();
        $stmt = $db->prepare(
            'INSERT INTO sessioni_log (utente_id, ip, user_agent, azione)
             VALUES (:uid, :ip, :ua, :azione)'
        );
        $stmt->execute([
            ':uid'    => $userId,
            ':ip'     => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':ua'     => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
            ':azione' => $azione,
        ]);
    } catch (PDOException) { /* log silenzioso */ }
}
