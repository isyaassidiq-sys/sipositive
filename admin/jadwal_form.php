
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
        redirectWithFlash(
            $auth,
            'jadwal.php',
            'error',
            'Data jadwal tidak ditemukan.'
        );
    }
}

$tentorList  = $tentorObj->getDropdownList();
$programList = $programObj->getDropdownList();

// Mengambil data siswa beserta jenis layanan
$stmtSiswa = $db->query(
    'SELECT id_siswa, nama_siswa, kelas, program_bimbel
     FROM siswa
     ORDER BY nama_siswa ASC'
);

$studentList = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);

// Mengambil siswa yang sudah terhubung dengan jadwal
$selectedStudents = $isEdit
    ? $jadwalObj->getStudentIds($id)
    : [];

// Menentukan jenis layanan awal ketika edit
$jenisAwal = 'Reguler';

if (!empty($selectedStudents)) {
    $stmtJenis = $db->prepare(
        'SELECT program_bimbel
         FROM siswa
         WHERE id_siswa = :id'
    );

    $stmtJenis->execute([
        ':id' => $selectedStudents[0]
    ]);

    $jenisAwal = $stmtJenis->fetchColumn() ?: 'Reguler';
}

$errors = [];

$formData = [
    'id_tentor' => isset($jadwal['id_tentor'])
        ? (string) $jadwal['id_tentor'] : '',

    'id_program' => isset($jadwal['id_program'])
        ? (string) $jadwal['id_program'] : '',

    'jenis_layanan' => $jenisAwal,

    'id_siswa' => $selectedStudents,

    'tanggal' => isset($jadwal['hari'])
        ? date('Y-m-d', strtotime($jadwal['hari']))
        : date('Y-m-d'),

    'jam' => isset($jadwal['jam'])
        ? date('H:i', strtotime($jadwal['jam']))
        : '15:30',

    'lokasi' => $jadwal['lokasi'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {

        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';

    } else {

        $formData['id_tentor'] = trim($_POST['id_tentor'] ?? '');
        $formData['id_program'] = trim($_POST['id_program'] ?? '');
        $formData['jenis_layanan'] = trim($_POST['jenis_layanan'] ?? '');
        $formData['tanggal'] = trim($_POST['tanggal'] ?? '');
        $formData['jam'] = trim($_POST['jam'] ?? '');
        $formData['lokasi'] = trim($_POST['lokasi'] ?? '');

        $formData['id_siswa'] = is_array($_POST['id_siswa'] ?? null)
            ? array_values(array_unique(array_map('intval', $_POST['id_siswa'])))
            : [];

        // Validasi tentor
        if (
            (int) $formData['id_tentor'] <= 0 ||
            !$tentorObj->findById((int) $formData['id_tentor'])
        ) {
            $errors[] = 'Tentor wajib dipilih.';
        }

        // Validasi mata pelajaran
        if (
            (int) $formData['id_program'] <= 0 ||
            !$programObj->findById((int) $formData['id_program'])
        ) {
            $errors[] = 'Mata pelajaran wajib dipilih.';
        }

        // Validasi jenis layanan
        if (!in_array(
            $formData['jenis_layanan'],
            ['Reguler', 'Privat'],
            true
        )) {
            $errors[] = 'Jenis layanan wajib dipilih.';
        }

        // Validasi tanggal
        $dateObj = DateTime::createFromFormat(
            'Y-m-d',
            $formData['tanggal']
        );

        if (
            !$dateObj ||
            $dateObj->format('Y-m-d') !== $formData['tanggal']
        ) {
            $errors[] = 'Hari / tanggal tidak valid.';
        }

        // Validasi jam
        if (!preg_match('/^\d{2}:\d{2}$/', $formData['jam'])) {
            $errors[] = 'Format jam tidak valid. Contoh: 15:30.';
        } else {
            [$jam, $menit] = array_map('intval', explode(':', $formData['jam']));

            if ($jam > 23 || $menit > 59) {
                $errors[] = 'Jam tidak valid.';
            }
        }

        // Validasi lokasi
        if ($formData['lokasi'] === '') {
            $errors[] = 'Lokasi wajib diisi.';
        } elseif (mb_strlen($formData['lokasi']) > 100) {
            $errors[] = 'Lokasi maksimal 100 karakter.';
        }

        // Validasi siswa
        if (empty($formData['id_siswa'])) {
            $errors[] = 'Minimal pilih satu siswa.';
        } elseif (in_array(0, $formData['id_siswa'], true)) {
            $errors[] = 'Pilihan siswa tidak valid.';
        }

        if (
            !empty($formData['id_siswa']) &&
            in_array($formData['jenis_layanan'], ['Reguler', 'Privat'], true)
        ) {
            $maksimal = $formData['jenis_layanan'] === 'Reguler' ? 5 : 2;

            if (count($formData['id_siswa']) > $maksimal) {
                $errors[] = "Maksimal {$maksimal} siswa untuk layanan {$formData['jenis_layanan']}.";
            }

            $placeholders = implode(
                ', ',
                array_fill(0, count($formData['id_siswa']), '?')
            );

            $stmtValidasi = $db->prepare(
                "SELECT id_siswa, program_bimbel
                 FROM siswa
                 WHERE id_siswa IN ($placeholders)"
            );

            $stmtValidasi->execute($formData['id_siswa']);

            $siswaTerpilih = $stmtValidasi->fetchAll(PDO::FETCH_ASSOC);

            if (count($siswaTerpilih) !== count($formData['id_siswa'])) {
                $errors[] = 'Ada siswa yang tidak ditemukan.';
            } else {
                foreach ($siswaTerpilih as $s) {
                    if ($s['program_bimbel'] !== $formData['jenis_layanan']) {
                        $errors[] = 'Jenis layanan siswa tidak sesuai dengan pilihan jadwal.';
                        break;
                    }
                }
            }
        }

        // Simpan jadwal
        if (empty($errors)) {

            try {

                if ($isEdit) {

                    $jadwalObj->update($id, $formData);

                    redirectWithFlash(
                        $auth,
                        'jadwal.php',
                        'success',
                        'Jadwal berhasil diperbarui.'
                    );

                } else {

                    $jadwalObj->create($formData);

                    redirectWithFlash(
                        $auth,
                        'jadwal.php',
                        'success',
                        'Jadwal baru berhasil dibuat.'
                    );
                }

            } catch (InvalidArgumentException $ex) {

                $errors[] = $ex->getMessage();

            } catch (PDOException $ex) {

                $errors[] = 'Gagal menyimpan jadwal: ' . $ex->getMessage();

            } catch (Throwable $ex) {

                $errors[] = 'Terjadi kesalahan: ' . $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Form Jadwal';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
  <div>
    <h2 class="sip-page-title">
      <?= $isEdit ? 'Edit Jadwal' : 'Form Jadwal' ?>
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
        action="jadwal_form.php<?= $isEdit ? '?id=' . $id : '' ?>"
        novalidate>

    <input
      type="hidden"
      name="csrf_token"
      value="<?= e($auth->getCsrfToken()) ?>"
    >

    <div class="row g-4">

      <!-- Tentor -->
      <div class="col-md-6">
        <label for="id_tentor" class="form-label sip-form-label">
          Tentor <span class="req">*</span>
        </label>

        <select
          id="id_tentor"
          name="id_tentor"
          class="form-select sip-form-select"
          required
        >
          <option value="">Pilih tentor</option>

          <?php foreach ($tentorList as $t): ?>
            <option
              value="<?= (int) $t['id_tentor'] ?>"
              <?= $formData['id_tentor'] === (string) $t['id_tentor'] ? 'selected' : '' ?>
            >
              <?= e($t['nama_tentor']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Mata Pelajaran -->
      <div class="col-md-6">
        <label for="id_program" class="form-label sip-form-label">
          Mata Pelajaran <span class="req">*</span>
        </label>

        <select
          id="id_program"
          name="id_program"
          class="form-select sip-form-select"
          required
        >
          <option value="">Pilih mata pelajaran</option>

          <?php foreach ($programList as $p): ?>
            <option
              value="<?= (int) $p['id_program'] ?>"
              <?= $formData['id_program'] === (string) $p['id_program'] ? 'selected' : '' ?>
            >
              <?= e($p['nama_program']) ?> &middot; <?= e($p['jenjang']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Jenis Layanan -->
      <div class="col-md-6">
        <label for="jenis_layanan" class="form-label sip-form-label">
          Jenis Layanan <span class="req">*</span>
        </label>

        <select
          id="jenis_layanan"
          name="jenis_layanan"
          class="form-select sip-form-select"
          required
        >
          <option value="Reguler"
            <?= $formData['jenis_layanan'] === 'Reguler' ? 'selected' : '' ?>>
            Reguler (Maksimal 5 siswa)
          </option>

          <option value="Privat"
            <?= $formData['jenis_layanan'] === 'Privat' ? 'selected' : '' ?>>
            Privat (Maksimal 2 siswa)
          </option>
        </select>

        <div class="form-text text-muted">
          Jenis layanan harus sesuai dengan program siswa.
        </div>
      </div>

      <!-- Daftar Siswa -->
      <div class="col-12">

        <label class="form-label sip-form-label">
          Pilih Siswa <span class="req">*</span>
        </label>

        <div class="p-3 rounded-3 border">

          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <strong>Daftar Siswa</strong>
              <div class="form-text">
                Pilih siswa yang mengikuti jadwal ini.
              </div>
            </div>

            <span class="badge bg-primary" id="jumlahTerpilih">
              0 / 5 siswa
            </span>
          </div>

          <?php if (empty($studentList)): ?>

            <div class="alert alert-warning mb-0">
              Belum ada data siswa. Tambahkan siswa terlebih dahulu.
            </div>

          <?php else: ?>

            <?php foreach (['Reguler', 'Privat'] as $jenis): ?>

              <div
                class="kelompok-siswa mb-3"
                data-jenis="<?= e($jenis) ?>"
              >

                <div class="fw-semibold mb-2">
                  Siswa <?= e($jenis) ?>
                </div>

                <?php
                $adaSiswa = false;
                foreach ($studentList as $s):
                    if ($s['program_bimbel'] !== $jenis) {
                        continue;
                    }

                    $adaSiswa = true;
                ?>

                  <label class="d-flex align-items-center gap-2 border rounded-2 p-2 mb-2">
                    <input
                      type="checkbox"
                      class="form-check-input siswa-checkbox"
                      name="id_siswa[]"
                      value="<?= (int) $s['id_siswa'] ?>"
                      data-jenis="<?= e($s['program_bimbel']) ?>"
                      <?= in_array((int) $s['id_siswa'], $formData['id_siswa'], true) ? 'checked' : '' ?>
                    >

                    <span>
                      <strong><?= e($s['nama_siswa']) ?></strong>
                      <small class="text-muted d-block">
                        Kelas <?= e($s['kelas']) ?>
                      </small>
                    </span>
                  </label>

                <?php endforeach; ?>

                <?php if (!$adaSiswa): ?>
                  <div class="text-muted small">
                    Belum ada siswa dengan layanan <?= e($jenis) ?>.
                  </div>
                <?php endif; ?>

              </div>

            <?php endforeach; ?>

          <?php endif; ?>

          <div class="form-text text-muted" id="infoKapasitas">
            Maksimal 5 siswa untuk layanan Reguler.
          </div>

        </div>
      </div>

      <!-- Tanggal -->
      <div class="col-md-6">
        <label for="tanggal" class="form-label sip-form-label">
          Hari / tanggal <span class="req">*</span>
        </label>

        <input
          type="date"
          id="tanggal"
          name="tanggal"
          class="form-control sip-form-control"
          value="<?= e($formData['tanggal']) ?>"
          required
        >
      </div>

      <!-- Jam -->
      <div class="col-md-6">
        <label for="jam" class="form-label sip-form-label">
          Jam <span class="req">*</span>
        </label>

        <input
          type="time"
          id="jam"
          name="jam"
          class="form-control sip-form-control"
          value="<?= e($formData['jam']) ?>"
          required
        >
      </div>

      <!-- Lokasi -->
      <div class="col-md-6">
        <label for="lokasi" class="form-label sip-form-label">
          Lokasi <span class="req">*</span>
        </label>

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

      <a href="jadwal.php" class="btn btn-sip-outline">
        Batal
      </a>

      <button type="submit" class="btn btn-sip-primary">
        <?= $isEdit ? 'Perbarui Jadwal' : 'Simpan Jadwal' ?>
      </button>

    </div>

  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const jenisSelect = document.getElementById('jenis_layanan');
    const checkboxes = document.querySelectorAll('.siswa-checkbox');
    const kelompok = document.querySelectorAll('.kelompok-siswa');
    const jumlahTerpilih = document.getElementById('jumlahTerpilih');
    const infoKapasitas = document.getElementById('infoKapasitas');

    function updateSiswa() {

        const jenis = jenisSelect.value;
        const maksimal = jenis === 'Reguler' ? 5 : 2;

        kelompok.forEach(function (group) {
            group.style.display =
                group.dataset.jenis === jenis ? 'block' : 'none';
        });

        checkboxes.forEach(function (checkbox) {

            const sesuai = checkbox.dataset.jenis === jenis;

            checkbox.disabled = !sesuai;

            if (!sesuai) {
                checkbox.checked = false;
            }

        });

        let terpilih = Array.from(checkboxes).filter(function (checkbox) {
            return checkbox.checked && !checkbox.disabled;
        });

        jumlahTerpilih.textContent =
            terpilih.length + ' / ' + maksimal + ' siswa';

        infoKapasitas.textContent =
            'Maksimal ' + maksimal + ' siswa untuk layanan ' + jenis + '.';

        checkboxes.forEach(function (checkbox) {

            checkbox.onchange = function () {

                const selected = Array.from(checkboxes).filter(function (item) {
                    return item.checked && !item.disabled;
                });

                if (selected.length > maksimal) {
                    checkbox.checked = false;

                    alert(
                        'Maksimal ' + maksimal +
                        ' siswa untuk layanan ' + jenis + '.'
                    );
                }

                updateJumlah();
            };

        });
    }

    function updateJumlah() {

        const maksimal = jenisSelect.value === 'Reguler' ? 5 : 2;

        const terpilih = Array.from(checkboxes).filter(function (checkbox) {
            return checkbox.checked && !checkbox.disabled;
        });

        jumlahTerpilih.textContent =
            terpilih.length + ' / ' + maksimal + ' siswa';
    }

    jenisSelect.addEventListener('change', updateSiswa);

    updateSiswa();

});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
