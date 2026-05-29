<?php
/**
 * includes/footer.php
 * Layout inferiore — chiusura pagina + script.
 */
?>
</main><!-- /gp-main -->

<!-- ── FOOTER ────────────────────────────────────────── -->
<footer class="gp-footer">
  <div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center">
      <span><?= APP_NAME ?> v<?= APP_VERSION ?> &copy; <?= date('Y') ?></span>
      <span class="gp-footer-status">
        <span class="status-dot"></span> Sistema operativo
      </span>
    </div>
  </div>
</footer>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- App JS -->
<script src="<?= APP_URL ?>/assets/js/app.js"></script>

</body>
</html>
