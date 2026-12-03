<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../classes/Akun.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$tentorObj = new Tentor($db);
$akunObj   = new Akun($db);

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;
$tentor = null;

if ($isEdit) {
    $tentor = $tentorObj->findById($id);
    if (!$tentor) {
        redirectWithFlash($auth, 'tentor.php', 'error', 'Data tentor tidak ditemukan.');
    }
}

$akunTersedia = $akunObj->getTentorAccounts($tentor['id_akun'] ?? null);

$errors   = [];
$formData = [
    'id_akun'      => isset($tentor['id_akun']) ? (string) $tentor['id_akun'] : '',
    'nama_tentor'  => $tentor['nama_tentor'] ?? '',
    'no_hp'        => isset($tentor['no_hp']) ? formatNoHp($tentor['no_hp']) : '',
    'alamat'       => $tentor['alamat'] ?? '',
    'new_username' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $formData['id_akun']      = trim($_POST['id_akun'] ?? '');
        $formData['nama_tentor']  = trim($_POST['nama_tentor'] ?? '');
        $formData['no_hp']        = trim($_POST['no_hp'] ?? '');
        $formData['alamat']       = trim($_POST['alamat'] ?? '');
        $formData['new_username'] = trim($_POST['new_username'] ?? '');
        $newPassword              = $_POST['new_password'] ?? '';

        if ($formData['id_akun'] === '') {
            $errors[] = 'Akun tentor wajib dipilih.';
        } elseif ($formData['id_akun'] === 'new') {
            if ($formData['new_username'] === '') {
                $errors[] = 'Username akun baru wajib diisi.';
            } elseif (mb_strlen($formData['new_username']) > 50) {
                $errors[] = 'Username maksimal 50 karakter.';
            } elseif ($akunObj->existsUsername($formData['new_username'])) {
                $errors[] = 'Username "' . $formData['new_username'] . '" sudah terdaftar. Gunakan username lain.';
            }
            if (strlen($newPassword) < 6) {
                $errors[] = 'Password akun baru minimal 6 karakter.';
            }
        } else {
            $selectedAkun = $akunObj->findById((int) $formData['id_akun']);
            if (!$selectedAkun || strtolower($selectedAkun['role']) !== 'tentor') {
                $errors[] = 'Akun yang dipilih tidak valid atau bukan role tentor.';
            }
        }

        if ($formData['nama_tentor'] === '') {
            $errors[] = 'Nama tentor wajib diisi.';
        } elseif (mb_strlen($formData['nama_tentor']) > 50) {
            $errors[] = 'Nama tentor maksimal 50 karakter.';
        }

        $hpCheck = parseAndValidateNoHp($formData['no_hp']);
        if (!$hpCheck['valid']) {
            $errors[] = $hpCheck['error'];
        }

        if ($formData['alamat'] === '') {
            $errors[] = 'Alamat wajib diisi.';
        } elseif (mb_strlen($formData['alamat']) > 100) {
            $errors[] = 'Alamat maksimal 100 karakter.';
        }

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $idAkunFinal = 0;
                if ($formData['id_akun'] === 'new') {
                    $idAkunFinal = $akunObj->create($formData['new_username'], $newPassword, 'tentor');
                } else {
                    $idAkunFinal = (int) $formData['id_akun'];
                }

                $payload = [
                    'id_akun'     => $idAkunFinal,
                    'nama_tentor' => $formData['nama_tentor'],
                    'no_hp'       => $hpCheck['value'],
                    'alamat'      => $formData['alamat'],
                ];

                if ($isEdit) {
                    $tentorObj->update($id, $payload);
                    $db->commit();
                    redirectWithFlash($auth, 'tentor.php', 'success', 'Data tentor berhasil diperbarui.');
                } else {
                    $tentorObj->create($payload);
                    $db->commit();
                    redirectWithFlash($auth, 'tentor.php', 'success', 'Data tentor baru berhasil ditambahkan.');
                }
            } catch (PDOException $ex) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $errors[] = 'Gagal menyimpan data tentor: ' . $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Form Tentor';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title"><?= $isEdit ? 'Edit Tentor' : 'Form Tentor' ?></h2>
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

  <form method="POST" action="tentor_form.php<?= $isEdit ? '?id=' . $id : '' ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($auth->getCsrfToken()) ?>">

    <div class="row g-4">
      <div class="col-md-6">
        <label for="id_akun" class="form-label sip-form-label">Akun <span class="req">*</span></label>
        <select id="id_akun" name="id_akun" class="form-select sip-form-select" required>
          <option value="">Pilih akun</option>
          <?php foreach ($akunTersedia as $ak): ?>
            <option value="<?= (int) $ak['id_akun'] ?>" <?= $formData['id_akun'] === (string) $ak['id_akun'] ? 'selected' : '' ?>>
              @<?= e($ak['username']) ?>
            </option>
          <?php endforeach; ?>
          <option value="new" <?= $formData['id_akun'] === 'new' ? 'selected' : '' ?>>+ Buat Akun Tentor Baru</option>
        </select>
      </div>

      <div class="col-md-6">
        <label for="nama_tentor" class="form-label sip-form-label">Nama tentor <span class="req">*</span></label>
        <input
          type="text"
          id="nama_tentor"
          name="nama_tentor"
          class="form-control sip-form-control"
          placeholder="Contoh: Rina Kusuma"
          maxlength="50"
          value="<?= e($formData['nama_tentor']) ?>"
          required
        >
      </div>

      <div class="col-12" id="newAkunSection" style="display:none;">
        <div class="p-3 border rounded-3" style="background:#fafafa;">
          <div class="fw-semibold mb-3 small text-dark">Buat Akun Login Baru untuk Tentor</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="new_username" class="form-label sip-form-label">Username baru <span class="req">*</span></label>
              <input
                type="text"
                id="new_username"
                name="new_username"
                class="form-control sip-form-control"
                placeholder="Contoh: tentor_rina"
                maxlength="50"
                value="<?= e($formData['new_username']) ?>"
              >
            </div>
            <div class="col-md-6">
              <label for="new_password" class="form-label sip-form-label">Password baru <span class="req">*</span></label>
              <input
                type="password"
                id="new_password"
                name="new_password"
                class="form-control sip-form-control"
                placeholder="Minimal 6 karakter"
              >
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <label for="no_hp" class="form-label sip-form-label">No. HP <span class="req">*</span></label>
        <input
          type="text"
          id="no_hp"
          name="no_hp"
          class="form-control sip-form-control"
          placeholder="Contoh: 0813704419"
          value="<?= e($formData['no_hp']) ?>"
          required
        >
        <div class="form-text text-muted">Masukkan angka nomor HP (maks. 10 digit pada tipe kolom INT).</div>
      </div>

      <div class="col-md-6">
        <label for="alamat" class="form-label sip-form-label">Alamat <span class="req">*</span></label>
        <input
          type="text"
          id="alamat"
          name="alamat"
          class="form-control sip-form-control"
          placeholder="Contoh: Jl. Kenanga No. 12"
          maxlength="100"
          value="<?= e($formData['alamat']) ?>"
          required
        >
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 pt-2">
      <a href="tentor.php" class="btn btn-sip-outline">Batal</a>
      <button type="submit" class="btn btn-sip-primary">Simpan tentor</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
