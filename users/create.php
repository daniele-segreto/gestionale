<?php
/**
 * users/create.php
 * Endpoint AJAX — creazione utente da pannello admin.
 */
require_once __DIR__ . '/../includes/session.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito.']);
    exit;
}

$nome     = trim(htmlspecialchars($_POST['nome']    ?? '', ENT_QUOTES, 'UTF-8'));
$cognome  = trim(htmlspecialchars($_POST['cognome'] ?? '', ENT_QUOTES, 'UTF-8'));
$email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');
$password = $_POST['password'] ?? '';
$ruolo    = in_array($_POST['ruolo'] ?? '', ['admin','user']) ? $_POST['ruolo'] : 'user';

if (strlen($nome) < 2 || strlen($cognome) < 2) {
    echo json_encode(['success' => false, 'message' => 'Nome e cognome troppo corti.']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Email non valida.']); exit;
}
if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password troppo breve (min 8 caratteri).']); exit;
}

try {
    $db = getDB();
    $check = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email già presente.']); exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $ins  = $db->prepare(
        'INSERT INTO users (nome, cognome, email, password, ruolo) VALUES (:n,:c,:e,:p,:r)'
    );
    $ins->execute([':n' => $nome, ':c' => $cognome, ':e' => $email, ':p' => $hash, ':r' => $ruolo]);
    echo json_encode(['success' => true, 'message' => 'Utente creato con successo.']);
} catch (PDOException $ex) {
    echo json_encode(['success' => false, 'message' => 'Errore del server.']);
}
