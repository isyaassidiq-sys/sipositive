
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../includes/helpers.php';

$db = (new Database())->getConnection();

$auth = new Auth($db);
$auth->requireRole('tentor');

// Ambil akun tentor yang sedang login
$user = $auth->user();
$idAkun = (int) ($user['id_akun'] ?? 0);

// Cari profil tentor
$tentorObj = new Tentor($db);
$tentor = $tentorObj->findByAkunId($idAkun);

if (!$tentor) {
    http_response_code(404);
    exit('Data tentor tidak ditemukan. Hubungi admin.');
}

$idTentor = (int) $tentor['id_tentor'];

$nilaiObj = new Nilai($db);
$siswaObj = new Siswa($db);

// Fungsi konversi nilai angka menjadi nilai huruf
$konversiNilaiHuruf = static function (int $nilai): string {
    if ($nilai >= 85) {
        return 'A';
    } elseif ($nilai >= 75) {
        return 'B';
    } elseif ($nilai >= 65) {
        return 'C';
    } elseif ($nilai >= 50) {
        return 'D';
    }

    return 'E';
};

// ID nilai jika sedang edit
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;
$nilai = null;

// Periksa nilai yang akan diedit
if ($isEdit) {
    $nilai = $nilaiObj->findById($id);

    if (!$nilai) {
        redirectWithFlash(
            $auth,
            'riwayat_nilai.php',
            'error',
            'Data nilai tidak ditemukan.'
        );
    }

    // Pastikan siswa pada nilai tersebut memang ditugaskan kepada tentor ini
    if (!$siswaObj->isSiswaDitugaskan($idTentor, (int) $nilai['id_siswa'])) {
        redirectWithFlash(
            $auth,
            'riwayat_nilai.php',
            'error',
            'Anda tidak memiliki akses ke nilai tersebut.'
        );
    }
}

// Dropdown hanya menampilkan siswa milik tentor login
$siswaList = $siswaObj->getDropdownListByTentor($idTentor);

$errors = [];

$formData = [
    'id_siswa' => isset($nilai['id_siswa'])
        ? (string) $nilai['id_siswa']
        : '',

    'mata_pelajaran' => $nilai['mata_pelajaran'] ?? '',

    'tanggal_penilaian' => $nilai['tanggal_penilaian']
        ?? date('Y-m-d'),

    'nilai_angka' => isset($nilai['nilai_angka'])
        ? (string) $nilai['nilai_angka']
        : '',

    'nilai_huruf' => $nilai['nilai_huruf'] ?? '',

    'deskripsi_evaluasi' => $nilai['deskripsi_evaluasi'] ?? '',
];

