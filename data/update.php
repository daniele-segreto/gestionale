<?php
/**
 * data/update.php
 * Endpoint AJAX POST — aggiorna un record esistente.
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito.']);
    exit;
}

$id          = (int)($_POST['id'] ?? 0);
$titolo      = trim(htmlspecialchars($_POST['titolo']      ?? '', ENT_QUOTES, 'UTF-8'));
$descrizione = trim(htmlspecialchars($_POST['descrizione'] ?? '', ENT_QUOTES, 'UTF-8'));
$catId       = (int)($_POST['categoria_id']   ?? 0) ?: null;
$stato       = in_array($_POST['stato'] ?? '', ['attivo','archiviato','bozza']) ? $_POST['stato'] : 'attivo';
$priorita    = in_array((int)($_POST['priorita'] ?? 2), [1,2,3]) ? (int)$_POST['priorita'] : 2;
$dataCreaz   = $_POST['data_creazione'] ?? date('Y-m-d');

if ($id <= 0 || strlen($titolo) < 2) {
    echo json_encode(['success' => false, 'message' => 'Dati non validi.']);
    exit;
}

try {
    $db = getDB();

    // Verifica proprietà (non-admin può modificare solo i propri)
    if (currentUserRole() !== 'admin') {
        $stmt = $db->prepare('SELECT utente_id FROM dati WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row || $row['utente_id'] !== currentUserId()) {
            echo json_encode(['success' => false, 'message' => 'Permesso negato.']);
            exit;
        }
    }

    $stmt = $db->prepare(
        'UPDATE dati SET titolo=:titolo, descrizione=:desc, categoria_id=:cat,
                         stato=:stato, priorita=:prio, data_creazione=:data
         WHERE id = :id'
    );
    $stmt->execute([
        ':titolo' => $titolo,
        ':desc'   => $descrizione ?: null,
        ':cat'    => $catId,
        ':stato'  => $stato,
        ':prio'   => $priorita,
        ':data'   => $dataCreaz,
        ':id'     => $id,
    ]);
    echo json_encode(['success' => true, 'message' => 'Record aggiornato.']);
} catch (PDOException $e) {
    error_log('Update data error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Errore del server.']);
}
