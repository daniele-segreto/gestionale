/**
 * assets/js/app.js — Gestionale Pro
 * jQuery global utilities, AJAX helpers, live search, conferme.
 */

$(function () {

  /* ── CSRF token in ogni richiesta AJAX ──────────────────── */
  $.ajaxSetup({
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  });

  /* ── Auto-dismiss alert dopo 4 s ───────────────────────── */
  setTimeout(function () {
    $('.gp-flash').alert('close');
  }, 4000);

  /* ── Conferma eliminazione ──────────────────────────────── */
  // Attributo: data-confirm="Sicuro?" data-id="42" data-url="/data/delete.php"
  $(document).on('click', '[data-confirm]', function (e) {
    e.preventDefault();
    var $btn    = $(this);
    var message = $btn.data('confirm') || 'Sei sicuro di voler eliminare questo elemento?';
    var id      = $btn.data('id');
    var url     = $btn.data('url');

    $('#confirmModal .confirm-text').text(message);
    $('#confirmModal').modal('show');

    $('#confirmModal .btn-confirm-ok').off('click').on('click', function () {
      $('#confirmModal').modal('hide');
      $.post(url, { id: id, _method: 'DELETE' }, function (resp) {
        if (resp.success) {
          $btn.closest('tr').fadeOut(300, function () { $(this).remove(); checkEmptyTable(); });
          showToast('success', resp.message || 'Elemento eliminato.');
        } else {
          showToast('danger', resp.message || 'Errore durante l\'eliminazione.');
        }
      }, 'json').fail(function () {
        showToast('danger', 'Errore di rete.');
      });
    });
  });

  /* ── Toast dinamico ─────────────────────────────────────── */
  window.showToast = function (type, msg) {
    var icons = { success: 'check-circle', danger: 'x-circle', warning: 'exclamation-triangle', info: 'info-circle' };
    var html = '<div class="alert alert-' + type + ' alert-dismissible fade show gp-flash" role="alert">'
             + '<i class="bi bi-' + (icons[type] || 'info-circle') + ' me-2"></i>'
             + $('<span>').text(msg).html()
             + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    var $wrap = $('.gp-flash-wrap');
    if (!$wrap.length) {
      $wrap = $('<div class="gp-flash-wrap"></div>').appendTo('body');
    }
    var $toast = $(html).appendTo($wrap);
    setTimeout(function () { $toast.alert('close'); }, 4000);
  };

  /* ── Live search ────────────────────────────────────────── */
  var searchTimer;
  $(document).on('input', '#liveSearch', function () {
    clearTimeout(searchTimer);
    var q       = $(this).val();
    var url     = $(this).data('url');
    var $target = $($(this).data('target') || '#searchResults');

    if (!url) return;

    $('#searchSpinner').show();

    searchTimer = setTimeout(function () {
      $.get(url, { q: q, ajax: 1 }, function (html) {
        $target.html(html);
        $('#searchSpinner').hide();
        checkEmptyTable();
      }).fail(function () {
        $('#searchSpinner').hide();
        showToast('danger', 'Errore durante la ricerca.');
      });
    }, 320);
  });

  /* ── Filtri dinamici (select/change) ────────────────────── */
  $(document).on('change', '.gp-filter', function () {
    var $form = $(this).closest('form');
    if ($form.length) {
      $form.submit();
    }
  });

  /* ── Sortable table headers ─────────────────────────────── */
  $(document).on('click', 'th[data-sort]', function () {
    var col        = $(this).data('sort');
    var currentDir = $(this).data('dir') || 'asc';
    var newDir     = currentDir === 'asc' ? 'desc' : 'asc';
    var url        = new URL(window.location.href);
    url.searchParams.set('sort', col);
    url.searchParams.set('dir', newDir);
    url.searchParams.set('page', '1');
    window.location = url.toString();
  });

  /* Aggiorna icona ordinamento */
  (function () {
    var params = new URLSearchParams(window.location.search);
    var col    = params.get('sort');
    var dir    = params.get('dir') || 'asc';
    if (col) {
      var $th = $('th[data-sort="' + col + '"]');
      $th.addClass('sorted').data('dir', dir);
      $th.find('.sort-icon').removeClass('bi-arrow-down-up bi-arrow-up bi-arrow-down')
         .addClass(dir === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down');
    }
  })();

  /* ── Controllo tabella vuota ────────────────────────────── */
  function checkEmptyTable() {
    var $tbody = $('tbody');
    if ($tbody.length && $tbody.find('tr:visible').length === 0) {
      if (!$('#emptyStateRow').length) {
        $tbody.append(
          '<tr id="emptyStateRow"><td colspan="99">'
          + '<div class="gp-empty"><i class="bi bi-inbox"></i>'
          + '<h6>Nessun risultato trovato</h6>'
          + '<p>Prova a modificare i filtri di ricerca.</p></div></td></tr>'
        );
      }
    } else {
      $('#emptyStateRow').remove();
    }
  }

  /* ── Validazione frontend form ──────────────────────────── */
  $(document).on('submit', 'form[data-validate]', function (e) {
    var $form   = $(this);
    var isValid = true;
    $form.find('[required]').each(function () {
      var $f = $(this);
      $f.removeClass('is-invalid');
      if (!$.trim($f.val())) {
        $f.addClass('is-invalid');
        isValid = false;
      }
    });
    // Validazione email
    $form.find('[type="email"]').each(function () {
      var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if ($(this).val() && !re.test($(this).val())) {
        $(this).addClass('is-invalid');
        isValid = false;
      }
    });
    if (!isValid) {
      e.preventDefault();
      showToast('warning', 'Compila correttamente tutti i campi obbligatori.');
    }
  });

  /* ── AJAX Login ─────────────────────────────────────────── */
  $('#loginForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#loginBtn');
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Accesso...');

    $.post($(this).attr('action'), $(this).serialize(), function (resp) {
      if (resp.success) {
        showToast('success', 'Accesso effettuato. Reindirizzamento...');
        setTimeout(function () { window.location = resp.redirect; }, 600);
      } else {
        showToast('danger', resp.message || 'Credenziali non valide.');
        $btn.prop('disabled', false).html('<i class="bi bi-box-arrow-in-right me-2"></i>Accedi');
        $('#loginPassword').val('').focus();
      }
    }, 'json').fail(function () {
      showToast('danger', 'Errore di connessione al server.');
      $btn.prop('disabled', false).html('<i class="bi bi-box-arrow-in-right me-2"></i>Accedi');
    });
  });

  /* ── AJAX Inserimento / Modifica dati ───────────────────── */
  $('#dataForm').on('submit', function (e) {
    e.preventDefault();
    var $form = $(this);
    var $btn  = $form.find('[type=submit]');

    // Validazione base
    var valid = true;
    $form.find('[required]').each(function () {
      $(this).toggleClass('is-invalid', !$.trim($(this).val()));
      if (!$.trim($(this).val())) valid = false;
    });
    if (!valid) { showToast('warning', 'Compila tutti i campi obbligatori.'); return; }

    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Salvataggio...');

    $.post($form.attr('action'), $form.serialize(), function (resp) {
      $btn.prop('disabled', false).html($btn.data('label') || 'Salva');
      if (resp.success) {
        $('#dataModal').modal('hide');
        showToast('success', resp.message);
        setTimeout(function () { location.reload(); }, 800);
      } else {
        showToast('danger', resp.message || 'Errore durante il salvataggio.');
      }
    }, 'json').fail(function () {
      $btn.prop('disabled', false).html($btn.data('label') || 'Salva');
      showToast('danger', 'Errore di rete.');
    });
  });

  /* ── Apri modal modifica con prefill ────────────────────── */
  $(document).on('click', '[data-edit]', function () {
    var data = $(this).data();
    var $modal = $('#dataModal');
    $modal.find('#modal-title-text').text('Modifica Record');
    $modal.find('[name=id]').val(data.id);
    $modal.find('[name=titolo]').val(data.titolo);
    $modal.find('[name=descrizione]').val(data.descrizione);
    $modal.find('[name=categoria_id]').val(data.categoriaId);
    $modal.find('[name=stato]').val(data.stato);
    $modal.find('[name=priorita]').val(data.priorita);
    $modal.find('[name=data_creazione]').val(data.dataCreazione);
    $modal.find('#dataForm').attr('action', APP_URL + '/data/update.php');
    $modal.find('[type=submit]').data('label', 'Aggiorna').html('Aggiorna Record');
    $modal.modal('show');
  });

  /* Reset modal all'apertura "Nuovo" */
  $(document).on('click', '#btnNuovo', function () {
    var $modal = $('#dataModal');
    $modal.find('#modal-title-text').text('Nuovo Record');
    $modal.find('#dataForm')[0].reset();
    $modal.find('[name=id]').val('');
    $modal.find('#dataForm').attr('action', APP_URL + '/data/create.php');
    $modal.find('[type=submit]').data('label', 'Salva').html('Salva Record');
  });

});
