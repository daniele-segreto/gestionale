<?php
/**
 * data/export.php
 * Esporta i dati filtrati in CSV (RFC 4180).
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

$db      = getDB();
$userId  = currentUserId();
$isAdmin = currentUserRole() === 'admin';

// Stessi filtri di list.php
$q     = trim($_GET['q']     ?? '');
$stato = trim($_GET['stato'] ?? '');
$cat   = (int)($_GET['cat']  ?? 0);
$prio  = (int)($_GET['prio'] ?? 0);

$where  = ['1=1'];
$params = [];
if (!$isAdmin) {
    $where[]        = 'd.utente_id = :uid';
    $params[':uid'] = $userId;
}
if ($q !== '') {
    $where[]      = '(d.titolo LIKE :q OR d.descrizione LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($stato !== '') {
    $where[]         = "d.stato = :stato";
    $params[':stato']= $stato;
}
if ($cat > 0) {
    $where[]        = 'd.categoria_id = :cat';
    $params[':cat'] = $cat;
}
if ($prio > 0) {
    $where[]         = 'd.priorita = :prio';
    $params[':prio'] = $prio;
}

$whereSQL = implode(' AND ', $where);
$sql = "SELECT d.id, d.titolo, d.descrizione, c.nome AS categoria, d.stato,
               CASE d.priorita WHEN 1 THEN 'Alta' WHEN 2 THEN 'Media' ELSE 'Bassa' END AS priorita,
               d.data_creazione, CONCAT(u.nome,' ',u.cognome) AS autore, d.created_at
        FROM dati d
        LEFT JOIN categorie c ON c.id=d.categoria_id
        LEFT JOIN users u ON u.id=d.utente_id
        WHERE $whereSQL
        ORDER BY d.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// ── Output CSV ───────────────────────────────────────────
$filename = 'gestionale_export_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM per Excel (riconoscimento UTF-8)
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');

// Intestazioni
fputcsv($out, ['ID', 'Titolo', 'Descrizione', 'Categoria', 'Stato', 'Priorità', 'Data', 'Autore', 'Creato il'], ';');

foreach ($rows as $r) {
    fputcsv($out, [
        $r['id'],
        $r['titolo'],
        $r['descrizione'] ?? '',
        $r['categoria']   ?? '',
        $r['stato'],
        $r['priorita'],
        $r['data_creazione'],
        $r['autore'],
        $r['created_at'],
    ], ';');
}

fclose($out);
exit;
