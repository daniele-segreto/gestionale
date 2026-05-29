<?php
/**
 * dashboard/index.php
 * Dashboard principale — KPI, grafico attività, ultimi record.
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

$db       = getDB();
$userId   = currentUserId();
$isAdmin  = currentUserRole() === 'admin';

// ── KPI ─────────────────────────────────────────────────
$clausolaUtente = $isAdmin ? '' : ' AND d.utente_id = :uid';

// Totale record
$q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE 1=1 $clausolaUtente");
$isAdmin ? $q->execute() : $q->execute([':uid' => $userId]);
$totRecord = $q->fetchColumn();

// Record attivi
$q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE d.stato='attivo' $clausolaUtente");
$isAdmin ? $q->execute() : $q->execute([':uid' => $userId]);
$totAttivi = $q->fetchColumn();

// Record questo mese
$q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE MONTH(d.data_creazione)=MONTH(NOW()) AND YEAR(d.data_creazione)=YEAR(NOW()) $clausolaUtente");
$isAdmin ? $q->execute() : $q->execute([':uid' => $userId]);
$totMese = $q->fetchColumn();

// Utenti totali (solo admin)
$totUtenti = 0;
if ($isAdmin) {
    $totUtenti = $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

// ── Ultimi 5 record ──────────────────────────────────────
$sql = "SELECT d.id, d.titolo, d.stato, d.priorita, d.data_creazione,
               c.nome AS categoria, c.colore AS cat_colore,
               CONCAT(u.nome,' ',u.cognome) AS autore
        FROM dati d
        LEFT JOIN categorie c ON c.id = d.categoria_id
        LEFT JOIN users u ON u.id = d.utente_id
        WHERE 1=1 $clausolaUtente
        ORDER BY d.created_at DESC LIMIT 5";
$q = $db->prepare($sql);
$isAdmin ? $q->execute() : $q->execute([':uid' => $userId]);
$ultimiRecord = $q->fetchAll();

// ── Dati grafico (ultimi 6 mesi) ─────────────────────────
$grafico = [];
for ($i = 5; $i >= 0; $i--) {
    $timestamp = strtotime("-$i months");
    $mese      = date('Y-m', $timestamp);
    
    if (class_exists('IntlDateFormatter')) {
        $formatter = new IntlDateFormatter('it_IT', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMM');
        $label = ucfirst($formatter->format($timestamp));
    } else {
        $mesiAbbr = [
            1 => 'Gen', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mag', 6 => 'Giu',
            7 => 'Lug', 8 => 'Ago', 9 => 'Set', 10 => 'Ott', 11 => 'Nov', 12 => 'Dic'
        ];
        $label = $mesiAbbr[(int)date('n', $timestamp)];
    }

    $q = $db->prepare("SELECT COUNT(*) FROM dati d WHERE DATE_FORMAT(d.data_creazione,'%Y-%m')=:m $clausolaUtente");
    $params = [':m' => $mese];
    if (!$isAdmin) $params[':uid'] = $userId;
    $q->execute($params);
    $grafico[] = ['label' => substr($mese, 0, 7), 'short' => $label, 'count' => (int)$q->fetchColumn()];
}
$maxGrafico = max(array_column($grafico, 'count')) ?: 1;

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- APP_URL per JS -->
<script>var APP_URL = '<?= APP_URL ?>';</script>

<!-- ── Page header ─────────────────────────────────────── -->
<div class="gp-page-header">
  <div>
    <h1 class="gp-page-title"><i class="bi bi-grid-1x2-fill"></i> Dashboard</h1>
    <p class="gp-page-subtitle">Panoramica sistema — <?= date('d F Y') ?></p>
  </div>
  <a href="<?= APP_URL ?>/data/list.php" class="btn btn-gp-primary">
    <i class="bi bi-table me-2"></i>Vai ai Dati
  </a>
</div>

<!-- ── KPI Cards ─────────────────────────────────────────── -->
<div class="row g-4 mb-4">

  <div class="col-6 col-md-3">
    <div class="gp-stat-card" style="--card-color:#4f8ef7">
      <div class="stat-icon"><i class="bi bi-database-fill"></i></div>
      <div class="stat-value"><?= $totRecord ?></div>
      <div class="stat-label">Record totali</div>
    </div>
  </div>

  <div class="col-6 col-md-3">
    <div class="gp-stat-card" style="--card-color:#38c975">
      <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
      <div class="stat-value"><?= $totAttivi ?></div>
      <div class="stat-label">Attivi</div>
    </div>
  </div>

  <div class="col-6 col-md-3">
    <div class="gp-stat-card" style="--card-color:#38e0c8">
      <div class="stat-icon"><i class="bi bi-calendar-event-fill"></i></div>
      <div class="stat-value"><?= $totMese ?></div>
      <div class="stat-label">Questo mese</div>
    </div>
  </div>

  <div class="col-6 col-md-3">
    <?php if ($isAdmin): ?>
    <div class="gp-stat-card" style="--card-color:#f7c44f">
      <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
      <div class="stat-value"><?= $totUtenti ?></div>
      <div class="stat-label">Utenti</div>
    </div>
    <?php else: ?>
    <div class="gp-stat-card" style="--card-color:#6f42c1">
      <div class="stat-icon"><i class="bi bi-archive-fill"></i></div>
      <div class="stat-value"><?= ($totRecord - $totAttivi) ?></div>
      <div class="stat-label">Archiviati</div>
    </div>
    <?php endif; ?>
  </div>

</div>

<!-- ── Grafico + Ultimi record ────────────────────────────── -->
<div class="row g-4">

  <!-- Grafico attività -->
  <div class="col-lg-5">
    <div class="gp-card h-100">
      <div class="gp-card-header">
        <h5 class="gp-card-title"><i class="bi bi-bar-chart-fill text-accent"></i> Attività mensile</h5>
        <small class="text-muted-gp">Ultimi 6 mesi</small>
      </div>
      <div class="gp-card-body">
        <!-- Bar chart custom CSS -->
        <div class="gp-chart-bar mb-2">
          <?php foreach ($grafico as $g):
            $h = ($g['count'] / $maxGrafico) * 100;
          ?>
          <div class="bar" style="height:<?= max($h, 4) ?>%"
               title="<?= e($g['label']) ?>: <?= $g['count'] ?> record"></div>
          <?php endforeach; ?>
        </div>
        <div class="d-flex gap-1" style="font-size:.65rem;color:var(--gp-text-dim)">
          <?php foreach ($grafico as $g): ?>
          <div style="flex:1;text-align:center"><?= e($g['short']) ?></div>
          <?php endforeach; ?>
        </div>
        <!-- Legenda numerica -->
        <div class="mt-3 pt-3" style="border-top:1px solid var(--gp-border)">
          <?php foreach ($grafico as $g): ?>
          <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:.8rem">
            <span style="color:var(--gp-text-muted)"><?= e($g['label']) ?></span>
            <span class="mono" style="color:var(--gp-accent)"><?= $g['count'] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Ultimi record -->
  <div class="col-lg-7">
    <div class="gp-card h-100">
      <div class="gp-card-header">
        <h5 class="gp-card-title"><i class="bi bi-clock-history text-accent"></i> Ultimi inserimenti</h5>
        <a href="<?= APP_URL ?>/data/list.php" class="btn-gp-ghost btn">Vedi tutti <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
      <div class="gp-card-body p-0">
        <?php if (empty($ultimiRecord)): ?>
          <div class="gp-empty">
            <i class="bi bi-inbox"></i>
            <h6>Nessun record</h6>
            <p>Inizia inserendo il tuo primo dato.</p>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table gp-table mb-0">
            <thead>
              <tr>
                <th>Titolo</th>
                <th>Categoria</th>
                <th>Stato</th>
                <th>Data</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ultimiRecord as $r): ?>
              <tr>
                <td>
                  <a href="<?= APP_URL ?>/data/list.php" style="color:var(--gp-text);text-decoration:none">
                    <?= e($r['titolo']) ?>
                  </a>
                  <div style="font-size:.72rem;color:var(--gp-text-dim)"><?= e($r['autore']) ?></div>
                </td>
                <td>
                  <?php if ($r['categoria']): ?>
                  <span style="color:<?= e($r['cat_colore']) ?>;font-size:.8rem">
                    <i class="bi bi-tag-fill me-1"></i><?= e($r['categoria']) ?>
                  </span>
                  <?php else: ?>—<?php endif; ?>
                </td>
                <td><span class="gp-badge gp-badge-<?= e($r['stato']) ?>"><?= e($r['stato']) ?></span></td>
                <td><span class="mono" style="font-size:.78rem"><?= e($r['data_creazione']) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
