<?php
/**
 * database/seed.php
 * Script di installazione automatica — crea DB, tabelle e dati seed.
 * Eseguire UNA SOLA VOLTA via browser o CLI durante il setup.
 *
 * Accesso browser: http://localhost/gestionale/database/seed.php
 * Accesso CLI:     php database/seed.php
 *
 * IMPORTANTE: eliminare o rinominare questo file dopo l'uso in produzione!
 */

// ── Protezione accesso ────────────────────────────────────
// Blocca l'accesso se non siamo in localhost o CLI
$isCli     = php_sapi_name() === 'cli';
$isLocal   = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', 'localhost']);
if (!$isCli && !$isLocal) {
    http_response_code(403);
    die('Accesso consentito solo in locale.');
}

// ── Configurazione ────────────────────────────────────────
$host    = 'localhost';
$port    = '3306';
$dbName  = 'gestionale_db';
$dbUser  = 'root';
$dbPass  = '';
$charset = 'utf8mb4';

$log = [];

function log_msg(string $msg, string $type = 'ok'): void {
    global $log;
    $log[] = ['type' => $type, 'msg' => $msg];
    if (php_sapi_name() === 'cli') {
        echo ($type === 'ok' ? '✓ ' : ($type === 'error' ? '✗ ' : '  ')) . $msg . "\n";
    }
}

// ── Connessione senza DB (per crearlo) ────────────────────
try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=$charset",
        $dbUser, $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    log_msg('Connessione al server MySQL riuscita.');
} catch (PDOException $e) {
    die('ERRORE connessione MySQL: ' . $e->getMessage());
}

// ── Creazione database ────────────────────────────────────
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");
log_msg("Database '$dbName' pronto.");

// ── Esegui schema SQL ─────────────────────────────────────
$schemaFile = __DIR__ . '/schema.sql';
if (!file_exists($schemaFile)) {
    die('File schema.sql non trovato in ' . __DIR__);
}

$sql = file_get_contents($schemaFile);

// Rimuovi righe CREATE DATABASE e USE (già eseguiti)
$sql = preg_replace('/^CREATE DATABASE[^;]+;/im',  '', $sql);
$sql = preg_replace('/^USE[^;]+;/im',              '', $sql);
$sql = preg_replace('/^--.*$/m',                    '', $sql);

// Esegui statement per statement
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($s) => $s !== ''
);

$tableCount = 0;
foreach ($statements as $stmt) {
    try {
        $pdo->exec($stmt);
        if (stripos($stmt, 'CREATE TABLE') !== false) {
            preg_match('/CREATE TABLE.*?`(\w+)`/i', $stmt, $m);
            log_msg('Tabella ' . ($m[1] ?? '?') . ' creata/verificata.');
            $tableCount++;
        }
    } catch (PDOException $e) {
        // Ignora errori "già esiste"
        if ($e->getCode() !== '42S01') {
            log_msg('Stmt ignorato: ' . substr($stmt, 0, 60) . '…  (' . $e->getMessage() . ')', 'warn');
        }
    }
}

log_msg("Schema applicato ($tableCount tabelle).");

// ── Verifica seed utenti ──────────────────────────────────
$count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
log_msg("Utenti presenti: $count.");

if ($count == 0) {
    log_msg('Nessun utente trovato — seed già incluso nello schema.', 'warn');
} else {
    log_msg('Dati di esempio presenti nel database.');
}

// ── Output HTML (browser) ─────────────────────────────────
if (!$isCli):
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Setup Database — Gestionale Pro</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <style>
    body { background:#0f1117; color:#e4e8f0; font-family:'Segoe UI',sans-serif; padding:2rem; }
    .card { background:#181c27; border:1px solid rgba(255,255,255,.08); border-radius:12px; padding:2rem; max-width:700px; margin:0 auto; }
    h1 { font-size:1.5rem; margin-bottom:1.5rem; }
    .item { display:flex; align-items:center; gap:.6rem; padding:.4rem 0; border-bottom:1px solid rgba(255,255,255,.05); font-size:.9rem; }
    .ok   { color:#38c975; } .warn { color:#f7c44f; } .error { color:#f7574f; }
    .btn-go { display:inline-block; margin-top:1.5rem; padding:.65rem 1.5rem; background:#4f8ef7; color:#fff; border-radius:8px; text-decoration:none; font-weight:600; }
  </style>
</head>
<body>
<div class="card">
  <h1>⚙️ Setup Database — Gestionale Pro</h1>
  <?php foreach ($log as $entry): ?>
  <div class="item">
    <span class="<?= $entry['type'] ?>">
      <?= $entry['type']==='ok' ? '✓' : ($entry['type']==='error' ? '✗' : '⚠') ?>
    </span>
    <span><?= htmlspecialchars($entry['msg']) ?></span>
  </div>
  <?php endforeach; ?>
  <div style="margin-top:1.5rem;padding:1rem;background:rgba(247,196,79,.1);border-radius:8px;font-size:.85rem;color:#f7c44f">
    <strong>⚠ Importante:</strong> elimina o rinomina questo file (<code>database/seed.php</code>) dopo l'installazione!
  </div>
  <a href="../auth/login.php" class="btn-go">→ Vai al Login</a>
</div>
</body>
</html>
<?php
endif;
