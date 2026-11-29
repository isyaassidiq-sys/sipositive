<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'ID siswa tidak valid.');
}

$siswaObj = new Siswa($db);
$nilaiObj = new Nilai($db);

$siswa = $siswaObj->findById($id);
if (!$siswa) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'Data siswa tidak ditemukan.');
}

$riwayatNilai = $nilaiObj->getBySiswaId($id);
$nilaiTerakhir = $riwayatNilai[0] ?? null;

$pageTitle = 'Detail Siswa + Nilai';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Detail Siswa + Nilai</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
  <div class="d-flex gap-2">
    <a href="siswa.php" class="btn btn-sip-outline">Kembali</a>
    <a href="siswa_form.php?id=<?= (int) $siswa['id_siswa'] ?>" class="btn btn-sip-primary">Edit Siswa</a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <div class="sip-card h-100">
      <div class="mb-3">
        <span class="sip-detail-pill">Detail</span>
      </div>
      <h3 class="fw-bold mb-2" style="font-size:24px;"><?= e($siswa['nama_siswa']) ?></h3>
      <p class="text-muted mb-3">
        Kelas <?= e($siswa['kelas']) ?> &middot; <?= e(formatNoHp($siswa['no_hp'])) ?>
      </p>
      <p class="text-secondary mb-0"><?= e($siswa['alamat']) ?></p>
    </div>
  </div>

  <div class="col-md-6">
    <div class="sip-card h-100">
      <h3 class="sip-section-title">Nilai terakhir</h3>
      <?php if ($nilaiTerakhir): ?>
        <div class="fw-bold text-dark mb-2" style="font-size:36px;line-height:1.15;">
          <?= (int) $nilaiTerakhir['nilai_angka'] ?> &middot; <?= e($nilaiTerakhir['nilai_huruf']) ?>
        </div>
        <p class="text-muted mb-2">
          <?= e($nilaiTerakhir['mata_pelajaran']) ?> &middot; <?= e(formatHariTanggalIndo($nilaiTerakhir['tanggal_penilaian'], false, true)) ?>
        </p>
        <p class="text-secondary small mb-0"><?= e($nilaiTerakhir['deskripsi_evaluasi']) ?></p>
      <?php else: ?>
        <p class="text-muted mb-0">Siswa ini belum memiliki catatan nilai dari tentor.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="sip-card">
  <h3 class="sip-section-title">Riwayat nilai</h3>
  <?php if (empty($riwayatNilai)): ?>
    <p class="text-muted mb-0 py-2">Belum ada riwayat nilai untuk siswa ini.</p>
  <?php else: ?>
    <?php foreach ($riwayatNilai as $n): ?>
      <div class="sip-list-row">
        <div>
          <div class="fw-semibold text-dark"><?= e($n['mata_pelajaran']) ?></div>
          <div class="text-muted small">
            <?= e(formatHariTanggalIndo($n['tanggal_penilaian'], false, true)) ?>
            <?php if (trim($n['deskripsi_evaluasi']) !== ''): ?>
              &middot; <?= e($n['deskripsi_evaluasi']) ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="fw-semibold text-dark text-nowrap">
          <?= (int) $n['nilai_angka'] ?> / <?= e($n['nilai_huruf']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
