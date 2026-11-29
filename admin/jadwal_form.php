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

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;
$jadwal = null;

if ($isEdit) {
    $jadwal = $jadwalObj->findById($id);
    if (!$jadwal) {
        redirectWithFlash($auth, 'jadwal.php', 'error', 'Data jadwal tidak ditemukan.');
    }
}

$tentorList  = $tentorObj->getDropdownList();
$programList = $programObj->getDropdownList();

$errors   = [];
$formData = [
    'id_tentor'  => isset($jadwal['id_tentor']) ? (string) $jadwal['id_tentor'] : '',
    'id_program' => isset($jadwal['id_program']) ? (string) $jadwal['id_program'] : '',
    'tanggal'    => isset($jadwal['hari']) ? date('Y-m-d', strtotime($jadwal['hari'])) : date('Y-m-d'),
    'jam'        => isset($jadwal['jam']) ? date('H:i', strtotime($jadwal['jam'])) : '15:30',
    'lokasi'     => $jadwal['lokasi'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $formData['id_tentor']  = trim($_POST['id_tentor'] ?? '');
        $formData['id_program'] = trim($_POST['id_program'] ?? '');
        $formData['tanggal']    = trim($_POST['tanggal'] ?? '');
        $formData['jam']        = trim($_POST['jam'] ?? '');
        $formData['lokasi']     = trim($_POST['lokasi'] ?? '');

        if ((int) $formData['id_tentor'] <= 0 || !$tentorObj->findById((int) $formData['id_tentor'])) {
            $errors[] = 'Tentor wajib dipilih.';
        }

        if ((int) $formData['id_program'] <= 0 || !$programObj->findById((int) $formData['id_program'])) {
            $errors[] = 'Program wajib dipilih.';
        }

        $dateObj = DateTime::createFromFormat('Y-m-d', $formData['tanggal']);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $formData['tanggal']) {
            $errors[] = 'Hari / tanggal tidak valid.';
        }

        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $formData['jam'])) {
            $errors[] = 'Format jam tidak valid (contoh: 15:30).';
        }

        if ($formData['lokasi'] === '') {
            $errors[] = 'Lokasi wajib diisi.';
        } elseif (mb_strlen($formData['lokasi']) > 100) {
            $errors[] = 'Lokasi maksimal 100 karakter.';
        }

        if (empty($errors)) {
            try {
                if ($isEdit) {
                    $jadwalObj->update($id, $formData);
                    redirectWithFlash($auth, 'jadwal.php', 'success', 'Jadwal berhasil diperbarui.');
                } else {
                    $jadwalObj->create($formData);
                    redirectWithFlash($auth, 'jadwal.php', 'success', 'Jadwal baru berhasil dibuat.');
                }
            } catch (PDOException $ex) {
                $errors[] = 'Gagal menyimpan jadwal: ' . $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Form Jadwal';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title"><?= $isEdit ? 'Edit Jadwal' : 'Form Jadwal' ?></h2>
    <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
  </div>
</div>

<div class="sip-card">
  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 mb-4" style="border-radius:12px;">
      <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="jadwal_form.php<?= $isEdit ? '?id=' . $id : '' ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($auth->getCsrfToken()) ?>">

    <div class="row g-4">
      <div class="col-md-6">
        <label for="id_tentor" class="form-label sip-form-label">Tentor <span class="req">*</span></label>
        <select id="id_tentor" name="id_tentor" class="form-select sip-form-select" required>
          <option value="">Pilih tentor</option>
          <?php foreach ($tentorList as $t): ?>
            <option value="<?= (int) $t['id_tentor'] ?>" <?= $formData['id_tentor'] === (string) $t['id_tentor'] ? 'selected' : '' ?>>
              <?= e($t['nama_tentor']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label for="id_program" class="form-label sip-form-label">Program <span class="req">*</span></label>
        <select id="id_program" name="id_program" class="form-select sip-form-select" required>
          <option value="">Pilih program</option>
          <?php foreach ($programList as $p): ?>
            <option value="<?= (int) $p['id_program'] ?>" <?= $formData['id_program'] === (string) $p['id_program'] ? 'selected' : '' ?>>
              <?= e($p['nama_program']) ?> &middot; <?= e($p['jenjang']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label for="tanggal" class="form-label sip-form-label">Hari / tanggal <span class="req">*</span></label>
        <input
          type="date"
          id="tanggal"
          name="tanggal"
          class="form-control sip-form-control"
          value="<?= e($formData['tanggal']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="jam" class="form-label sip-form-label">Jam <span class="req">*</span></label>
        <input
          type="time"
          id="jam"
          name="jam"
          class="form-control sip-form-control"
          value="<?= e($formData['jam']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="lokasi" class="form-label sip-form-label">Lokasi <span class="req">*</span></label>
        <input
          type="text"
          id="lokasi"
          name="lokasi"
          class="form-control sip-form-control"
          placeholder="Contoh: Ruang A"
          maxlength="100"
          value="<?= e($formData['lokasi']) ?>"
          required
        >
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 pt-2">
      <a href="jadwal.php" class="btn btn-sip-outline">Batal</a>
      <button type="submit" class="btn btn-sip-primary">Simpan jadwal</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
