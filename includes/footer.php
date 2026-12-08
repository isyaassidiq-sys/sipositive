<?php
/**
 * Komponen Footer & Modal Konfirmasi Hapus SIPOSITIVE
 */
$csrfTokenFooter = $auth->getCsrfToken();
?>
    </main>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius:16px;">
      <div class="modal-header border-0 pb-0 px-4 pt-4">
        <h5 class="modal-title fw-bold" id="confirmDeleteLabel">Konfirmasi Hapus Data</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body px-4 py-3">
        <p class="text-muted mb-0" id="confirmDeleteMessage">Apakah Anda yakin ingin menghapus data ini?</p>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-2">
        <button type="button" class="btn btn-sip-outline" data-bs-dismiss="modal">Batal</button>
        <form method="POST" id="confirmDeleteForm" action="">
          <input type="hidden" name="csrf_token" value="<?= e($csrfTokenFooter) ?>">
          <input type="hidden" name="id" id="confirmDeleteId" value="">
          <button type="submit" class="btn btn-sip-primary">Ya, Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="../assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
