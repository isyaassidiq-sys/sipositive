
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../includes/helpers.php';

$db = (new Database())->getConnection();

$auth = new Auth($db);
$auth->requireRole('tentor');

// Ambil ID akun dari session
$user = $auth->user();
$idAkun = (int) ($user['id_akun'] ?? 0);

// Ambil profil tentor berdasarkan akun login
$tentorObj = new Tentor($db);
$tentor = $tentorObj->findByAkunId($idAkun);

if (!$tentor) {
    http_response_code(404);
    exit('Data tentor tidak ditemukan. Hubungi admin.');
}

// ID tentor yang sedang login
$idTentor = (int) $tentor['id_tentor'];

$nilaiObj = new Nilai($db);

$search = trim($_GET['q'] ?? '');
$mapelFilter = trim($_GET['mapel'] ?? '');
$hurufFilter = trim($_GET['huruf'] ?? '');

// Semua pengambilan data dibatasi berdasarkan tentor login
$daftarNilai = $nilaiObj->getAll(
    $search,
    $mapelFilter,
    $hurufFilter,
    $idTentor
);

$mapelList = $nilaiObj->getDistinctMapel($idTentor);
$hurufList = $nilaiObj->getDistinctHuruf($idTentor);

$pageTitle = 'Riwayat Nilai';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">

    <div>
        <h2 class="sip-page-title">Riwayat Nilai</h2>
        <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
    </div>

    <a href="nilai_form.php" class="btn btn-sip-primary">
        Input nilai
    </a>

</div>

<div class="sip-card">

    <form
        method="GET"
        action="riwayat_nilai.php"
        class="row g-2 align-items-center"
    >

        <div class="col-lg-5">
            <input
                type="text"
                name="q"
                class="form-control sip-search-input"
                placeholder="Cari data nilai (siswa, mata pelajaran, evaluasi)..."
                value="<?= e($search) ?>"
            >
        </div>

        <div class="col-md-4 col-lg-3">
            <select
                name="mapel"
                class="form-select sip-filter-select"
                onchange="this.form.submit()"
            >
                <option value="">Semua Mata Pelajaran</option>

                <?php foreach ($mapelList as $mp): ?>
                    <option
                        value="<?= e($mp) ?>"
                        <?= $mapelFilter === $mp ? 'selected' : '' ?>
                    >
                        <?= e($mp) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-md-4 col-lg-2">
            <select
                name="huruf"
                class="form-select sip-filter-select"
                onchange="this.form.submit()"
            >
                <option value="">Semua Huruf</option>

                <?php foreach ($hurufList as $hr): ?>
                    <option
                        value="<?= e($hr) ?>"
                        <?= $hurufFilter === $hr ? 'selected' : '' ?>
                    >
                        <?= e($hr) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-md-4 col-lg-2 d-flex gap-2">

            <button type="submit" class="btn btn-sip-outline w-100">
                Cari
            </button>

            <?php if (
                $search !== '' ||
                $mapelFilter !== '' ||
                $hurufFilter !== ''
            ): ?>
                <a
                    href="riwayat_nilai.php"
                    class="btn btn-sip-outline"
                    title="Reset"
                >
                    Reset
                </a>
            <?php endif; ?>

        </div>

    </form>

    <div class="table-responsive">

        <table class="sip-table">

            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Mata pelajaran</th>
                    <th>Angka</th>
                    <th>Huruf</th>
                    <th>Tanggal</th>
                    <th style="width:90px;text-align:center;">Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($daftarNilai)): ?>

                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <?= (
                                $search !== '' ||
                                $mapelFilter !== '' ||
                                $hurufFilter !== ''
                            )
                                ? 'Data nilai tidak ditemukan.'
                                : 'Belum ada riwayat nilai untuk siswa Anda.' ?>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($daftarNilai as $row): ?>

                        <tr>

                            <td>
                                <?= e($row['nama_siswa']) ?>
                            </td>

                            <td class="fw-semibold text-dark">
                                <?= e($row['mata_pelajaran']) ?>
                            </td>

                            <td>
                                <?= (int) $row['nilai_angka'] ?>
                            </td>

                            <td>
                                <?= e($row['nilai_huruf']) ?>
                            </td>

                            <td>
                                <?= e(formatHariTanggalIndo(
                                    $row['tanggal_penilaian'],
                                    false,
                                    true
                                )) ?>
                            </td>

                            <td class="text-center">

                                <div class="dropdown">

                                    <button
                                        class="sip-dots-btn"
                                        type="button"
                                        data-bs-toggle="dropdown"
                                        aria-expanded="false"
                                        aria-label="Menu aksi"
                                    >
                                        &bull;&bull;&bull;
                                    </button>

                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:12px;">

                                        <li>
                                            <a
                                                class="dropdown-item py-2"
                                                href="nilai_detail.php?id=<?= (int) $row['id_nilai'] ?>"
                                            >
                                                Detail Nilai
                                            </a>
                                        </li>

                                        <li>
                                            <a
                                                class="dropdown-item py-2"
                                                href="nilai_form.php?id=<?= (int) $row['id_nilai'] ?>"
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
                                                data-delete-action="nilai_hapus.php"
                                                data-delete-id="<?= (int) $row['id_nilai'] ?>"
                                                data-delete-label="<?= e(
                                                    $row['nama_siswa'] . ' - ' .
                                                    $row['mata_pelajaran']
                                                ) ?>"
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
