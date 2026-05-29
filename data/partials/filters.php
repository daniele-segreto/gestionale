<?php
/**
 * data/partials/filters.php
 * Partial riutilizzabile — barra filtri tabella dati.
 * Richiede che siano definiti: $q, $stato, $cat, $catId (int), $prio (int), $categorie (array), $sort, $dir
 *
 * Uso:
 *   include __DIR__ . '/partials/filters.php';
 */
$q       = $q       ?? '';
$stato   = $stato   ?? '';
$cat     = $cat     ?? 0;
$prio    = $prio    ?? 0;
$sort    = $sort    ?? 'created_at';
$dir     = $dir     ?? 'DESC';
$categorie = $categorie ?? [];
?>
<div class="gp-card mb-4">
  <div class="gp-card-body">
    <form method="GET" action="" id="filterForm">
      <div class="row g-3 align-items-end">

        <!-- Ricerca live -->
        <div class="col-md-4">
          <label class="form-label"><i class="bi bi-search me-1"></i>Ricerca</label>
          <div class="gp-search-wrap">
            <i class="bi bi-search gp-search-icon"></i>
            <input type="text"
                   name="q"
                   id="liveSearch"
                   class="form-control gp-search-input"
                   value="<?= e($q) ?>"
                   placeholder="Cerca titolo o descrizione…"
                   data-url="<?= APP_URL ?>/data/list.php"
                   data-target="#searchResults"
                   autocomplete="off">
            <div class="spinner-border spinner-border-sm text-accent"
                 id="searchSpinner"
                 role="status"
                 style="position:absolute;right:.9rem;top:50%;transform:translateY(-50%);display:none"></div>
          </div>
        </div>

        <!-- Stato -->
        <div class="col-md-2">
          <label class="form-label">Stato</label>
          <select name="stato" class="form-select gp-filter">
            <option value="">Tutti</option>
            <?php foreach (['attivo' => 'Attivo', 'archiviato' => 'Archiviato', 'bozza' => 'Bozza'] as $val => $lbl): ?>
            <option value="<?= $val ?>" <?= $stato === $val ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Categoria -->
        <div class="col-md-2">
          <label class="form-label">Categoria</label>
          <select name="cat" class="form-select gp-filter">
            <option value="0">Tutte</option>
            <?php foreach ($categorie as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (int)$cat === (int)$c['id'] ? 'selected' : '' ?>>
              <?= e($c['nome']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Priorità -->
        <div class="col-md-2">
          <label class="form-label">Priorità</label>
          <select name="prio" class="form-select gp-filter">
            <option value="0">Tutte</option>
            <option value="1" <?= (int)$prio === 1 ? 'selected' : '' ?>>🔴 Alta</option>
            <option value="2" <?= (int)$prio === 2 ? 'selected' : '' ?>>🟡 Media</option>
            <option value="3" <?= (int)$prio === 3 ? 'selected' : '' ?>>🔵 Bassa</option>
          </select>
        </div>

        <!-- Azioni -->
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-gp-primary flex-fill">
            <i class="bi bi-funnel me-1"></i>Filtra
          </button>
          <a href="<?= APP_URL ?>/data/list.php" class="btn-gp-ghost btn" title="Azzera filtri">
            <i class="bi bi-x-lg"></i>
          </a>
        </div>

        <!-- Campi nascosti per mantenere sort/dir -->
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="hidden" name="dir"  value="<?= e($dir) ?>">

      </div>
    </form>
  </div>
</div>
