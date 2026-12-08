<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$siswaObj = new Siswa($db);

$search      = trim($_GET['q'] ?? '');
$kelasFilter = trim($_GET['kelas'] ?? '');

$daftarSiswa = $siswaObj->getAll($search, $kelasFilter);
$kelasList   = $siswaObj->getDistinctKelas();

$pageTitle = 'Data Siswa';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Data Siswa</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
  <a href="siswa_form.php" class="btn btn-sip-primary">Tambah data</a>
</div>

<div class="sip-card">
  <form method="GET" action="siswa.php" class="row g-2 align-items-center">
    <div class="col-md-7">
      <input
        type="text"
        name="q"
        class="form-control sip-search-input"
        placeholder="Cari data siswa (nama, kelas, no HP, alamat)..."
        value="<?= e($search) ?>"
      >
    </div>
    <div class="col-md-3">
      <select name="kelas" class="form-select sip-filter-select" onchange="this.form.submit()">
        <option value="">Semua Kelas</option>
        <?php foreach ($kelasList as $kls): ?>
          <option value="<?= e($kls) ?>" <?= $kelasFilter === $kls ? 'selected' : '' ?>><?= e($kls) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-sip-outline w-100">Cari</button>
      <?php if ($search !== '' || $kelasFilter !== ''): ?>
        <a href="siswa.php" class="btn btn-sip-outline" title="Reset Filter">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive sip-table-mobile-wrap">
    <table class="sip-table sip-table-pastel sip-table-mobile" role="table" aria-label="Data siswa">
      <thead role="rowgroup">
        <tr role="row">
          <th scope="col" role="columnheader" style="width:90px;">ID</th>
          <th scope="col" role="columnheader">Nama siswa</th>
          <th scope="col" role="columnheader">Kelas</th>
          <th scope="col" role="columnheader">No. WhatsApp</th>
          <th scope="col" role="columnheader">Alamat</th>
          <th scope="col" role="columnheader" style="width:90px;text-align:center;">Aksi</th>
        </tr>
      </thead>
      <tbody role="rowgroup">
        <?php if (empty($daftarSiswa)): ?>
          <tr role="row">
            <td role="cell" colspan="6" class="text-center text-muted py-4">
              <?= ($search !== '' || $kelasFilter !== '') ? 'Data siswa tidak ditemukan untuk pencarian/filter tersebut.' : 'Belum ada data siswa. Klik "Tambah data" untuk menambahkan.' ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($daftarSiswa as $row): ?>
            <tr class="sip-table-record" role="row">
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">ID</span>
                <?= e(formatKodeId((int) $row['id_siswa'])) ?>
              </td>
              <td class="fw-semibold text-dark" role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Nama siswa</span>
                <?= e($row['nama_siswa']) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Kelas</span>
                <?= e($row['kelas']) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">No. WhatsApp</span>
                <?= e(formatNoHp($row['no_hp'])) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Alamat</span>
                <?= e($row['alamat']) ?>
              </td>
              <td class="text-center sip-table-record-action" role="cell">
                <div class="dropdown">
                  <button class="sip-dots-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu aksi untuk <?= e($row['nama_siswa']) ?>">
                    <span class="sip-table-action-icon" aria-hidden="true">&bull;&bull;&bull;</span>
                    <span class="sip-table-field-label" aria-hidden="true">Aksi</span>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:12px;">
                    <li>
                      <a class="dropdown-item py-2" href="siswa_detail.php?id=<?= (int) $row['id_siswa'] ?>">Detail &amp; Nilai</a>
                    </li>
                    <li>
                      <a class="dropdown-item py-2" href="siswa_form.php?id=<?= (int) $row['id_siswa'] ?>">Edit</a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                      <button
                        type="button"
                        class="dropdown-item py-2 text-danger"
                        data-delete-action="siswa_hapus.php"
                        data-delete-id="<?= (int) $row['id_siswa'] ?>"
                        data-delete-label="<?= e($row['nama_siswa']) ?>"
                      >
                        Hapus
                      </button>
                    </li>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
