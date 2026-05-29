<?php
/**
 * users/delete.php
 * Endpoint AJAX POST dedicato — elimina un utente (solo admin).
 * Separato da users/list.php per rispettare il principio di singola responsabilità.
 */
require_once __DIR__ . '/../includes/session.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
requirePost();

$id = intParam('id', 0, 'POST');

if ($id <= 0) {
    jsonResponse(false, 'ID non valido.');
}

// Impedisci auto-eliminazione
if ($id === currentUserId()) {
    jsonResponse(false, 'Non puoi eliminare il tuo stesso account.');
}

try {
    $db   = getDB();
    $stmt = $db->prepare('SELECT id, nome, cognome FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(false, 'Utente non trovato.');
    }

    $db->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $id]);

    jsonResponse(true, "Utente {$user['nome']} {$user['cognome']} eliminato con successo.", ['deleted_id' => $id]);

} catch (PDOException $e) {
    error_log('Delete user error: ' . $e->getMessage());
    jsonResponse(false, 'Errore del server durante l\'eliminazione.');
}
