<?php
/**
 * users/toggle.php
 * Endpoint AJAX POST dedicato — cambia stato attivo/ruolo utente (solo admin).
 * Azioni supportate:
 *   toggle_attivo  → inverte il flag attivo/disabilitato
 *   change_role    → imposta ruolo (admin|user) passato in POST['ruolo']
 */
require_once __DIR__ . '/../includes/session.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
requirePost();

$action = strParam('action', '', 'POST');
$id     = intParam('id', 0, 'POST');

if ($id <= 0) {
    jsonResponse(false, 'ID utente non valido.');
}
if ($id === currentUserId()) {
    jsonResponse(false, 'Non puoi modificare il tuo account da qui.');
}

try {
    $db = getDB();

    // Verifica esistenza
    $stmt = $db->prepare('SELECT id, nome, cognome, ruolo, attivo FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(false, 'Utente non trovato.');
    }

    if ($action === 'toggle_attivo') {
        $newVal = $user['attivo'] ? 0 : 1;
        $db->prepare('UPDATE users SET attivo = :v WHERE id = :id')
           ->execute([':v' => $newVal, ':id' => $id]);
        $label = $newVal ? 'abilitato' : 'disabilitato';
        jsonResponse(true, "Account {$user['nome']} {$user['cognome']} $label.", ['new_value' => $newVal]);

    } elseif ($action === 'change_role') {
        $ruolo = strParam('ruolo', 'user', 'POST');
        if (!in_array($ruolo, ['admin', 'user'])) {
            jsonResponse(false, 'Ruolo non valido.');
        }
        $db->prepare('UPDATE users SET ruolo = :r WHERE id = :id')
           ->execute([':r' => $ruolo, ':id' => $id]);
        jsonResponse(true, "Ruolo di {$user['nome']} cambiato in '$ruolo'.", ['new_role' => $ruolo]);

    } else {
        jsonResponse(false, 'Azione non supportata.');
    }

} catch (PDOException $e) {
    error_log('Toggle user error: ' . $e->getMessage());
    jsonResponse(false, 'Errore del server.');
}
