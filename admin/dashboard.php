<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../classes/Program.php';
require_once __DIR__ . '/../classes/Jadwal.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$siswaObj   = new Siswa($db);
$tentorObj  = new Tentor($db);
$programObj = new Program($db);
$jadwalObj  = new Jadwal($db);
$nilaiObj   = new Nilai($db);

$totalSiswa   = $siswaObj->countAll();
$totalTentor  = $tentorObj->countAll();
$totalProgram = $programObj->countAll();
$totalJadwal  = $jadwalObj->countAll();

$jadwalTerdekat = $jadwalObj->getUpcoming(null, 5);
$nilaiTerbaru   = $nilaiObj->getRecent(3);
$jadwalTerbaru  = $jadwalObj->getRecent(2);

$aktivitas = [];
foreach ($nilaiTerbaru as $n) {
    $aktivitas[] = [
        'dot'   => 'red',
        'title' => 'Nilai ' . $n['nama_siswa'] . ' (' . $n['mata_pelajaran'] . ')',
        'meta'  => formatHariTanggalIndo($n['tanggal_penilaian'], false, true) . ' · Skor ' . $n['nilai_angka'] . ' (' . $n['nilai_huruf'] . ')',
    ];
}
foreach ($jadwalTerbaru as $j) {
    $aktivitas[] = [
        'dot'   => 'yellow',
        'title' => 'Jadwal ' . $j['nama_program'] . ' · ' . $j['nama_tentor'],
        'meta'  => formatHariTanggalIndo($j['hari'], true, false) . ' · ' . formatJam($j['jam']),
    ];
}
$aktivitas = array_slice($aktivitas, 0, 5);

$pageTitle = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Dashboard Admin</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-6 col-xl-3">
    <div class="sip-stat-card">
      <div class="sip-stat-value"><?= $totalSiswa ?></div>
      <p class="sip-stat-label">Total siswa</p>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sip-stat-card">
      <div class="sip-stat-value"><?= $totalTentor ?></div>
      <p class="sip-stat-label">Tentor</p>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sip-stat-card">
      <div class="sip-stat-value"><?= $totalProgram ?></div>
      <p class="sip-stat-label">Program</p>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sip-stat-card">
      <div class="sip-stat-value"><?= $totalJadwal ?></div>
      <p class="sip-stat-label">Jadwal</p>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="sip-card h-100">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h3 class="sip-section-title mb-0">Jadwal terdekat</h3>
        <a href="jadwal.php" class="text-decoration-none small fw-semibold" style="color:var(--sip-red);">Lihat semua</a>
      </div>

      <?php if (empty($jadwalTerdekat)): ?>
        <p class="text-muted mb-0 py-3">Belum ada jadwal bimbingan yang tercatat di database.</p>
      <?php else: ?>
        <?php foreach ($jadwalTerdekat as $row): ?>
          <div class="sip-list-row">
            <div class="text-muted" style="min-width:140px;">
              <?= e(formatHariTanggalIndo($row['hari'], true, false)) ?>
            </div>
            <div class="text-muted" style="min-width:70px;">
              <?= e(formatJam($row['jam'])) ?>
            </div>
            <div class="fw-semibold text-dark text-end flex-grow-1">
              <?= e($row['nama_program']) ?> · <?= e($row['jenjang']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="sip-card h-100">
      <h3 class="sip-section-title">Aktivitas</h3>

      <?php if (empty($aktivitas)): ?>
        <p class="text-muted mb-0 py-3">Belum ada aktivitas nilai atau jadwal terbaru.</p>
      <?php else: ?>
        <?php foreach ($aktivitas as $act): ?>
          <div class="sip-activity-item">
            <span class="sip-dot <?= $act['dot'] === 'yellow' ? 'sip-dot-yellow' : 'sip-dot-red' ?>"></span>
            <div>
              <div class="fw-medium text-dark" style="font-size:14px;"><?= e($act['title']) ?></div>
              <div class="text-muted" style="font-size:12.5px;"><?= e($act['meta']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
