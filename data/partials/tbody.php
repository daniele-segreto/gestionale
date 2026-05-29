<?php
/**
 * data/partials/tbody.php
 * Corpo della tabella — incluso sia dalla pagina completa che dall'AJAX.
 * Richiede: $records, $isAdmin, $prioritaMap
 */

// Se incluso via AJAX, vanno ridefinite le variabili necessarie
if (!isset($records)) {
    require_once __DIR__ . '/../../includes/session.php';
    requireLogin();
    $prioritaMap = [1 => 'alta', 2 => 'media', 3 => 'bassa'];
    // $records è già definito dal chiamante list.php
}

$prioritaMap = $prioritaMap ?? [1 => 'alta', 2 => 'media', 3 => 'bassa'];
$prioritaLabel = [1 => 'Alta', 2 => 'Media', 3 => 'Bassa'];

if (empty($records)): ?>
<tr>
  <td colspan="99">
    <div class="gp-empty">
      <i class="bi bi-inbox"></i>
      <h6>Nessun record trovato</h6>
      <p>Prova a modificare i filtri o inserisci un nuovo record.</p>
    </div>
  </td>
</tr>
<?php else:
    foreach ($records as $r):
      $pLabel = $prioritaLabel[$r['priorita']] ?? '—';
      $pClass = 'gp-badge-' . ($prioritaMap[$r['priorita']] ?? 'media');
?>
<tr>
  <td>
    <div style="font-weight:500"><?= e($r['titolo']) ?></div>
    <?php if (!empty($r['descrizione'])): ?>
    <div style="font-size:.75rem;color:var(--gp-text-dim);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:240px">
      <?= e(mb_substr($r['descrizione'], 0, 80)) ?><?= mb_strlen($r['descrizione']) > 80 ? '…' : '' ?>
    </div>
    <?php endif; ?>
  </td>
  <td>
    <?php if ($r['categoria']): ?>
    <span style="color:<?= e($r['cat_colore']) ?>;font-size:.8rem">
      <i class="bi bi-circle-fill me-1" style="font-size:.4rem;vertical-align:middle"></i><?= e($r['categoria']) ?>
    </span>
    <?php else: ?><span style="color:var(--gp-text-dim)">—</span><?php endif; ?>
  </td>
  <td><span class="gp-badge gp-badge-<?= e($r['stato']) ?>"><?= e(ucfirst($r['stato'])) ?></span></td>
  <td><span class="gp-badge <?= $pClass ?>"><?= e($pLabel) ?></span></td>
  <td><span class="mono" style="font-size:.8rem"><?= e($r['data_creazione']) ?></span></td>
  <?php if ($isAdmin ?? false): ?>
  <td style="font-size:.8rem;color:var(--gp-text-muted)"><?= e($r['autore'] ?? '—') ?></td>
  <?php endif; ?>
  <td style="text-align:center;white-space:nowrap">
    <!-- Modifica -->
    <button class="btn-gp-ghost btn me-1"
            title="Modifica"
            data-edit="1"
            data-id="<?= $r['id'] ?>"
            data-titolo="<?= e($r['titolo']) ?>"
            data-descrizione="<?= e($r['descrizione'] ?? '') ?>"
            data-categoria-id="<?= $r['categoria_id'] ?>"
            data-stato="<?= e($r['stato']) ?>"
            data-priorita="<?= $r['priorita'] ?>"
            data-data-creazione="<?= e($r['data_creazione']) ?>">
      <i class="bi bi-pencil"></i>
    </button>
    <!-- Elimina -->
    <button class="btn btn-gp-danger"
            title="Elimina"
            data-confirm="Eliminare definitivamente «<?= e($r['titolo']) ?>»?"
            data-id="<?= $r['id'] ?>"
            data-url="<?= APP_URL ?>/data/delete.php">
      <i class="bi bi-trash3"></i>
    </button>
  </td>
</tr>
<?php
    endforeach;
endif;
?>
