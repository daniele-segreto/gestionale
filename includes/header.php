<?php
/**
 * includes/header.php
 * Layout superiore — navbar + apertura struttura pagina.
 * Richiede che $pageTitle sia definito prima dell'include.
 */
$pageTitle = $pageTitle ?? APP_NAME;
$flash     = getFlash();
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>

  <!-- Bootstrap 5 -->
  <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  <!-- App CSS -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body>

<!-- ── NAVBAR ──────────────────────────────────────────── -->
<nav class="navbar navbar-expand-lg gp-navbar" id="mainNavbar">
  <div class="container-fluid px-4">

    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>/dashboard/index.php">
      <span class="brand-icon"><i class="bi bi-hexagon-fill"></i></span>
      <span class="brand-text"><?= APP_NAME ?></span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="<?= APP_URL ?>/dashboard/index.php">
            <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= APP_URL ?>/data/list.php">
            <i class="bi bi-table me-1"></i> Dati
          </a>
        </li>
        <?php if (currentUserRole() === 'admin'): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-shield-fill me-1"></i> Admin
          </a>
          <ul class="dropdown-menu gp-dropdown">
            <li><a class="dropdown-item" href="<?= APP_URL ?>/users/list.php">
              <i class="bi bi-people me-2"></i>Gestione Utenti
            </a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= APP_URL ?>/dashboard/logs.php">
              <i class="bi bi-journal-text me-2"></i>Log Accessi
            </a></li>
          </ul>
        </li>
        <?php endif; ?>
      </ul>

      <!-- Right side -->
      <div class="d-flex align-items-center gap-3">
        <span class="gp-badge-role <?= currentUserRole() === 'admin' ? 'role-admin' : 'role-user' ?>">
          <i class="bi bi-<?= currentUserRole() === 'admin' ? 'shield-check' : 'person-check' ?> me-1"></i>
          <?= ucfirst(e(currentUserRole())) ?>
        </span>
        <div class="dropdown">
          <button class="btn gp-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <span class="avatar-circle"><?= strtoupper(substr($_SESSION['user_nome'] ?? 'U', 0, 1)) ?></span>
            <span class="d-none d-md-inline ms-2"><?= e($_SESSION['user_nome'] ?? '') ?> <?= e($_SESSION['user_cognome'] ?? '') ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end gp-dropdown">
            <li><a class="dropdown-item" href="<?= APP_URL ?>/users/profile.php">
              <i class="bi bi-person-gear me-2"></i>Profilo
            </a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/auth/logout.php">
              <i class="bi bi-box-arrow-right me-2"></i>Logout
            </a></li>
          </ul>
        </div>
      </div>
    </div>

  </div>
</nav>

<!-- ── FLASH MESSAGE ───────────────────────────────────── -->
<?php if ($flash): ?>
<div class="gp-flash-wrap">
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show gp-flash" role="alert">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'danger' ? 'x-circle' : 'info-circle') ?> me-2"></i>
    <?= e($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>

<!-- ── CONTENUTO PAGINA ────────────────────────────────── -->
<main class="gp-main">
