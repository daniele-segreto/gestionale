<?php
/**
 * auth/register.php
 * Form di registrazione nuovo utente (ruolo: user per default).
 */
require_once __DIR__ . '/../includes/session.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard/index.php');
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizzazione
    $nome     = trim(htmlspecialchars($_POST['nome']    ?? '', ENT_QUOTES, 'UTF-8'));
    $cognome  = trim(htmlspecialchars($_POST['cognome'] ?? '', ENT_QUOTES, 'UTF-8'));
    $email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    // Validazione
    if (strlen($nome)    < 2) $errors[] = 'Il nome deve avere almeno 2 caratteri.';
    if (strlen($cognome) < 2) $errors[] = 'Il cognome deve avere almeno 2 caratteri.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email non valida.';
    if (strlen($password) < 8) $errors[] = 'La password deve avere almeno 8 caratteri.';
    if ($password !== $confirm)  $errors[] = 'Le password non coincidono.';

    if (empty($errors)) {
        try {
            $db = getDB();
            // Controlla duplicato email
            $stmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Questa email è già registrata.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $ins  = $db->prepare(
                    'INSERT INTO users (nome, cognome, email, password, ruolo)
                     VALUES (:nome, :cognome, :email, :pw, "user")'
                );
                $ins->execute([':nome' => $nome, ':cognome' => $cognome, ':email' => $email, ':pw' => $hash]);
                $success = true;
            }
        } catch (PDOException $e) {
            $errors[] = 'Errore del server. Riprova più tardi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrazione — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body class="login-bg">

<div class="login-card" style="max-width:480px">

  <span class="login-logo"><i class="bi bi-hexagon-fill"></i></span>
  <h1 class="login-title">Crea un account</h1>
  <p class="login-subtitle">Compila il modulo per registrarti</p>

  <?php if ($success): ?>
    <div class="alert alert-success">
      <i class="bi bi-check-circle me-2"></i>
      Account creato con successo! <a href="<?= APP_URL ?>/auth/login.php" style="color:var(--gp-success)">Accedi ora</a>
    </div>
  <?php else: ?>

    <?php if ($errors): ?>
      <div class="alert alert-danger" style="font-size:.85rem">
        <i class="bi bi-x-circle me-2"></i>
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="" data-validate novalidate>
      <div class="row g-3 mb-3">
        <div class="col-6">
          <label class="form-label">Nome *</label>
          <input type="text" name="nome" class="form-control" value="<?= e($_POST['nome'] ?? '') ?>" required minlength="2">
        </div>
        <div class="col-6">
          <label class="form-label">Cognome *</label>
          <input type="text" name="cognome" class="form-control" value="<?= e($_POST['cognome'] ?? '') ?>" required minlength="2">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Password * <small class="text-muted">(min 8 caratteri)</small></label>
        <input type="password" name="password" class="form-control" required minlength="8">
      </div>

      <div class="mb-4">
        <label class="form-label">Conferma Password *</label>
        <input type="password" name="confirm" class="form-control" required>
      </div>

      <button type="submit" class="btn btn-gp-primary w-100">
        <i class="bi bi-person-plus me-2"></i>Crea Account
      </button>
    </form>

  <?php endif; ?>

  <hr class="gp-divider my-4">
  <p class="text-center" style="font-size:.8rem;color:var(--gp-text-dim)">
    Hai già un account? <a href="<?= APP_URL ?>/auth/login.php" style="color:var(--gp-accent)">Accedi</a>
  </p>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
