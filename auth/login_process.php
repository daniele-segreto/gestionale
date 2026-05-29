<?php
/**
 * auth/login_process.php
 * Endpoint AJAX per il login — risponde sempre JSON.
 */
require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');

// Accetta solo POST e XHR
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito.']);
    exit;
}

// ── Sanitizzazione input ─────────────────────────────────
$email    = trim(filter_input(INPUT_POST, 'email',    FILTER_SANITIZE_EMAIL) ?? '');
$password = trim(filter_input(INPUT_POST, 'password', FILTER_DEFAULT)        ?? '');

// ── Validazione base ─────────────────────────────────────
if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email e password sono obbligatori.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Formato email non valido.']);
    exit;
}

// ── Query DB con prepared statement ──────────────────────
try {
    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT id, nome, cognome, email, password, ruolo, attivo
         FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        // Utente non trovato — stesso messaggio generico per sicurezza
        echo json_encode(['success' => false, 'message' => 'Credenziali non valide.']);
        exit;
    }

    if (!$user['attivo']) {
        echo json_encode(['success' => false, 'message' => 'Account disabilitato. Contatta l\'amministratore.']);
        exit;
    }

    if (!password_verify($password, $user['password'])) {
        logAccess($user['id'], 'failed');
        echo json_encode(['success' => false, 'message' => 'Credenziali non valide.']);
        exit;
    }

    // ── Login riuscito ──────────────────────────────────
    setUserSession($user);

    // Aggiorna last_login
    $db->prepare('UPDATE users SET last_login = NOW() WHERE id = :id')
       ->execute([':id' => $user['id']]);

    logAccess($user['id'], 'login');

    echo json_encode([
        'success'  => true,
        'message'  => 'Accesso effettuato.',
        'redirect' => APP_URL . '/dashboard/index.php',
    ]);

} catch (PDOException $e) {
    error_log('Login PDO error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Errore del server. Riprova più tardi.']);
}
