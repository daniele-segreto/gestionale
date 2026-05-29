<?php
/**
 * data/create.php
 * Endpoint AJAX POST — crea un nuovo record.
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito.']);
    exit;
}

// ── Sanitizzazione ────────────────────────────────────────
$titolo      = trim(htmlspecialchars($_POST['titolo']      ?? '', ENT_QUOTES, 'UTF-8'));
$descrizione = trim(htmlspecialchars($_POST['descrizione'] ?? '', ENT_QUOTES, 'UTF-8'));
$catId       = (int)($_POST['categoria_id']   ?? 0) ?: null;
$stato       = in_array($_POST['stato'] ?? '', ['attivo','archiviato','bozza']) ? $_POST['stato'] : 'attivo';
$priorita    = in_array((int)($_POST['priorita'] ?? 2), [1,2,3]) ? (int)$_POST['priorita'] : 2;
$dataCreaz   = $_POST['data_creazione'] ?? date('Y-m-d');
$userId      = currentUserId();

// ── Validazione ───────────────────────────────────────────
if (strlen($titolo) < 2) {
    echo json_encode(['success' => false, 'message' => 'Il titolo deve avere almeno 2 caratteri.']);
    exit;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataCreaz)) {
    echo json_encode(['success' => false, 'message' => 'Formato data non valido.']);
    exit;
}

try {
    $db   = getDB();
    $stmt = $db->prepare(
        'INSERT INTO dati (titolo, descrizione, categoria_id, stato, priorita, data_creazione, utente_id)
         VALUES (:titolo, :desc, :cat, :stato, :prio, :data, :uid)'
    );
    $stmt->execute([
        ':titolo' => $titolo,
        ':desc'   => $descrizione ?: null,
        ':cat'    => $catId,
        ':stato'  => $stato,
        ':prio'   => $priorita,
        ':data'   => $dataCreaz,
        ':uid'    => $userId,
    ]);
    echo json_encode(['success' => true, 'message' => 'Record creato con successo.', 'id' => $db->lastInsertId()]);
} catch (PDOException $e) {
    error_log('Create data error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Errore del server.']);
}
