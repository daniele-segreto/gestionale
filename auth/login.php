<?php
/**
 * auth/login.php
 * Pagina di login — se già loggato redirige alla dashboard.
 */
require_once __DIR__ . '/../includes/session.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard/index.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['timeout']) ? 'La sessione è scaduta. Effettua nuovamente l\'accesso.' : '';
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Accedi — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
  <!-- Definisce APP_URL per il JS -->
  <script>var APP_URL = '<?= APP_URL ?>';</script>
</head>
<body class="login-bg">

<div class="login-card">

  <!-- Logo -->
  <span class="login-logo"><i class="bi bi-hexagon-fill"></i></span>
  <h1 class="login-title"><?= APP_NAME ?></h1>
  <p class="login-subtitle">Inserisci le credenziali per accedere</p>

  <!-- Alert timeout -->
  <?php if ($timeout): ?>
  <div class="alert alert-warning mb-3" style="font-size:.85rem">
    <i class="bi bi-clock me-2"></i><?= e($timeout) ?>
  </div>
  <?php endif; ?>

  <!-- Alert errore (populate via JS) -->
  <div id="loginError" class="alert alert-danger mb-3 d-none" style="font-size:.85rem">
    <i class="bi bi-x-circle me-2"></i><span id="loginErrorMsg"></span>
  </div>

  <!-- Form -->
  <form id="loginForm" action="<?= APP_URL ?>/auth/login_process.php" method="POST" data-validate novalidate>

    <div class="mb-3">
      <label class="form-label">Email</label>
      <div class="input-group">
        <span class="input-group-text" style="background:var(--gp-surface-2);border-color:var(--gp-border-2);color:var(--gp-text-muted)">
          <i class="bi bi-envelope"></i>
        </span>
        <input type="email" name="email" id="loginEmail" class="form-control"
               placeholder="nome@esempio.it" required autocomplete="email">
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label">Password</label>
      <div class="input-group">
        <span class="input-group-text" style="background:var(--gp-surface-2);border-color:var(--gp-border-2);color:var(--gp-text-muted)">
          <i class="bi bi-lock"></i>
        </span>
        <input type="password" name="password" id="loginPassword" class="form-control"
               placeholder="••••••••" required autocomplete="current-password">
        <button type="button" class="input-group-text" id="togglePwd"
                style="background:var(--gp-surface-2);border-color:var(--gp-border-2);color:var(--gp-text-muted);cursor:pointer">
          <i class="bi bi-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>

    <button type="submit" class="btn btn-gp-primary w-100" id="loginBtn">
      <i class="bi bi-box-arrow-in-right me-2"></i>Accedi
    </button>

  </form>

  <div class="text-center mt-3">
    <a href="<?= APP_URL ?>/auth/forgot_password.php" style="font-size:.8rem;color:var(--gp-text-muted)">
      <i class="bi bi-key me-1"></i>Password dimenticata?
    </a>
  </div>

  <hr class="gp-divider my-4">

  <p class="text-center" style="font-size:.8rem;color:var(--gp-text-dim)">
    Non hai un account?
    <a href="<?= APP_URL ?>/auth/register.php" style="color:var(--gp-accent)">Registrati</a>
  </p>

  <!-- Credenziali demo -->
  <div class="mt-3 p-3 rounded" style="background:var(--gp-surface-2);font-size:.75rem;color:var(--gp-text-muted)">
    <strong style="color:var(--gp-text-muted)"><i class="bi bi-info-circle me-1"></i>Demo:</strong><br>
    Admin: <span class="mono" style="color:var(--gp-accent)">admin@gestionale.it</span> / <span class="mono">Admin@1234</span><br>
    User: <span class="mono" style="color:var(--gp-accent-2)">mario@gestionale.it</span> / <span class="mono">User@1234</span>
  </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script>
  /* Toggle password visibilità */
  $('#togglePwd').on('click', function () {
    var $inp = $('#loginPassword');
    var show = $inp.attr('type') === 'password';
    $inp.attr('type', show ? 'text' : 'password');
    $('#eyeIcon').toggleClass('bi-eye bi-eye-slash');
  });

  /* Override showToast per login: mostra nell'alert card */
  $('#loginForm').on('ajaxSuccess', function () {});
  /* Intercetto risposta errore per mostrarla nel banner */
  $(document).ajaxComplete(function (ev, xhr, settings) {
    if (settings.url && settings.url.indexOf('login_process') !== -1) {
      try {
        var resp = JSON.parse(xhr.responseText);
        if (!resp.success) {
          $('#loginError').removeClass('d-none');
          $('#loginErrorMsg').text(resp.message || 'Credenziali non valide.');
        }
      } catch(e) {}
    }
  });
</script>
</body>
</html>
