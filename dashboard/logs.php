<?php
/**
 * dashboard/logs.php
 * Pannello admin — visualizzazione log accessi.
 */
require_once __DIR__ . '/../includes/session.php';
requireAdmin();

$db    = getDB();
$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 25;
$offset= ($page - 1) * $limit;

$total = (int)$db->query('SELECT COUNT(*) FROM sessioni_log')->fetchColumn();
$pages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    'SELECT l.*, CONCAT(u.nome," ",u.cognome) AS utente, u.email
     FROM sessioni_log l
     LEFT JOIN users u ON u.id = l.utente_id
     ORDER BY l.created_at DESC
     LIMIT :lim OFFSET :off'
);
$stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

$pageTitle = 'Log Accessi';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="gp-page-header">
  <div>
    <h1 class="gp-page-title"><i class="bi bi-journal-text"></i> Log Accessi</h1>
    <p class="gp-page-subtitle"><?= $total ?> eventi registrati</p>
  </div>
</div>

<div class="gp-card">
  <div class="gp-card-body p-0">
    <div class="table-responsive gp-table-wrap">
      <table class="table gp-table">
        <thead>
          <tr>
            <th>Data/Ora</th>
            <th>Utente</th>
            <th>Azione</th>
            <th>IP</th>
            <th>User Agent</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($logs)): ?>
          <tr><td colspan="5"><div class="gp-empty"><i class="bi bi-journal-x"></i><h6>Nessun log</h6></div></td></tr>
          <?php else: foreach ($logs as $l):
            $color = ['login'=>'var(--gp-success)','logout'=>'var(--gp-accent)','failed'=>'var(--gp-danger)'][$l['azione']] ?? 'var(--gp-text-muted)';
          ?>
          <tr>
            <td><span class="mono" style="font-size:.8rem"><?= e($l['created_at']) ?></span></td>
            <td>
              <div style="font-weight:500;font-size:.875rem"><?= e($l['utente'] ?? '—') ?></div>
              <div style="font-size:.72rem;color:var(--gp-text-dim)"><?= e($l['email'] ?? '') ?></div>
            </td>
            <td>
              <span class="gp-badge" style="background:<?= $color ?>20;color:<?= $color ?>;border:1px solid <?= $color ?>40">
                <?= e(strtoupper($l['azione'])) ?>
              </span>
            </td>
            <td><span class="mono" style="font-size:.8rem"><?= e($l['ip']) ?></span></td>
            <td style="font-size:.72rem;color:var(--gp-text-dim);max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
              <?= e(substr($l['user_agent'] ?? '', 0, 80)) ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Paginazione -->
  <?php if ($pages > 1): ?>
  <div class="gp-card-body" style="border-top:1px solid var(--gp-border)">
    <nav>
      <ul class="pagination gp-pagination mb-0">
        <li class="page-item <?= $page<=1?'disabled':'' ?>">
          <a class="page-link" href="?page=<?= $page-1 ?>"><i class="bi bi-chevron-left"></i></a>
        </li>
        <?php for ($p=max(1,$page-2); $p<=min($pages,$page+2); $p++): ?>
        <li class="page-item <?= $p===$page?'active':'' ?>">
          <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?= $page>=$pages?'disabled':'' ?>">
          <a class="page-link" href="?page=<?= $page+1 ?>"><i class="bi bi-chevron-right"></i></a>
        </li>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
