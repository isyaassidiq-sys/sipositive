<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Program.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$programObj = new Program($db);

$id      = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit  = $id > 0;
$program = null;

if ($isEdit) {
    $program = $programObj->findById($id);
    if (!$program) {
        redirectWithFlash($auth, 'program.php', 'error', 'Data program tidak ditemukan.');
    }
}

$errors   = [];
$formData = [
    'nama_program' => $program['nama_program'] ?? '',
    'jenjang'      => $program['jenjang'] ?? '',
    'durasi'       => $program['durasi'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $formData['nama_program'] = trim($_POST['nama_program'] ?? '');
        $formData['jenjang']      = trim($_POST['jenjang'] ?? '');
        $formData['durasi']       = trim($_POST['durasi'] ?? '');

        if ($formData['nama_program'] === '') {
            $errors[] = 'Nama program wajib diisi.';
        } elseif (mb_strlen($formData['nama_program']) > 50) {
            $errors[] = 'Nama program maksimal 50 karakter.';
        }

        if ($formData['jenjang'] === '') {
            $errors[] = 'Jenjang wajib diisi.';
        } elseif (mb_strlen($formData['jenjang']) > 50) {
            $errors[] = 'Jenjang maksimal 50 karakter.';
        }

        if ($formData['durasi'] === '') {
            $errors[] = 'Durasi wajib diisi.';
        } elseif (mb_strlen($formData['durasi']) > 50) {
            $errors[] = 'Durasi maksimal 50 karakter.';
        }

        if (empty($errors)) {
            try {
                if ($isEdit) {
                    $programObj->update($id, $formData);
                    redirectWithFlash($auth, 'program.php', 'success', 'Data program berhasil diperbarui.');
                } else {
                    $programObj->create($formData);
                    redirectWithFlash($auth, 'program.php', 'success', 'Program baru berhasil ditambahkan.');
                }
            } catch (PDOException $ex) {
                $errors[] = 'Gagal menyimpan program: ' . $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Form Program';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title"><?= $isEdit ? 'Edit Program' : 'Form Program' ?></h2>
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

  <form method="POST" action="program_form.php<?= $isEdit ? '?id=' . $id : '' ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($auth->getCsrfToken()) ?>">

    <div class="row g-4">
      <div class="col-md-6">
        <label for="nama_program" class="form-label sip-form-label">Nama program <span class="req">*</span></label>
        <input
          type="text"
          id="nama_program"
          name="nama_program"
          class="form-control sip-form-control"
          placeholder="Contoh: SD"
          maxlength="50"
          value="<?= e($formData['nama_program']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="jenjang" class="form-label sip-form-label">Jenjang <span class="req">*</span></label>
        <input
          type="text"
          id="jenjang"
          name="jenjang"
          class="form-control sip-form-control"
          placeholder="Contoh: Sekolah Dasar / Reguler"
          maxlength="50"
          value="<?= e($formData['jenjang']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="durasi" class="form-label sip-form-label">Durasi <span class="req">*</span></label>
        <input
          type="text"
          id="durasi"
          name="durasi"
          class="form-control sip-form-control"
          placeholder="Contoh: 60 menit · 10x"
          maxlength="50"
          value="<?= e($formData['durasi']) ?>"
          required
        >
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 pt-2">
      <a href="program.php" class="btn btn-sip-outline">Batal</a>
      <button type="submit" class="btn btn-sip-primary">Simpan program</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
