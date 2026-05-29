<?php
/**
 * users/list.php
 * Pannello admin — gestione utenti (solo admin).
 */
require_once __DIR__ . '/../includes/session.php';
requireAdmin();

$db = getDB();

// ── Azioni POST (cambio ruolo, attivazione, eliminazione) ─
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    // Impedisci auto-modifica
    if ($id === currentUserId()) {
        echo json_encode(['success' => false, 'message' => 'Non puoi modificare il tuo account da qui.']);
        exit;
    }

    try {
        if ($action === 'toggle_attivo') {
            $db->prepare('UPDATE users SET attivo = NOT attivo WHERE id = :id')->execute([':id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Stato account aggiornato.']);
        } elseif ($action === 'change_role') {
            $ruolo = in_array($_POST['ruolo'] ?? '', ['admin','user']) ? $_POST['ruolo'] : 'user';
            $db->prepare('UPDATE users SET ruolo = :r WHERE id = :id')->execute([':r' => $ruolo, ':id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Ruolo aggiornato.']);
        } elseif ($action === 'delete') {
            $db->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Utente eliminato.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Azione non valida.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Errore del server.']);
    }
    exit;
}

// ── Parametri ricerca ─────────────────────────────────────
$q    = trim($_GET['q']    ?? '');
$role = trim($_GET['role'] ?? '');

$where  = ['1=1'];
$params = [];
if ($q !== '') {
    $where[]      = '(nome LIKE :q OR cognome LIKE :q OR email LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($role !== '') {
    $where[]        = 'ruolo = :role';
    $params[':role']= $role;
}
$whereSQL = implode(' AND ', $where);

