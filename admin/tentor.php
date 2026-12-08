<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$tentorObj = new Tentor($db);
$search    = trim($_GET['q'] ?? '');

$daftarTentor = $tentorObj->getAll($search);

$pageTitle = 'Data Tentor';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">Data Tentor</h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
  <a href="tentor_form.php" class="btn btn-sip-primary">Tambah data</a>
</div>

<div class="sip-card">
  <form method="GET" action="tentor.php" class="row g-2 align-items-center">
    <div class="col-md-10">
      <input
        type="text"
        name="q"
        class="form-control sip-search-input"
        placeholder="Cari data tentor (nama, username akun, no HP, alamat)..."
        value="<?= e($search) ?>"
      >
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-sip-outline w-100">Cari</button>
      <?php if ($search !== ''): ?>
        <a href="tentor.php" class="btn btn-sip-outline" title="Reset">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive sip-table-mobile-wrap">
    <table class="sip-table sip-table-pastel sip-table-mobile" role="table" aria-label="Data Tentor">
      <thead role="rowgroup">
        <tr role="row">
          <th scope="col" role="columnheader" style="width:90px;">ID</th>
          <th scope="col" role="columnheader">Nama Tentor</th>
          <th scope="col" role="columnheader">Akun</th>
          <th scope="col" role="columnheader">No. HP</th>
          <th scope="col" role="columnheader">Status</th>
          <th scope="col" role="columnheader" style="width:90px;text-align:center;">Aksi</th>
        </tr>
      </thead>
      <tbody role="rowgroup">
        <?php if (empty($daftarTentor)): ?>
          <tr role="row">
            <td role="cell" colspan="6" class="text-center text-muted py-4">
              <?= $search !== '' ? 'Data tentor tidak ditemukan untuk pencarian tersebut.' : 'Belum ada data tentor. Klik "Tambah data" untuk menambahkan.' ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($daftarTentor as $row): ?>
            <tr class="sip-table-record" role="row">
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">ID</span>
                <?= e(formatKodeId((int) $row['id_tentor'])) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Nama Tentor</span>
                <div class="fw-semibold text-dark"><?= e($row['nama_tentor']) ?></div>
                <div class="text-muted small"><?= e($row['alamat']) ?></div>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Akun</span>
                @<?= e($row['username']) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">No. HP</span>
                <?= e(formatNoHp($row['no_hp'])) ?>
              </td>
              <td role="cell">
                <span class="sip-table-field-label" aria-hidden="true">Status</span>
                <span class="sip-status-badge">Aktif</span>
              </td>
              <td class="text-center sip-table-record-action" role="cell">
                <div class="dropdown">
                  <button class="sip-dots-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu aksi untuk <?= e($row['nama_tentor']) ?>">
                    <span class="sip-table-action-icon" aria-hidden="true">&bull;&bull;&bull;</span>
                    <span class="sip-table-field-label" aria-hidden="true">Aksi</span>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:12px;">
                    <li>
                      <a class="dropdown-item py-2" href="tentor_detail.php?id=<?= (int) $row['id_tentor'] ?>">Detail &amp; Jadwal</a>
                    </li>
                    <li>
                      <a class="dropdown-item py-2" href="tentor_form.php?id=<?= (int) $row['id_tentor'] ?>">Edit</a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                      <button
                        type="button"
                        class="dropdown-item py-2 text-danger"
                        data-delete-action="tentor_hapus.php"
                        data-delete-id="<?= (int) $row['id_tentor'] ?>"
                        data-delete-label="<?= e($row['nama_tentor']) ?>"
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
