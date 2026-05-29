<?php
/**
 * users/profile.php
 * Modifica profilo utente loggato.
 */
require_once __DIR__ . '/../includes/session.php';
requireLogin();

$db     = getDB();
$userId = currentUserId();
$errors = [];
$saved  = false;

// Fetch utente corrente
$stmt = $db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome    = trim(htmlspecialchars($_POST['nome']    ?? '', ENT_QUOTES, 'UTF-8'));
    $cognome = trim(htmlspecialchars($_POST['cognome'] ?? '', ENT_QUOTES, 'UTF-8'));
    $newPwd  = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($nome) < 2)    $errors[] = 'Nome troppo corto.';
    if (strlen($cognome) < 2) $errors[] = 'Cognome troppo corto.';
    if ($newPwd !== '' && strlen($newPwd) < 8) $errors[] = 'La nuova password deve avere almeno 8 caratteri.';
    if ($newPwd !== '' && $newPwd !== $confirm) $errors[] = 'Le password non coincidono.';

    if (empty($errors)) {
        try {
            if ($newPwd !== '') {
                $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->prepare('UPDATE users SET nome=:n, cognome=:c, password=:p WHERE id=:id')
                   ->execute([':n'=>$nome,':c'=>$cognome,':p'=>$hash,':id'=>$userId]);
            } else {
                $db->prepare('UPDATE users SET nome=:n, cognome=:c WHERE id=:id')
                   ->execute([':n'=>$nome,':c'=>$cognome,':id'=>$userId]);
            }
            // Aggiorna sessione
            $_SESSION['user_nome']    = $nome;
            $_SESSION['user_cognome'] = $cognome;
            $saved = true;
            $user['nome']    = $nome;
            $user['cognome'] = $cognome;
        } catch (PDOException $e) {
            $errors[] = 'Errore del server.';
        }
    }
}

$pageTitle = 'Profilo';
require_once __DIR__ . '/../includes/header.php';
?>

<script>var APP_URL = '<?= APP_URL ?>';</script>

<div class="gp-page-header">
  <div>
    <h1 class="gp-page-title"><i class="bi bi-person-gear"></i> Il mio profilo</h1>
    <p class="gp-page-subtitle">Modifica le tue informazioni personali</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-4">
    <div class="gp-card text-center p-4">
      <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--gp-accent),var(--gp-accent-2));display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:700;color:#fff;margin:0 auto 1rem">
        <?= strtoupper(substr($user['nome'], 0, 1)) ?>
      </div>
      <h5 style="font-weight:600"><?= e($user['nome']) ?> <?= e($user['cognome']) ?></h5>
      <p style="color:var(--gp-text-muted);font-size:.875rem"><?= e($user['email']) ?></p>
      <span class="gp-badge-role <?= $user['ruolo']==='admin'?'role-admin':'role-user' ?>">
        <?= ucfirst(e($user['ruolo'])) ?>
      </span>
      <hr class="gp-divider mt-3">
      <div style="font-size:.8rem;color:var(--gp-text-dim)">
        Registrato il <?= e(date('d/m/Y', strtotime($user['created_at']))) ?>
      </div>
    </div>
  </div>

  <div class="col-md-8">
    <div class="gp-card">
      <div class="gp-card-header">
        <h5 class="gp-card-title"><i class="bi bi-pencil-square text-accent"></i>Modifica dati</h5>
      </div>
      <div class="gp-card-body">

        <?php if ($saved): ?>
        <div class="alert alert-success mb-3" style="font-size:.875rem">
          <i class="bi bi-check-circle me-2"></i>Profilo aggiornato con successo.
        </div>
        <?php endif; ?>

        <?php if ($errors): ?>
        <div class="alert alert-danger mb-3" style="font-size:.875rem">
          <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nome *</label>
              <input type="text" name="nome" class="form-control" value="<?= e($user['nome']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Cognome *</label>
              <input type="text" name="cognome" class="form-control" value="<?= e($user['cognome']) ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
              <div style="font-size:.75rem;color:var(--gp-text-dim);margin-top:.3rem">L'email non può essere modificata.</div>
            </div>
            <div class="col-12"><hr class="gp-divider"></div>
            <div class="col-12" style="color:var(--gp-text-muted);font-size:.8rem">
              <i class="bi bi-lock me-1"></i>Lascia vuoto se non vuoi cambiare la password.
            </div>
            <div class="col-md-6">
              <label class="form-label">Nuova Password</label>
              <input type="password" name="new_password" class="form-control" minlength="8">
            </div>
            <div class="col-md-6">
              <label class="form-label">Conferma Password</label>
              <input type="password" name="confirm_password" class="form-control">
            </div>
          </div>
          <div class="mt-4">
            <button type="submit" class="btn btn-gp-primary">
              <i class="bi bi-check-lg me-2"></i>Salva modifiche
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