// Proses penyimpanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {

        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';

    } else {

        $formData['id_siswa'] = trim($_POST['id_siswa'] ?? '');
        $formData['mata_pelajaran'] = trim($_POST['mata_pelajaran'] ?? '');
        $formData['tanggal_penilaian'] = trim($_POST['tanggal_penilaian'] ?? '');
        $formData['nilai_angka'] = trim($_POST['nilai_angka'] ?? '');
        $formData['deskripsi_evaluasi'] = trim($_POST['deskripsi_evaluasi'] ?? '');

        // Nilai huruf tidak diambil dari input pengguna.
        // Nilai huruf akan dihitung otomatis oleh PHP.
        $formData['nilai_huruf'] = '';

        $idSiswa = (int) $formData['id_siswa'];

        // Validasi siswa dan kepemilikan jadwal
        if (
            $idSiswa <= 0 ||
            !$siswaObj->isSiswaDitugaskan($idTentor, $idSiswa)
        ) {
            $errors[] = 'Siswa tidak valid atau bukan siswa yang ditugaskan kepada Anda.';
        }

        // Validasi mata pelajaran
        if ($formData['mata_pelajaran'] === '') {
            $errors[] = 'Mata pelajaran wajib diisi.';
        } elseif (mb_strlen($formData['mata_pelajaran']) > 100) {
            $errors[] = 'Mata pelajaran maksimal 100 karakter.';
        }

        // Validasi tanggal
        $dateObj = DateTime::createFromFormat(
            'Y-m-d',
            $formData['tanggal_penilaian']
        );

        if (
            !$dateObj ||
            $dateObj->format('Y-m-d') !== $formData['tanggal_penilaian']
        ) {
            $errors[] = 'Tanggal penilaian tidak valid.';
        }

        // Validasi nilai angka
        if (
            $formData['nilai_angka'] === '' ||
            !is_numeric($formData['nilai_angka']) ||
            (string) (int) $formData['nilai_angka'] !== $formData['nilai_angka']
        ) {
            $errors[] = 'Nilai angka wajib diisi dengan bilangan bulat.';
        } else {
            $angkaInt = (int) $formData['nilai_angka'];

            if ($angkaInt < 0 || $angkaInt > 100) {
                $errors[] = 'Nilai angka harus berada di antara 0 sampai 100.';
            } else {
                // Konversi otomatis nilai angka menjadi nilai huruf
                $formData['nilai_huruf'] = $konversiNilaiHuruf($angkaInt);
            }
        }

        // Validasi evaluasi
        if ($formData['deskripsi_evaluasi'] === '') {
            $errors[] = 'Deskripsi evaluasi wajib diisi.';
        }

        // Simpan jika semua validasi berhasil
        if (empty($errors)) {
            try {

                if ($isEdit) {

                    $nilaiObj->update($id, $formData);

                    redirectWithFlash(
                        $auth,
                        'riwayat_nilai.php',
                        'success',
                        'Nilai dan evaluasi berhasil diperbarui.'
                    );

                } else {

                    $nilaiObj->create($formData);

                    redirectWithFlash(
                        $auth,
                        'riwayat_nilai.php',
                        'success',
                        'Nilai dan evaluasi berhasil disimpan.'
                    );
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
        <h2 class="sip-page-title">
            <?= $isEdit ? 'Edit Nilai & Evaluasi' : 'Form Nilai & Evaluasi' ?>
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

    <form
        method="POST"
        action="nilai_form.php<?= $isEdit ? '?id=' . $id : '' ?>"
        novalidate
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($auth->getCsrfToken()) ?>"
        >

        <div class="row g-4">

            <div class="col-md-6">
                <label for="id_siswa" class="form-label sip-form-label">
                    Siswa <span class="req">*</span>
                </label>

                <select
                    id="id_siswa"
                    name="id_siswa"
                    class="form-select sip-form-select"
                    required
                >
                    <option value="">Pilih siswa</option>

                    <?php foreach ($siswaList as $s): ?>
                        <option
                            value="<?= (int) $s['id_siswa'] ?>"
                            <?= $formData['id_siswa'] === (string) $s['id_siswa'] ? 'selected' : '' ?>
                        >
                            <?= e($s['nama_siswa']) ?>
                            (<?= e($s['kelas']) ?>)
                        </option>
                    <?php endforeach; ?>

                </select>

                <?php if (empty($siswaList)): ?>
                    <small class="text-muted">
                        Belum ada siswa yang dijadwalkan untuk Anda.
                    </small>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="mata_pelajaran" class="form-label sip-form-label">
                    Mata pelajaran <span class="req">*</span>
                </label>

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
                <label for="tanggal_penilaian" class="form-label sip-form-label">
                    Tanggal penilaian <span class="req">*</span>
                </label>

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
                <label for="nilai_angka" class="form-label sip-form-label">
                    Nilai angka <span class="req">*</span>
                </label>

                <input
                    type="number"
                    id="nilai_angka"
                    name="nilai_angka"
                    class="form-control sip-form-control"
                    placeholder="0 - 100"
                    min="0"
                    max="100"
                    step="1"
                    value="<?= e($formData['nilai_angka']) ?>"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="nilai_huruf" class="form-label sip-form-label">
                    Nilai huruf
                </label>

                <input
                    type="text"
                    id="nilai_huruf"
                    name="nilai_huruf"
                    class="form-control sip-form-control"
                    placeholder="Otomatis muncul"
                    maxlength="5"
                    value="<?= e($formData['nilai_huruf']) ?>"
                    readonly
                >

                <small class="text-muted">
                    Nilai huruf akan muncul otomatis berdasarkan nilai angka.
                </small>
            </div>

            <div class="col-md-6">
                <label for="deskripsi_evaluasi" class="form-label sip-form-label">
                    Deskripsi evaluasi <span class="req">*</span>
                </label>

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

            <a href="riwayat_nilai.php" class="btn btn-sip-outline">
                Batal
            </a>

            <button type="submit" class="btn btn-sip-primary">
                Simpan evaluasi
            </button>

        </div>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputAngka = document.getElementById('nilai_angka');
    const inputHuruf = document.getElementById('nilai_huruf');

    function konversiNilai() {
        const nilai = inputAngka.value.trim();

        if (nilai === '') {
            inputHuruf.value = '';
            return;
        }

        const angka = Number(nilai);

        if (!Number.isInteger(angka) || angka < 0 || angka > 100) {
            inputHuruf.value = '';
            return;
        }

        if (angka >= 85) {
            inputHuruf.value = 'A';
        } else if (angka >= 75) {
            inputHuruf.value = 'B';
        } else if (angka >= 65) {
            inputHuruf.value = 'C';
        } else if (angka >= 50) {
            inputHuruf.value = 'D';
        } else {
            inputHuruf.value = 'E';
        }
    }

    // Jalankan saat nilai angka diketik atau diubah
    inputAngka.addEventListener('input', konversiNilai);

    // Jalankan juga saat halaman edit dibuka
    konversiNilai();
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