$stmt = $db->prepare("SELECT * FROM users WHERE $whereSQL ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Gestione Utenti';
require_once __DIR__ . '/../includes/header.php';
?>

<script>var APP_URL = '<?= APP_URL ?>';</script>

<div class="gp-page-header">
  <div>
    <h1 class="gp-page-title"><i class="bi bi-people-fill"></i> Gestione Utenti</h1>
    <p class="gp-page-subtitle"><?= count($users) ?> utenti nel sistema</p>
  </div>
  <button class="btn btn-gp-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
    <i class="bi bi-person-plus me-2"></i>Nuovo Utente
  </button>
</div>

<!-- Filtri -->
<div class="gp-card mb-4">
  <div class="gp-card-body">
    <form method="GET" action="">
      <div class="row g-3 align-items-end">
        <div class="col-md-6">
          <label class="form-label">Cerca</label>
          <input type="text" name="q" class="form-control" placeholder="Nome, cognome, email..." value="<?= e($q) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Ruolo</label>
          <select name="role" class="form-select">
            <option value="">Tutti</option>
            <option value="admin" <?= $role==='admin'?'selected':'' ?>>Admin</option>
            <option value="user"  <?= $role==='user' ?'selected':'' ?>>User</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-gp-primary flex-fill">
            <i class="bi bi-search me-1"></i>Cerca
          </button>
          <a href="<?= APP_URL ?>/users/list.php" class="btn-gp-ghost btn"><i class="bi bi-x-lg"></i></a>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Tabella utenti -->
<div class="gp-card">
  <div class="gp-card-body p-0">
    <div class="table-responsive gp-table-wrap">
      <table class="table gp-table">
        <thead>
          <tr>
            <th>Utente</th>
            <th>Email</th>
            <th>Ruolo</th>
            <th>Stato</th>
            <th>Ultimo accesso</th>
            <th>Registrato</th>
            <th style="width:130px;text-align:center">Azioni</th>
          </tr>
        </thead>
        <tbody id="usersTable">
          <?php if (empty($users)): ?>
          <tr><td colspan="7"><div class="gp-empty"><i class="bi bi-people"></i><h6>Nessun utente trovato</h6></div></td></tr>
          <?php else: foreach ($users as $u):
            $isSelf = $u['id'] === currentUserId();
          ?>
          <tr id="userRow-<?= $u['id'] ?>">
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="avatar-circle" style="width:32px;height:32px">
                  <?= strtoupper(substr($u['nome'], 0, 1)) ?>
                </span>
                <div>
                  <div style="font-weight:500"><?= e($u['nome']) ?> <?= e($u['cognome']) ?></div>
                  <div style="font-size:.72rem;color:var(--gp-text-dim)">ID #<?= $u['id'] ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:.875rem"><?= e($u['email']) ?></td>
            <td>
              <span class="gp-badge-role <?= $u['ruolo']==='admin'?'role-admin':'role-user' ?>">
                <?= ucfirst(e($u['ruolo'])) ?>
              </span>
            </td>
            <td>
              <span class="gp-badge <?= $u['attivo']?'gp-badge-attivo':'gp-badge-archiviato' ?>">
                <?= $u['attivo']?'Attivo':'Disabilitato' ?>
              </span>
            </td>
            <td style="font-size:.8rem;color:var(--gp-text-muted)">
              <?= $u['last_login'] ? e(date('d/m/Y H:i', strtotime($u['last_login']))) : '—' ?>
            </td>
            <td><span class="mono" style="font-size:.78rem"><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></span></td>
            <td style="text-align:center;white-space:nowrap">
              <?php if (!$isSelf): ?>
              <!-- Toggle attivo -->
              <button class="btn-gp-ghost btn me-1"
                      title="<?= $u['attivo']?'Disabilita':'Abilita' ?>"
                      onclick="toggleAttivo(<?= $u['id'] ?>, this)">
                <i class="bi bi-<?= $u['attivo']?'toggle-on':'toggle-off' ?>"></i>
              </button>
              <!-- Cambia ruolo -->
              <button class="btn-gp-ghost btn me-1"
                      title="Cambia ruolo"
                      onclick="changeRole(<?= $u['id'] ?>, '<?= $u['ruolo'] ?>')">
                <i class="bi bi-shield"></i>
              </button>
              <!-- Elimina -->
              <button class="btn btn-gp-danger"
                      title="Elimina"
                      data-confirm="Eliminare l'utente <?= e($u['nome'].' '.$u['cognome']) ?>?"
                      data-id="<?= $u['id'] ?>"
                      data-url="<?= APP_URL ?>/users/list.php">
                <i class="bi bi-trash3"></i>
              </button>
              <?php else: ?>
              <span style="font-size:.75rem;color:var(--gp-text-dim)">Tu</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Modal Conferma ─────────────────────────────────────── -->
<div class="modal fade" id="confirmModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title text-danger"><i class="bi bi-trash3 me-2"></i>Conferma</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body"><p class="confirm-text mb-0" style="font-size:.9rem"></p></div>
      <div class="modal-footer">
        <button type="button" class="btn-gp-ghost btn" data-bs-dismiss="modal">Annulla</button>
        <button type="button" class="btn btn-gp-danger btn-confirm-ok"><i class="bi bi-trash3 me-1"></i>Elimina</button>
      </div>
    </div>
  </div>
</div>

<!-- ── Modal Aggiungi Utente ─────────────────────────────── -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-person-plus me-2 text-accent"></i>Nuovo Utente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addUserForm" action="<?= APP_URL ?>/users/create.php" method="POST">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label">Nome *</label>
              <input type="text" name="nome" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label">Cognome *</label>
              <input type="text" name="cognome" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Email *</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Password *</label>
              <input type="password" name="password" class="form-control" required minlength="8">
            </div>
            <div class="col-md-6">
              <label class="form-label">Ruolo</label>
              <select name="ruolo" class="form-select">
                <option value="user">User</option>
                <option value="admin">Admin</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-gp-ghost btn" data-bs-dismiss="modal">Annulla</button>
          <button type="submit" class="btn btn-gp-primary">
            <i class="bi bi-check-lg me-1"></i>Crea Utente
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
/* Gestione azioni inline utenti */
function toggleAttivo(id, btn) {
  $.post(APP_URL + '/users/list.php', { action: 'toggle_attivo', id: id }, function(r) {
    if (r.success) { showToast('success', r.message); setTimeout(function(){location.reload();}, 600); }
    else showToast('danger', r.message);
  }, 'json');
}

function changeRole(id, current) {
  var newRole = current === 'admin' ? 'user' : 'admin';
  if (!confirm('Cambiare ruolo a ' + newRole + '?')) return;
  $.post(APP_URL + '/users/list.php', { action: 'change_role', id: id, ruolo: newRole }, function(r) {
    if (r.success) { showToast('success', r.message); setTimeout(function(){location.reload();}, 600); }
    else showToast('danger', r.message);
  }, 'json');
}

/* Override delete per utenti */
$(document).on('click', '[data-confirm]', function(e) {
  e.preventDefault();
  var $btn = $(this), msg = $btn.data('confirm'), id = $btn.data('id');
  $('#confirmModal .confirm-text').text(msg);
  $('#confirmModal').modal('show');
  $('#confirmModal .btn-confirm-ok').off('click').on('click', function() {
    $('#confirmModal').modal('hide');
    $.post(APP_URL + '/users/list.php', { action: 'delete', id: id }, function(r) {
      if (r.success) { $('#userRow-' + id).fadeOut(300); showToast('success', r.message); }
      else showToast('danger', r.message);
    }, 'json');
  });
});

/* AJAX form aggiungi utente */
$('#addUserForm').on('submit', function(e) {
  e.preventDefault();
  var $btn = $(this).find('[type=submit]').prop('disabled', true);
  $.post($(this).attr('action'), $(this).serialize(), function(r) {
    $btn.prop('disabled', false);
    if (r.success) {
      $('#addUserModal').modal('hide');
      showToast('success', r.message);
      setTimeout(function(){location.reload();}, 800);
    } else showToast('danger', r.message);
  }, 'json').fail(function(){ $btn.prop('disabled', false); showToast('danger', 'Errore di rete.'); });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
