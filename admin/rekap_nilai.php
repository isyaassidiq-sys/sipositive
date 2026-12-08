<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$nilaiObj = new Nilai($db);

$search      = trim($_GET['q'] ?? '');
$mapelFilter = trim($_GET['mapel'] ?? '');
$hurufFilter = trim($_GET['huruf'] ?? '');

$daftarNilai = $nilaiObj->getAll($search, $mapelFilter, $hurufFilter);
$mapelList   = $nilaiObj->getDistinctMapel();
$hurufList   = $nilaiObj->getDistinctHuruf();

$pageTitle = 'Rekap Nilai';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Rekap Nilai</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
</div>

<div class="sip-card">
  <form method="GET" action="rekap_nilai.php" class="row g-2 align-items-center">
    <div class="col-lg-5">
      <input
        type="text"
        name="q"
        class="form-control sip-search-input"
        placeholder="Cari data nilai (nama siswa, mata pelajaran, evaluasi)..."
        value="<?= e($search) ?>"
      >
    </div>
    <div class="col-md-4 col-lg-3">
      <select name="mapel" class="form-select sip-filter-select" onchange="this.form.submit()">
        <option value="">Semua Mata Pelajaran</option>
        <?php foreach ($mapelList as $mp): ?>
          <option value="<?= e($mp) ?>" <?= $mapelFilter === $mp ? 'selected' : '' ?>><?= e($mp) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 col-lg-2">
      <select name="huruf" class="form-select sip-filter-select" onchange="this.form.submit()">
        <option value="">Semua Huruf</option>
        <?php foreach ($hurufList as $hr): ?>
          <option value="<?= e($hr) ?>" <?= $hurufFilter === $hr ? 'selected' : '' ?>><?= e($hr) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 col-lg-2 d-flex gap-2">
      <button type="submit" class="btn btn-sip-outline w-100">Cari</button>
      <?php if ($search !== '' || $mapelFilter !== '' || $hurufFilter !== ''): ?>
        <a href="rekap_nilai.php" class="btn btn-sip-outline" title="Reset">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive sip-table-mobile-wrap">
    <table class="sip-table sip-table-pastel sip-table-mobile" role="table" aria-label="Rekap Nilai">
      <thead role="rowgroup">
        <tr role="row">
          <th scope="col" role="columnheader">Siswa</th>
          <th scope="col" role="columnheader">Mata pelajaran</th>
          <th scope="col" role="columnheader">Angka</th>
          <th scope="col" role="columnheader">Huruf</th>
          <th scope="col" role="columnheader">Tanggal</th>
          <th scope="col" role="columnheader" style="width:90px;text-align:center;">Aksi</th>
        </tr>
      </thead>
      <tbody role="rowgroup">
        <?php if (empty($daftarNilai)): ?>
          <tr role="row">
            <td role="cell" colspan="6" class="text-center text-muted py-4">
              <?= ($search !== '' || $mapelFilter !== '' || $hurufFilter !== '') ? 'Data nilai tidak ditemukan untuk filter tersebut.' : 'Belum ada data nilai yang dimasukkan tentor.' ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($daftarNilai as $row): ?>
            <tr class="sip-table-record" role="row">
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Siswa</span>
                <div class="fw-medium text-dark"><?= e($row['nama_siswa']) ?></div>
                <div class="text-muted small">Kelas <?= e($row['kelas']) ?></div>
              </td>
              <td class="fw-semibold text-dark" role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Mata pelajaran</span>
                <?= e($row['mata_pelajaran']) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Angka</span>
                <?= (int) $row['nilai_angka'] ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Huruf</span>
                <?= e($row['nilai_huruf']) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Tanggal</span>
                <?= e(formatHariTanggalIndo($row['tanggal_penilaian'], false, true)) ?>
              </td>
              <td class="text-center sip-table-record-action" role="cell">
                <a href="nilai_detail.php?id=<?= (int) $row['id_nilai'] ?>" class="btn btn-sm btn-sip-outline px-3">Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
