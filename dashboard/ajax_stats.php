<?php
/**
 * dashboard/ajax_stats.php
 * Endpoint AJAX — restituisce statistiche aggiornate in JSON.
 * Chiamato periodicamente dalla dashboard per aggiornare i KPI senza refresh.
 *
 * Risposta:
 * {
 *   "success": true,
 *   "stats": {
 *     "tot_record": 42,
 *     "tot_attivi": 30,
 *     "tot_mese": 5,
 *     "tot_utenti": 3,       (solo admin)
 *     "ultimi": [...]
 *   }
 * }
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db      = getDB();
$userId  = currentUserId();
$isAdmin = currentUserRole() === 'admin';
$param   = $isAdmin ? [] : [':uid' => $userId];
$clausola= $isAdmin ? '' : ' AND d.utente_id = :uid';

try {
    // Totale
    $q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE 1=1 $clausola");
    $q->execute($param);
    $totRecord = (int)$q->fetchColumn();

    // Attivi
    $q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE d.stato='attivo' $clausola");
    $q->execute($param);
    $totAttivi = (int)$q->fetchColumn();

    // Questo mese
    $q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE MONTH(d.data_creazione)=MONTH(NOW()) AND YEAR(d.data_creazione)=YEAR(NOW()) $clausola");
    $q->execute($param);
    $totMese = (int)$q->fetchColumn();

    // Utenti (solo admin)
    $totUtenti = 0;
    if ($isAdmin) {
        $totUtenti = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    // Distribuzione per stato
    $q = $db->prepare("SELECT stato, COUNT(*) as cnt FROM dati d WHERE 1=1 $clausola GROUP BY stato");
    $q->execute($param);
    $perStato = $q->fetchAll(PDO::FETCH_KEY_PAIR);

    // Distribuzione per categoria (top 5)
    $q = $db->prepare(
        "SELECT c.nome, COUNT(d.id) as cnt
         FROM dati d
         LEFT JOIN categorie c ON c.id = d.categoria_id
         WHERE 1=1 $clausola
         GROUP BY d.categoria_id
         ORDER BY cnt DESC
         LIMIT 5"
    );
    $q->execute($param);
    $perCat = $q->fetchAll();

    echo json_encode([
        'success' => true,
        'stats'   => [
            'tot_record'  => $totRecord,
            'tot_attivi'  => $totAttivi,
            'tot_mese'    => $totMese,
            'tot_utenti'  => $totUtenti,
            'per_stato'   => $perStato,
            'per_cat'     => $perCat,
            'aggiornato'  => date('H:i:s'),
        ],
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Errore recupero statistiche.']);
}
