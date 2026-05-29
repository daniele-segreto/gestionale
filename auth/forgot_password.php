<?php
/**
 * auth/forgot_password.php
 * Recupero password simulato.
 * In produzione: integrare un mailer (PHPMailer/SMTP) e token univoci su DB.
 *
 * Flusso simulato:
 *  1. Utente inserisce email
 *  2. Sistema verifica esistenza email nel DB
 *  3. Genera token temporaneo salvato in sessione (solo demo)
 *  4. Mostra link "reset" con token (in produzione: invia per email)
 *  5. reset_password.php legge il token e permette cambio password
 */
require_once __DIR__ . '/../includes/session.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard/index.php');
    exit;
}

$step    = 1;       // 1 = form email | 2 = conferma invio | 3 = form nuova pwd
$errors  = [];
$success = false;
$token   = trim($_GET['token'] ?? '');

// ── STEP 3: cambio effettivo password via token ───────────
if ($token !== '') {
    $stored = $_SESSION['reset_tokens'][$token] ?? null;
    if (!$stored || $stored['expires'] < time()) {
        $errors[] = 'Il link di reset è scaduto o non valido. Richiedine uno nuovo.';
        $step     = 1;
    } else {
        $step = 3;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
            $newPwd  = $_POST['new_password']  ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            if (strlen($newPwd) < 8) {
                $errors[] = 'La password deve avere almeno 8 caratteri.';
            } elseif ($newPwd !== $confirm) {
                $errors[] = 'Le password non coincidono.';
            } else {
                try {
                    $db   = getDB();
                    $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
                    $db->prepare('UPDATE users SET password = :pw WHERE id = :id')
                       ->execute([':pw' => $hash, ':id' => $stored['user_id']]);
                    // Invalida token
                    unset($_SESSION['reset_tokens'][$token]);
                    $success = true;
                    $step    = 1;
                } catch (PDOException $e) {
                    $errors[] = 'Errore del server. Riprova più tardi.';
                }
            }
        }
    }
}

// ── STEP 1→2: richiesta reset ─────────────────────────────
if ($step === 1 && $_SERVER['REQUEST_METHOD'] === 'POST' && !$success && $token === '') {
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Inserisci un indirizzo email valido.';
    } else {
        try {
            $db   = getDB();
            $stmt = $db->prepare('SELECT id, nome FROM users WHERE email = :e AND attivo = 1 LIMIT 1');
            $stmt->execute([':e' => $email]);
            $user = $stmt->fetch();

            // Risposta generica per sicurezza (no user enumeration)
            $step = 2;

            if ($user) {
                // Genera token sicuro (32 byte hex = 64 char)
                $resetToken = bin2hex(random_bytes(32));
                if (!isset($_SESSION['reset_tokens'])) {
                    $_SESSION['reset_tokens'] = [];
                }
                $_SESSION['reset_tokens'][$resetToken] = [
                    'user_id' => $user['id'],
                    'email'   => $email,
                    'expires' => time() + 1800,   // 30 minuti
                ];
                // In produzione: invia questo URL per email
                $resetUrl = APP_URL . '/auth/forgot_password.php?token=' . $resetToken;
                // Salviamo in sessione per mostrarla nel demo
                $_SESSION['demo_reset_url'] = $resetUrl;
                $_SESSION['demo_user_nome'] = $user['nome'];
            }
        } catch (PDOException $e) {
            $errors[] = 'Errore del server. Riprova più tardi.';
            $step     = 1;
        }
    }
}

