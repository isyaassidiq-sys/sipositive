
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Jadwal.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../classes/Program.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$jadwalObj  = new Jadwal($db);
$tentorObj  = new Tentor($db);
$programObj = new Program($db);

$search        = trim($_GET['q'] ?? '');
$tentorFilter  = isset($_GET['tentor']) ? (int) $_GET['tentor'] : 0;
$programFilter = isset($_GET['program']) ? (int) $_GET['program'] : 0;

$daftarJadwal = $jadwalObj->getAll(
    $search,
    $tentorFilter,
    $programFilter
);

$tentorList  = $tentorObj->getDropdownList();
$programList = $programObj->getDropdownList();

$pageTitle = 'Jadwal';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Jadwal</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>

  <a href="jadwal_form.php" class="btn btn-sip-primary">
    Tambah data
  </a>
</div>

<div class="sip-card">

  <!-- Pencarian dan Filter -->
  <form method="GET" action="jadwal.php"
        class="row g-2 align-items-center mb-3">

    <div class="col-lg-5">
      <input
        type="text"
        name="q"
        class="form-control sip-search-input"
        placeholder="Cari tentor, siswa, mata pelajaran, lokasi..."
        value="<?= e($search) ?>"
      >
    </div>

    <div class="col-md-3 col-lg-3">
      <select
        name="tentor"
        class="form-select sip-filter-select"
        onchange="this.form.submit()"
      >
        <option value="0">Semua Tentor</option>

        <?php foreach ($tentorList as $t): ?>
          <option
            value="<?= (int) $t['id_tentor'] ?>"
            <?= $tentorFilter === (int) $t['id_tentor'] ? 'selected' : '' ?>
          >
            <?= e($t['nama_tentor']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3 col-lg-2">
      <select
        name="program"
        class="form-select sip-filter-select"
        onchange="this.form.submit()"
      >
        <option value="0">Semua Mapel</option>

        <?php foreach ($programList as $p): ?>
          <option
            value="<?= (int) $p['id_program'] ?>"
            <?= $programFilter === (int) $p['id_program'] ? 'selected' : '' ?>
          >
            <?= e($p['nama_program']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3 col-lg-2 d-flex gap-2">
      <button type="submit" class="btn btn-sip-outline w-100">
        Cari
      </button>

      <?php if (
          $search !== '' ||
          $tentorFilter > 0 ||
          $programFilter > 0
      ): ?>
        <a href="jadwal.php"
           class="btn btn-sip-outline"
           title="Reset">
          Reset
        </a>
      <?php endif; ?>
    </div>

  </form>

  <!-- Tabel Jadwal -->
  <div class="table-responsive sip-table-mobile-wrap">

    <table class="sip-table sip-table-pastel sip-table-mobile sip-table-jadwal" role="table" aria-label="Jadwal">

      <thead role="rowgroup">
        <tr role="row">
          <th scope="col" role="columnheader">Hari / Tanggal</th>
          <th scope="col" role="columnheader">Jam</th>
          <th scope="col" role="columnheader">Mata Pelajaran</th>
          <th scope="col" role="columnheader">Layanan</th>
          <th scope="col" role="columnheader">Tentor</th>
          <th scope="col" role="columnheader">Daftar Siswa</th>
          <th scope="col" role="columnheader">Lokasi</th>
          <th scope="col" role="columnheader" style="width:90px;text-align:center;">Aksi</th>
        </tr>
      </thead>

      <tbody role="rowgroup">

        <?php if (empty($daftarJadwal)): ?>

          <tr role="row">
            <td role="cell" colspan="8"
                class="text-center text-muted py-4">

              <?= (
                  $search !== '' ||
                  $tentorFilter > 0 ||
                  $programFilter > 0
              )
                  ? 'Jadwal tidak ditemukan untuk filter tersebut.'
                  : 'Belum ada data jadwal. Klik "Tambah data" untuk membuat jadwal.'
              ?>

            </td>
          </tr>

        <?php else: ?>

          <?php foreach ($daftarJadwal as $row): ?>

            <tr class="sip-table-record" role="row">

              <!-- Hari dan tanggal -->
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Hari / Tanggal</span>
                <?= e(formatHariTanggalIndo($row['hari'], true, false)) ?>
              </td>

              <!-- Jam -->
              <td class="fw-semibold text-dark" role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Jam</span>
                <?= e(formatJam($row['jam'])) ?>
              </td>

              <!-- Mata pelajaran -->
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Mata Pelajaran</span>
                <strong><?= e($row['nama_program']) ?></strong>
                <small class="d-block text-muted">
                  <?= e($row['jenjang']) ?>
                </small>
              </td>

              <!-- Jenis layanan -->
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Layanan</span>
                <?php if (($row['jenis_layanan'] ?? '') === 'Reguler'): ?>

                  <span class="badge bg-primary">
                    Reguler
                  </span>

                <?php elseif (($row['jenis_layanan'] ?? '') === 'Privat'): ?>

                  <span class="badge bg-success">
                    Privat
                  </span>

                <?php else: ?>

                  <span class="text-muted">-</span>

                <?php endif; ?>
              </td>

              <!-- Nama tentor -->
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Tentor</span>
                <?= e($row['nama_tentor']) ?>
              </td>

              <!-- Daftar siswa -->
              <td class="sip-table-students" role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Daftar Siswa</span>

                <?php if (!empty($row['daftar_siswa'])): ?>

                  <div>
                    <?= e($row['daftar_siswa']) ?>
                  </div>

                  <small class="text-muted">
                    <?= (int) $row['jumlah_siswa'] ?>
                    siswa
                    <?php if (($row['jenis_layanan'] ?? '') === 'Reguler'): ?>
                      / 5
                    <?php elseif (($row['jenis_layanan'] ?? '') === 'Privat'): ?>
                      / 2
                    <?php endif; ?>
                  </small>

                <?php else: ?>

                  <span class="text-muted">
                    Belum ada siswa
                  </span>

                <?php endif; ?>

              </td>

              <!-- Lokasi -->
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Lokasi</span>
                <?= e($row['lokasi']) ?>
              </td>

              <!-- Aksi -->
              <td class="text-center sip-table-record-action" role="cell">

                <div class="dropdown">

                  <button
                    class="sip-dots-btn"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Menu aksi untuk <?= e($row['nama_program'] . ' - ' . formatHariTanggalIndo($row['hari'], true, false)) ?>"
                  >
                    <span class="sip-table-action-icon" aria-hidden="true">&bull;&bull;&bull;</span>
                    <span class="sip-table-field-label" aria-hidden="true">Aksi</span>
                  </button>

                  <ul class="dropdown-menu dropdown-menu-end shadow-sm border"
                      style="border-radius:12px;">

                    <li>
                      <a
                        class="dropdown-item py-2"
                        href="jadwal_form.php?id=<?= (int) $row['id_jadwal'] ?>"
                      >
                        Edit
                      </a>
                    </li>

                    <li>
                      <hr class="dropdown-divider my-1">
                    </li>

                    <li>
                      <button
                        type="button"
                        class="dropdown-item py-2 text-danger"
                        data-delete-action="jadwal_hapus.php"
                        data-delete-id="<?= (int) $row['id_jadwal'] ?>"
                        data-delete-label="<?= e($row['nama_program'] . ' - ' . formatHariTanggalIndo($row['hari'], true, false)) ?>"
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
