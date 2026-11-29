<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('tentor');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'ID nilai tidak valid.');
}

$nilaiObj = new Nilai($db);
$nilai    = $nilaiObj->findById($id);

if (!$nilai) {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'Data nilai tidak ditemukan.');
}

$riwayatSiswa = $nilaiObj->getBySiswaId((int) $nilai['id_siswa']);

$pageTitle = 'Detail Nilai';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Detail Nilai</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
  <div class="d-flex gap-2">
    <a href="riwayat_nilai.php" class="btn btn-sip-outline">Kembali</a>
    <a href="nilai_form.php?id=<?= (int) $nilai['id_nilai'] ?>" class="btn btn-sip-primary">Edit Nilai</a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <div class="sip-card h-100">
      <div class="mb-3">
        <span class="sip-detail-pill">Detail</span>
      </div>
      <h3 class="fw-bold mb-2" style="font-size:24px;"><?= e($nilai['nama_siswa']) ?></h3>
      <p class="text-muted mb-3">
        Kelas <?= e($nilai['kelas']) ?> &middot; <?= e(formatNoHp($nilai['no_hp'])) ?>
      </p>
      <p class="text-secondary mb-0"><?= e($nilai['alamat']) ?></p>
    </div>
  </div>

  <div class="col-md-6">
    <div class="sip-card h-100">
      <h3 class="sip-section-title">Nilai terakhir</h3>
      <div class="fw-bold text-dark mb-2" style="font-size:36px;line-height:1.15;">
        <?= (int) $nilai['nilai_angka'] ?> &middot; <?= e($nilai['nilai_huruf']) ?>
      </div>
      <p class="text-muted mb-2">
        <?= e($nilai['mata_pelajaran']) ?> &middot; <?= e(formatHariTanggalIndo($nilai['tanggal_penilaian'], false, true)) ?>
      </p>
      <p class="text-secondary small mb-0"><?= e($nilai['deskripsi_evaluasi']) ?></p>
    </div>
  </div>
</div>

<div class="sip-card">
  <h3 class="sip-section-title">Riwayat nilai</h3>
  <?php if (empty($riwayatSiswa)): ?>
    <p class="text-muted mb-0 py-2">Belum ada riwayat nilai untuk siswa ini.</p>
  <?php else: ?>
    <?php foreach ($riwayatSiswa as $r): ?>
      <div class="sip-list-row">
        <div>
          <div class="fw-semibold text-dark"><?= e($r['mata_pelajaran']) ?></div>
          <div class="text-muted small">
            <?= e(formatHariTanggalIndo($r['tanggal_penilaian'], false, true)) ?>
            <?php if (trim($r['deskripsi_evaluasi']) !== ''): ?>
              &middot; <?= e($r['deskripsi_evaluasi']) ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="fw-semibold text-dark text-nowrap">
          <?= (int) $r['nilai_angka'] ?> / <?= e($r['nilai_huruf']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
