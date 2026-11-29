<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../classes/Jadwal.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'ID tentor tidak valid.');
}

$tentorObj = new Tentor($db);
$jadwalObj = new Jadwal($db);

$tentor = $tentorObj->findById($id);
if (!$tentor) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'Data tentor tidak ditemukan.');
}

$jadwalTentor = $jadwalObj->getAll('', $id, 0);

$pageTitle = 'Detail Tentor';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Detail Tentor</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
  <div class="d-flex gap-2">
    <a href="tentor.php" class="btn btn-sip-outline">Kembali</a>
    <a href="tentor_form.php?id=<?= (int) $tentor['id_tentor'] ?>" class="btn btn-sip-primary">Edit Tentor</a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <div class="sip-card h-100">
      <div class="mb-3">
        <span class="sip-detail-pill">Detail</span>
      </div>
      <h3 class="fw-bold mb-2" style="font-size:24px;"><?= e($tentor['nama_tentor']) ?></h3>
      <p class="text-muted mb-2">
        Akun @<?= e($tentor['username']) ?> &middot; <?= e(formatNoHp($tentor['no_hp'])) ?>
      </p>
      <p class="text-secondary mb-0"><?= e($tentor['alamat']) ?></p>
    </div>
  </div>

  <div class="col-md-6">
    <div class="sip-card h-100">
      <h3 class="sip-section-title">Ringkasan Mengajar</h3>
      <div class="fw-bold text-dark mb-2" style="font-size:36px;line-height:1.15;">
        <?= count($jadwalTentor) ?>
      </div>
      <p class="text-muted mb-0">Total jadwal bimbingan aktif yang diampu tentor ini.</p>
    </div>
  </div>
</div>

<div class="sip-card">
  <h3 class="sip-section-title">Daftar Jadwal Tentor</h3>
  <?php if (empty($jadwalTentor)): ?>
    <p class="text-muted mb-0 py-2">Tentor ini belum memiliki jadwal mengajar.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="sip-table mt-0">
        <thead>
          <tr>
            <th>Hari / tanggal</th>
            <th>Jam</th>
            <th>Program</th>
            <th>Lokasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($jadwalTentor as $j): ?>
            <tr>
              <td><?= e(formatHariTanggalIndo($j['hari'], true, false)) ?></td>
              <td class="fw-semibold"><?= e(formatJam($j['jam'])) ?></td>
              <td><?= e($j['nama_program']) ?> &middot; <?= e($j['jenjang']) ?></td>
              <td><?= e($j['lokasi']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
