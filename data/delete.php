<?php
/**
 * data/delete.php
 * Endpoint AJAX POST — elimina un record.
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito.']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID non valido.']);
    exit;
}

try {
    $db = getDB();

    // Verifica proprietà
    if (currentUserRole() !== 'admin') {
        $stmt = $db->prepare('SELECT utente_id FROM dati WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row || $row['utente_id'] !== currentUserId()) {
            echo json_encode(['success' => false, 'message' => 'Permesso negato.']);
            exit;
        }
    }

    $stmt = $db->prepare('DELETE FROM dati WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Record eliminato con successo.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Record non trovato.']);
    }
} catch (PDOException $e) {
    error_log('Delete data error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Errore del server.']);
}
