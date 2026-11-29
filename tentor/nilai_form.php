<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('tentor');

$nilaiObj = new Nilai($db);
$siswaObj = new Siswa($db);

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;
$nilai  = null;

if ($isEdit) {
    $nilai = $nilaiObj->findById($id);
    if (!$nilai) {
        redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'Data nilai tidak ditemukan.');
    }
}

$siswaList = $siswaObj->getDropdownList();

$errors   = [];
$formData = [
    'id_siswa'           => isset($nilai['id_siswa']) ? (string) $nilai['id_siswa'] : '',
    'mata_pelajaran'     => $nilai['mata_pelajaran'] ?? '',
    'tanggal_penilaian'  => $nilai['tanggal_penilaian'] ?? date('Y-m-d'),
    'nilai_angka'        => isset($nilai['nilai_angka']) ? (string) $nilai['nilai_angka'] : '',
    'nilai_huruf'        => $nilai['nilai_huruf'] ?? '',
    'deskripsi_evaluasi' => $nilai['deskripsi_evaluasi'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $formData['id_siswa']           = trim($_POST['id_siswa'] ?? '');
        $formData['mata_pelajaran']     = trim($_POST['mata_pelajaran'] ?? '');
        $formData['tanggal_penilaian']  = trim($_POST['tanggal_penilaian'] ?? '');
        $formData['nilai_angka']        = trim($_POST['nilai_angka'] ?? '');
        $formData['nilai_huruf']        = strtoupper(trim($_POST['nilai_huruf'] ?? ''));
        $formData['deskripsi_evaluasi'] = trim($_POST['deskripsi_evaluasi'] ?? '');

        if ((int) $formData['id_siswa'] <= 0 || !$siswaObj->findById((int) $formData['id_siswa'])) {
            $errors[] = 'Siswa wajib dipilih.';
        }

        if ($formData['mata_pelajaran'] === '') {
            $errors[] = 'Mata pelajaran wajib diisi.';
        } elseif (mb_strlen($formData['mata_pelajaran']) > 100) {
            $errors[] = 'Mata pelajaran maksimal 100 karakter.';
        }

        $dateObj = DateTime::createFromFormat('Y-m-d', $formData['tanggal_penilaian']);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $formData['tanggal_penilaian']) {
            $errors[] = 'Tanggal penilaian tidak valid.';
        }

        if ($formData['nilai_angka'] === '' || !is_numeric($formData['nilai_angka'])) {
            $errors[] = 'Nilai angka wajib diisi dengan bilangan bulat.';
        } else {
            $angkaInt = (int) $formData['nilai_angka'];
            if ($angkaInt < 0 || $angkaInt > 100) {
                $errors[] = 'Nilai angka harus berada di antara 0 sampai 100.';
            }
        }

        if ($formData['nilai_huruf'] === '') {
            $errors[] = 'Nilai huruf wajib diisi.';
        } elseif (mb_strlen($formData['nilai_huruf']) > 5) {
            $errors[] = 'Nilai huruf maksimal 5 karakter.';
        }

        if ($formData['deskripsi_evaluasi'] === '') {
            $errors[] = 'Deskripsi evaluasi wajib diisi.';
        }

        if (empty($errors)) {
            try {
                if ($isEdit) {
                    $nilaiObj->update($id, $formData);
                    redirectWithFlash($auth, 'riwayat_nilai.php', 'success', 'Nilai dan evaluasi berhasil diperbarui.');
                } else {
                    $nilaiObj->create($formData);
                    redirectWithFlash($auth, 'riwayat_nilai.php', 'success', 'Nilai dan evaluasi berhasil disimpan.');
                }
            } catch (PDOException $ex) {
                $errors[] = 'Gagal menyimpan nilai: ' . $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Form Nilai & Evaluasi';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title"><?= $isEdit ? 'Edit Nilai & Evaluasi' : 'Form Nilai & Evaluasi' ?></h2>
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

  <form method="POST" action="nilai_form.php<?= $isEdit ? '?id=' . $id : '' ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($auth->getCsrfToken()) ?>">

    <div class="row g-4">
      <div class="col-md-6">
        <label for="id_siswa" class="form-label sip-form-label">Siswa <span class="req">*</span></label>
        <select id="id_siswa" name="id_siswa" class="form-select sip-form-select" required>
          <option value="">Pilih siswa</option>
          <?php foreach ($siswaList as $s): ?>
            <option value="<?= (int) $s['id_siswa'] ?>" <?= $formData['id_siswa'] === (string) $s['id_siswa'] ? 'selected' : '' ?>>
              <?= e($s['nama_siswa']) ?> (<?= e($s['kelas']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label for="mata_pelajaran" class="form-label sip-form-label">Mata pelajaran <span class="req">*</span></label>
        <input
          type="text"
          id="mata_pelajaran"
          name="mata_pelajaran"
          class="form-control sip-form-control"
          placeholder="Contoh: Matematika"
          maxlength="100"
          value="<?= e($formData['mata_pelajaran']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="tanggal_penilaian" class="form-label sip-form-label">Tanggal penilaian <span class="req">*</span></label>
        <input
          type="date"
          id="tanggal_penilaian"
          name="tanggal_penilaian"
          class="form-control sip-form-control"
          value="<?= e($formData['tanggal_penilaian']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="nilai_angka" class="form-label sip-form-label">Nilai angka <span class="req">*</span></label>
        <input
          type="number"
          id="nilai_angka"
          name="nilai_angka"
          class="form-control sip-form-control"
          placeholder="0 - 100"
          min="0"
          max="100"
          value="<?= e($formData['nilai_angka']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="nilai_huruf" class="form-label sip-form-label">Nilai huruf <span class="req">*</span></label>
        <input
          type="text"
          id="nilai_huruf"
          name="nilai_huruf"
          class="form-control sip-form-control"
          placeholder="Contoh: A, B+, B"
          maxlength="5"
          value="<?= e($formData['nilai_huruf']) ?>"
          required
        >
      </div>

      <div class="col-md-6">
        <label for="deskripsi_evaluasi" class="form-label sip-form-label">Deskripsi evaluasi <span class="req">*</span></label>
        <textarea
          id="deskripsi_evaluasi"
          name="deskripsi_evaluasi"
          class="form-control sip-form-control"
          placeholder="Tuliskan evaluasi perkembangan belajar siswa..."
          required
        ><?= e($formData['deskripsi_evaluasi']) ?></textarea>
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 pt-2">
      <a href="riwayat_nilai.php" class="btn btn-sip-outline">Batal</a>
      <button type="submit" class="btn btn-sip-primary">Simpan evaluasi</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