$demoUrl      = $_SESSION['demo_reset_url'] ?? null;
$demoNome     = $_SESSION['demo_user_nome'] ?? null;
if ($step === 2) {
    unset($_SESSION['demo_reset_url'], $_SESSION['demo_user_nome']);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recupero Password — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body class="login-bg">

<div class="login-card">

  <span class="login-logo"><i class="bi bi-hexagon-fill"></i></span>

  <?php if ($success): ?>
  <!-- ── Successo ── -->
  <h2 class="login-title">Password aggiornata</h2>
  <p class="login-subtitle">Accedi ora con la tua nuova password.</p>
  <div class="alert alert-success mb-4">
    <i class="bi bi-check-circle me-2"></i>Password modificata con successo.
  </div>
  <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-gp-primary w-100">
    <i class="bi bi-box-arrow-in-right me-2"></i>Vai al Login
  </a>

  <?php elseif ($step === 3): ?>
  <!-- ── Form nuova password ── -->
  <h2 class="login-title">Nuova password</h2>
  <p class="login-subtitle">Inserisci la nuova password per il tuo account.</p>

  <?php if ($errors): ?>
  <div class="alert alert-danger mb-3" style="font-size:.85rem">
    <i class="bi bi-x-circle me-2"></i><?= e($errors[0]) ?>
  </div>
  <?php endif; ?>

  <form method="POST" action="">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3">
      <label class="form-label">Nuova Password</label>
      <input type="password" name="new_password" class="form-control" required minlength="8" placeholder="Almeno 8 caratteri">
    </div>
    <div class="mb-4">
      <label class="form-label">Conferma Password</label>
      <input type="password" name="confirm_password" class="form-control" required placeholder="Ripeti la password">
    </div>
    <button type="submit" class="btn btn-gp-primary w-100">
      <i class="bi bi-lock me-2"></i>Aggiorna Password
    </button>
  </form>

  <?php elseif ($step === 2): ?>
  <!-- ── Conferma invio ── -->
  <h2 class="login-title">Email inviata</h2>
  <p class="login-subtitle">Controlla la tua casella di posta.</p>
  <div class="alert alert-success mb-4" style="font-size:.85rem">
    <i class="bi bi-envelope-check me-2"></i>
    Se l'email è registrata nel sistema, riceverai le istruzioni per il recupero.
  </div>

  <?php if ($demoUrl): ?>
  <!-- BLOCCO DEMO — rimuovere in produzione -->
  <div class="p-3 rounded mb-4" style="background:var(--gp-surface-2);border:1px dashed var(--gp-border-2)">
    <p style="font-size:.75rem;color:var(--gp-warning);margin-bottom:.5rem">
      <i class="bi bi-cone-striped me-1"></i><strong>Solo modalità DEMO</strong> — In produzione questo link viene inviato per email.
    </p>
    <p style="font-size:.78rem;color:var(--gp-text-muted);margin-bottom:.3rem">
      Ciao <?= e($demoNome ?? '') ?>, usa questo link per reimpostare la password:
    </p>
    <a href="<?= e($demoUrl) ?>" class="mono" style="font-size:.72rem;word-break:break-all;color:var(--gp-accent)">
      <?= e($demoUrl) ?>
    </a>
  </div>
  <?php endif; ?>

  <a href="<?= APP_URL ?>/auth/login.php" class="btn-gp-ghost btn w-100">
    <i class="bi bi-arrow-left me-2"></i>Torna al login
  </a>

  <?php else: ?>
  <!-- ── Step 1: form email ── -->
  <h2 class="login-title">Password dimenticata?</h2>
  <p class="login-subtitle">Inserisci la tua email e ti invieremo le istruzioni.</p>

  <?php if ($errors): ?>
  <div class="alert alert-danger mb-3" style="font-size:.85rem">
    <i class="bi bi-x-circle me-2"></i><?= e($errors[0]) ?>
  </div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="mb-4">
      <label class="form-label">Email</label>
      <div class="input-group">
        <span class="input-group-text" style="background:var(--gp-surface-2);border-color:var(--gp-border-2);color:var(--gp-text-muted)">
          <i class="bi bi-envelope"></i>
        </span>
        <input type="email" name="email" class="form-control" required placeholder="nome@esempio.it">
      </div>
    </div>
    <button type="submit" class="btn btn-gp-primary w-100 mb-3">
      <i class="bi bi-send me-2"></i>Invia istruzioni
    </button>
    <a href="<?= APP_URL ?>/auth/login.php" class="btn-gp-ghost btn w-100">
      <i class="bi bi-arrow-left me-2"></i>Torna al login
    </a>
  </form>
  <?php endif; ?>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
