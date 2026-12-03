
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

$siswaObj = new Siswa($db);

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;
$siswa  = null;

if ($isEdit) {
    $siswa = $siswaObj->findById($id);

    if (!$siswa) {
        redirectWithFlash($auth, 'siswa.php', 'error', 'Data siswa tidak ditemukan.');
    }
}

$errors = [];

$formData = [
    'nama_siswa'    => $siswa['nama_siswa'] ?? '',
    'kelas'         => $siswa['kelas'] ?? '',
    'program_bimbel'=> $siswa['program_bimbel'] ?? 'Reguler',
    'no_hp'         => isset($siswa['no_hp']) ? formatNoHp($siswa['no_hp']) : '',
    'alamat'        => $siswa['alamat'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {

        $formData['nama_siswa'] = trim($_POST['nama_siswa'] ?? '');
        $formData['kelas'] = trim($_POST['kelas'] ?? '');
        $formData['program_bimbel'] = trim($_POST['program_bimbel'] ?? '');
        $formData['no_hp'] = trim($_POST['no_hp'] ?? '');
        $formData['alamat'] = trim($_POST['alamat'] ?? '');

        // Validasi nama siswa
        if ($formData['nama_siswa'] === '') {
            $errors[] = 'Nama siswa wajib diisi.';
        } elseif (mb_strlen($formData['nama_siswa']) > 50) {
            $errors[] = 'Nama siswa maksimal 50 karakter.';
        }

        // Validasi kelas
        if ($formData['kelas'] === '') {
            $errors[] = 'Kelas wajib diisi.';
        } elseif (mb_strlen($formData['kelas']) > 50) {
            $errors[] = 'Kelas maksimal 50 karakter.';
        }

        // Validasi program bimbel
        if (!in_array($formData['program_bimbel'], ['Reguler', 'Privat'], true)) {
            $errors[] = 'Silakan pilih program bimbel yang valid.';
        }

        // Validasi nomor HP
        $hpCheck = parseAndValidateNoHp($formData['no_hp']);

        if (!$hpCheck['valid']) {
            $errors[] = $hpCheck['error'];
        } elseif (strlen($hpCheck['value']) > 15) {
            $errors[] = 'Nomor HP maksimal 15 digit.';
        }

        // Validasi alamat
        if ($formData['alamat'] === '') {
            $errors[] = 'Alamat wajib diisi.';
        } elseif (mb_strlen($formData['alamat']) > 100) {
            $errors[] = 'Alamat maksimal 100 karakter.';
        }

        // Simpan data
        if (empty($errors)) {
            try {

                $payload = [
                    'nama_siswa'     => $formData['nama_siswa'],
                    'kelas'          => $formData['kelas'],
                    'program_bimbel' => $formData['program_bimbel'],
                    'no_hp'          => $hpCheck['value'],
                    'alamat'         => $formData['alamat'],
                ];

                if ($isEdit) {
                    $siswaObj->update($id, $payload);

                    redirectWithFlash(
                        $auth,
                        'siswa.php',
                        'success',
                        'Data siswa berhasil diperbarui.'
                    );

                } else {
                    $siswaObj->create($payload);

                    redirectWithFlash(
                        $auth,
                        'siswa.php',
                        'success',
                        'Data siswa baru berhasil ditambahkan.'
                    );
                }

            } catch (PDOException $ex) {
                $errors[] = 'Gagal menyimpan data siswa ke database: ' . $ex->getMessage();
            } catch (InvalidArgumentException $ex) {
                $errors[] = $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Form Siswa';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">
      <?= $isEdit ? 'Edit Siswa' : 'Form Siswa' ?>
    </h2>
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

  <form method="POST"
        action="siswa_form.php<?= $isEdit ? '?id=' . $id : '' ?>"
        novalidate>

    <input
      type="hidden"
      name="csrf_token"
      value="<?= e($auth->getCsrfToken()) ?>"
    >

    <div class="row g-4">

      <!-- Nama Siswa -->
      <div class="col-md-6">
        <label for="nama_siswa" class="form-label sip-form-label">
          Nama siswa <span class="req">*</span>
        </label>

        <input
          type="text"
          id="nama_siswa"
          name="nama_siswa"
          class="form-control sip-form-control"
          placeholder="Contoh: Alya Putri"
          maxlength="50"
          value="<?= e($formData['nama_siswa']) ?>"
          required
        >
      </div>

      <!-- Kelas -->
      <div class="col-md-6">
        <label for="kelas" class="form-label sip-form-label">
          Kelas <span class="req">*</span>
        </label>

        <input
          type="text"
          id="kelas"
          name="kelas"
          class="form-control sip-form-control"
          placeholder="Contoh: VI-A"
          maxlength="50"
          value="<?= e($formData['kelas']) ?>"
          required
        >
      </div>

      <!-- Program Bimbel -->
      <div class="col-md-6">
        <label for="program_bimbel" class="form-label sip-form-label">
          Program Bimbel <span class="req">*</span>
        </label>

        <select
          id="program_bimbel"
          name="program_bimbel"
          class="form-select sip-form-control"
          required
        >
          <option value="">-- Pilih Program Bimbel --</option>

          <option
            value="Reguler"
            <?= $formData['program_bimbel'] === 'Reguler' ? 'selected' : '' ?>
          >
            Reguler
          </option>

          <option
            value="Privat"
            <?= $formData['program_bimbel'] === 'Privat' ? 'selected' : '' ?>
          >
            Privat
          </option>
        </select>

        <div class="form-text text-muted">
          Pilih jenis program bimbingan belajar siswa.
        </div>
      </div>

      <!-- Nomor HP -->
      <div class="col-md-6">
        <label for="no_hp" class="form-label sip-form-label">
          No. WhatsApp <span class="req">*</span>
        </label>

        <input
          type="tel"
          id="no_hp"
          name="no_hp"
          class="form-control sip-form-control"
          placeholder="Contoh: 081234567890"
          maxlength="15"
          inputmode="numeric"
          value="<?= e($formData['no_hp']) ?>"
          required
        >

        <div class="form-text text-muted">
          Masukkan nomor HP berupa angka, maksimal 15 digit.
        </div>
      </div>

      <!-- Alamat -->
      <div class="col-md-6">
        <label for="alamat" class="form-label sip-form-label">
          Alamat <span class="req">*</span>
        </label>

        <input
          type="text"
          id="alamat"
          name="alamat"
          class="form-control sip-form-control"
          placeholder="Contoh: Jl. Melati No. 8"
          maxlength="100"
          value="<?= e($formData['alamat']) ?>"
          required
        >
      </div>

    </div>

    <!-- Tombol -->
    <div class="d-flex justify-content-end gap-2 mt-4 pt-2">

      <a href="siswa.php" class="btn btn-sip-outline">
        Batal
      </a>

      <button type="submit" class="btn btn-sip-primary">
        <?= $isEdit ? 'Perbarui siswa' : 'Simpan siswa' ?>
      </button>

    </div>

  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
