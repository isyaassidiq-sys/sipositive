<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Program.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$programObj = new Program($db);

$search        = trim($_GET['q'] ?? '');
$jenjangFilter = trim($_GET['jenjang'] ?? '');

$daftarProgram = $programObj->getAll($search, $jenjangFilter);
$jenjangList   = $programObj->getDistinctJenjang();

$pageTitle = 'Program Bimbel';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Program Bimbel</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
  <a href="program_form.php" class="btn btn-sip-primary">Tambah data</a>
</div>

<div class="sip-card">
  <form method="GET" action="program.php" class="row g-2 align-items-center">
    <div class="col-md-7">
      <input
        type="text"
        name="q"
        class="form-control sip-search-input"
        placeholder="Cari program (nama program, jenjang, durasi)..."
        value="<?= e($search) ?>"
      >
    </div>
    <div class="col-md-3">
      <select name="jenjang" class="form-select sip-filter-select" onchange="this.form.submit()">
        <option value="">Semua Jenjang</option>
        <?php foreach ($jenjangList as $jj): ?>
          <option value="<?= e($jj) ?>" <?= $jenjangFilter === $jj ? 'selected' : '' ?>><?= e($jj) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-sip-outline w-100">Cari</button>
      <?php if ($search !== '' || $jenjangFilter !== ''): ?>
        <a href="program.php" class="btn btn-sip-outline" title="Reset">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive sip-table-mobile-wrap">
    <table class="sip-table sip-table-pastel sip-table-mobile" role="table" aria-label="Program Bimbel">
      <thead role="rowgroup">
        <tr role="row">
          <th scope="col" role="columnheader" style="width:90px;">ID</th>
          <th scope="col" role="columnheader">Program</th>
          <th scope="col" role="columnheader">Jenjang</th>
          <th scope="col" role="columnheader">Durasi</th>
          <th scope="col" role="columnheader" style="width:90px;text-align:center;">Aksi</th>
        </tr>
      </thead>
      <tbody role="rowgroup">
        <?php if (empty($daftarProgram)): ?>
          <tr role="row">
            <td role="cell" colspan="5" class="text-center text-muted py-4">
              <?= ($search !== '' || $jenjangFilter !== '') ? 'Program bimbingan tidak ditemukan.' : 'Belum ada data program. Klik "Tambah data" untuk menambahkan.' ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($daftarProgram as $row): ?>
            <tr class="sip-table-record" role="row">
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">ID</span>
                <?= e(formatKodeId((int) $row['id_program'])) ?>
              </td>
              <td class="fw-semibold text-dark" role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Program</span>
                <?= e($row['nama_program']) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Jenjang</span>
                <?= e($row['jenjang']) ?>
              </td>
              <td class="fw-semibold text-dark" role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Durasi</span>
                <?= e($row['durasi']) ?>
              </td>
              <td class="text-center sip-table-record-action" role="cell">
                <div class="dropdown">
                  <button class="sip-dots-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu aksi untuk <?= e($row['nama_program']) ?>">
                    <span class="sip-table-action-icon" aria-hidden="true">&bull;&bull;&bull;</span>
                    <span class="sip-table-field-label" aria-hidden="true">Aksi</span>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:12px;">
                    <li>
                      <a class="dropdown-item py-2" href="program_form.php?id=<?= (int) $row['id_program'] ?>">Edit</a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                      <button
                        type="button"
                        class="dropdown-item py-2 text-danger"
                        data-delete-action="program_hapus.php"
                        data-delete-id="<?= (int) $row['id_program'] ?>"
                        data-delete-label="<?= e($row['nama_program']) ?>"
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
