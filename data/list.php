<?php
/**
 * data/list.php
 * Lista record con ricerca live, filtri, ordinamento e paginazione.
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

$db      = getDB();
$userId  = currentUserId();
$isAdmin = currentUserRole() === 'admin';

// ── Parametri GET ────────────────────────────────────────
$q     = trim($_GET['q']     ?? '');
$stato = trim($_GET['stato'] ?? '');
$cat   = (int)($_GET['cat']  ?? 0);
$prio  = (int)($_GET['prio'] ?? 0);
$sort  = in_array($_GET['sort'] ?? '', ['titolo','data_creazione','stato','priorita','categoria']) ? $_GET['sort'] : 'created_at';
$dir   = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = RECORDS_PER_PAGE;
$offset= ($page - 1) * $limit;

// ── Costruzione WHERE ─────────────────────────────────────
$where  = ['1=1'];
$params = [];

if (!$isAdmin) {
    $where[]         = 'd.utente_id = :uid';
    $params[':uid']  = $userId;
}
if ($q !== '') {
    $where[]         = '(d.titolo LIKE :q OR d.descrizione LIKE :q)';
    $params[':q']    = '%' . $q . '%';
}
if ($stato !== '') {
    $where[]         = "d.stato = :stato";
    $params[':stato']= $stato;
}
if ($cat > 0) {
    $where[]         = 'd.categoria_id = :cat';
    $params[':cat']  = $cat;
}
if ($prio > 0) {
    $where[]         = 'd.priorita = :prio';
    $params[':prio'] = $prio;
}
$whereSQL = implode(' AND ', $where);

// Mappa colonne sicure per ORDER BY
$sortMap = [
    'titolo'         => 'd.titolo',
    'data_creazione' => 'd.data_creazione',
    'stato'          => 'd.stato',
    'priorita'       => 'd.priorita',
    'categoria'      => 'c.nome',
    'created_at'     => 'd.created_at',
];
$orderCol = $sortMap[$sort] ?? 'd.created_at';

// ── Count totale ──────────────────────────────────────────
$stmtCount = $db->prepare("SELECT COUNT(*) FROM dati d LEFT JOIN categorie c ON c.id=d.categoria_id WHERE $whereSQL");
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages= (int)ceil($totalRows / $limit);

// ── Fetch dati ────────────────────────────────────────────
$sql = "SELECT d.id, d.titolo, d.descrizione, d.stato, d.priorita, d.data_creazione,
               c.nome AS categoria, c.colore AS cat_colore, c.id AS categoria_id,
               CONCAT(u.nome,' ',u.cognome) AS autore
        FROM dati d
        LEFT JOIN categorie c ON c.id = d.categoria_id
        LEFT JOIN users u ON u.id = d.utente_id
        WHERE $whereSQL
        ORDER BY $orderCol $dir
        LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$records = $stmt->fetchAll();

// ── Categorie per filtro/form ─────────────────────────────
$categorie = $db->query('SELECT id, nome, colore FROM categorie ORDER BY nome')->fetchAll();

// ── Se richiesta AJAX restituisce solo il tbody ───────────
$isAjax = !empty($_GET['ajax']);
if ($isAjax) {
    include __DIR__ . '/partials/tbody.php';
    exit;
}

$pageTitle = 'Gestione Dati';
require_once __DIR__ . '/../includes/header.php';

$prioritaMap = [1 => 'alta', 2 => 'media', 3 => 'bassa'];
?>

<script>var APP_URL = '<?= APP_URL ?>';</script>

<!-- ── Page header ─────────────────────────────────────── -->
<div class="gp-page-header">
  <div>
    <h1 class="gp-page-title"><i class="bi bi-table"></i> Gestione Dati</h1>
    <p class="gp-page-subtitle">
      <?= $totalRows ?> record trovati
      <?= $q ? ' per "<strong>' . e($q) . '</strong>"' : '' ?>
    </p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/data/export.php?<?= http_build_query(['q'=>$q,'stato'=>$stato,'cat'=>$cat,'prio'=>$prio]) ?>"
       class="btn-gp-ghost btn">
      <i class="bi bi-download me-1"></i>Esporta CSV
    </a>
    <button class="btn btn-gp-primary" id="btnNuovo" data-bs-toggle="modal" data-bs-target="#dataModal">
      <i class="bi bi-plus-lg me-2"></i>Nuovo Record
    </button>
  </div>
</div>

<!-- ── Filtri e ricerca ──────────────────────────────────── -->
<div class="gp-card mb-4">
  <div class="gp-card-body">
    <form method="GET" action="" id="filterForm">
      <div class="row g-3 align-items-end">

        <!-- Ricerca live -->
        <div class="col-md-4">
          <label class="form-label"><i class="bi bi-search me-1"></i>Ricerca</label>
          <div class="gp-search-wrap">
            <i class="bi bi-search gp-search-icon"></i>
            <input type="text" name="q" id="liveSearch" class="form-control gp-search-input"
                   value="<?= e($q) ?>"
                   placeholder="Cerca per titolo o descrizione..."
                   data-url="<?= APP_URL ?>/data/list.php"
                   data-target="#searchResults">
            <div class="spinner-border spinner-border-sm text-accent" role="status" id="searchSpinner"
                 style="position:absolute;right:.9rem;top:50%;transform:translateY(-50%);display:none"></div>
          </div>
        </div>

        <!-- Filtro stato -->
        <div class="col-md-2">
          <label class="form-label">Stato</label>
          <select name="stato" class="form-select gp-filter">
            <option value="">Tutti</option>
            <option value="attivo"     <?= $stato==='attivo'     ?'selected':'' ?>>Attivo</option>
            <option value="archiviato" <?= $stato==='archiviato' ?'selected':'' ?>>Archiviato</option>
            <option value="bozza"      <?= $stato==='bozza'      ?'selected':'' ?>>Bozza</option>
          </select>
        </div>

        <!-- Filtro categoria -->
        <div class="col-md-2">
          <label class="form-label">Categoria</label>
          <select name="cat" class="form-select gp-filter">
            <option value="0">Tutte</option>
            <?php foreach ($categorie as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cat===$c['id']?'selected':'' ?>><?= e($c['nome']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Filtro priorità -->
        <div class="col-md-2">
          <label class="form-label">Priorità</label>
          <select name="prio" class="form-select gp-filter">
            <option value="0">Tutte</option>
            <option value="1" <?= $prio===1?'selected':'' ?>>Alta</option>
            <option value="2" <?= $prio===2?'selected':'' ?>>Media</option>
            <option value="3" <?= $prio===3?'selected':'' ?>>Bassa</option>
          </select>
        </div>

        <!-- Bottoni -->
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-gp-primary flex-fill">
            <i class="bi bi-funnel me-1"></i>Filtra
          </button>
          <a href="<?= APP_URL ?>/data/list.php" class="btn-gp-ghost btn">
            <i class="bi bi-x-lg"></i>
          </a>
        </div>

        <!-- Hidden per sort/dir -->
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="hidden" name="dir"  value="<?= e($dir) ?>">
      </div>
    </form>
  </div>
</div>

<!-- ── Tabella ────────────────────────────────────────────── -->
<div class="gp-card">
  <div class="gp-card-body p-0">
    <div class="table-responsive gp-table-wrap">
      <table class="table gp-table">
        <thead>
          <tr>
            <th data-sort="titolo">
              Titolo <i class="bi bi-arrow-down-up sort-icon"></i>
            </th>
            <th data-sort="categoria">
              Categoria <i class="bi bi-arrow-down-up sort-icon"></i>
            </th>
            <th data-sort="stato">
              Stato <i class="bi bi-arrow-down-up sort-icon"></i>
            </th>
            <th data-sort="priorita">
              Priorità <i class="bi bi-arrow-down-up sort-icon"></i>
            </th>
            <th data-sort="data_creazione">
              Data <i class="bi bi-arrow-down-up sort-icon"></i>
            </th>
            <?php if ($isAdmin): ?>
            <th>Autore</th>
            <?php endif; ?>
            <th style="width:110px;text-align:center">Azioni</th>
          </tr>
        </thead>
        <tbody id="searchResults">
          <?php include __DIR__ . '/partials/tbody.php'; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Paginazione -->
  <?php if ($totalPages > 1): ?>
  <div class="gp-card-body" style="border-top:1px solid var(--gp-border)">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
      <small class="text-muted-gp">
        Pagina <?= $page ?> di <?= $totalPages ?> — <?= $totalRows ?> risultati
      </small>
      <nav>
        <ul class="pagination gp-pagination mb-0">
          <li class="page-item <?= $page<=1?'disabled':'' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>">
              <i class="bi bi-chevron-left"></i>
            </a>
          </li>
          <?php for ($p=max(1,$page-2); $p<=min($totalPages,$page+2); $p++): ?>
          <li class="page-item <?= $p===$page?'active':'' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>"><?= $p ?></a>
          </li>
          <?php endfor; ?>
          <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>">
              <i class="bi bi-chevron-right"></i>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </div>
  <?php endif; ?>

</div>

<!-- ── Modal Crea/Modifica ────────────────────────────────── -->
<div class="modal fade" id="dataModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="bi bi-pencil-square me-2 text-accent"></i>
          <span id="modal-title-text">Nuovo Record</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="dataForm" action="<?= APP_URL ?>/data/create.php" method="POST">
        <input type="hidden" name="id" value="">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Titolo *</label>
              <input type="text" name="titolo" class="form-control" required maxlength="255" placeholder="Titolo record">
            </div>
            <div class="col-12">
              <label class="form-label">Descrizione</label>
              <textarea name="descrizione" class="form-control" rows="3" placeholder="Descrizione opzionale..."></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label">Categoria</label>
              <select name="categoria_id" class="form-select">
                <option value="">— Nessuna —</option>
                <?php foreach ($categorie as $c): ?>
                <option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Stato</label>
              <select name="stato" class="form-select" required>
                <option value="attivo">Attivo</option>
                <option value="bozza">Bozza</option>
                <option value="archiviato">Archiviato</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Priorità</label>
              <select name="priorita" class="form-select" required>
                <option value="1">🔴 Alta</option>
                <option value="2" selected>🟡 Media</option>
                <option value="3">🔵 Bassa</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Data</label>
              <input type="date" name="data_creazione" class="form-control" required value="<?= date('Y-m-d') ?>">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-gp-ghost btn" data-bs-dismiss="modal">Annulla</button>
          <button type="submit" class="btn btn-gp-primary" data-label="Salva Record">
            <i class="bi bi-check-lg me-2"></i>Salva Record
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── Modal Conferma Eliminazione ──────────────────────── -->
<div class="modal fade" id="confirmModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title text-danger"><i class="bi bi-trash3 me-2"></i>Conferma eliminazione</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="confirm-text mb-0" style="font-size:.9rem">Sei sicuro di voler eliminare questo elemento?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-gp-ghost btn" data-bs-dismiss="modal">Annulla</button>
        <button type="button" class="btn btn-gp-danger btn-confirm-ok">
          <i class="bi bi-trash3 me-1"></i>Elimina
        </button>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
