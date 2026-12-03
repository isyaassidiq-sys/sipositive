
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Jadwal.php';
require_once __DIR__ . '/../classes/Program.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../includes/helpers.php';

$db = (new Database())->getConnection();

$auth = new Auth($db);
$auth->requireRole('tentor');

// Ambil ID akun dari session
$user = $auth->user();
$idAkun = (int) ($user['id_akun'] ?? 0);

// Cari profil tentor berdasarkan ID akun
$tentorObj = new Tentor($db);
$tentor = $tentorObj->findByAkunId($idAkun);

if (!$tentor) {
    http_response_code(404);
    exit('Data tentor tidak ditemukan. Hubungi admin.');
}

// ID tentor yang sedang login
$idTentor = (int) $tentor['id_tentor'];

$jadwalObj = new Jadwal($db);
$programObj = new Program($db);

$search = trim($_GET['q'] ?? '');
$programFilter = isset($_GET['program'])
    ? (int) $_GET['program']
    : 0;

// Ambil hanya jadwal milik tentor yang login
$daftarJadwal = $jadwalObj->getAll(
    $search,
    $idTentor,
    $programFilter
);

$programList = $programObj->getDropdownList();

$pageTitle = 'Jadwal Mengajar';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
    <div>
        <h2 class="sip-page-title">Jadwal Mengajar</h2>
        <p class="sip-page-subtitle">Bimbingan Belajar Positive</p>
    </div>
</div>

<div class="sip-card">

    <form method="GET" action="jadwal.php" class="row g-2 align-items-center">

        <div class="col-md-7">
            <input
                type="text"
                name="q"
                class="form-control sip-search-input"
                placeholder="Cari jadwal mengajar (program, lokasi, tanggal)..."
                value="<?= e($search) ?>"
            >
        </div>

        <div class="col-md-3">
            <select
                name="program"
                class="form-select sip-filter-select"
                onchange="this.form.submit()"
            >
                <option value="0">Semua Program</option>

                <?php foreach ($programList as $p): ?>
                    <option
                        value="<?= (int) $p['id_program'] ?>"
                        <?= $programFilter === (int) $p['id_program'] ? 'selected' : '' ?>
                    >
                        <?= e($p['nama_program']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sip-outline w-100">
                Cari
            </button>

            <?php if ($search !== '' || $programFilter > 0): ?>
                <a href="jadwal.php" class="btn btn-sip-outline" title="Reset">
                    Reset
                </a>
            <?php endif; ?>
        </div>

    </form>

    <div class="table-responsive">
        <table class="sip-table">

            <thead>
                <tr>
                    <th>Hari / tanggal</th>
                    <th>Jam</th>
                    <th>Program</th>
                    <th>Tentor</th>
                    <th>Lokasi</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($daftarJadwal)): ?>

                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <?= ($search !== '' || $programFilter > 0)
                                ? 'Jadwal mengajar tidak ditemukan.'
                                : 'Belum ada jadwal mengajar yang ditugaskan kepada Anda.' ?>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($daftarJadwal as $row): ?>
                        <tr>
                            <td>
                                <?= e(formatHariTanggalIndo($row['hari'], true, false)) ?>
                            </td>

                            <td class="fw-semibold text-dark">
                                <?= e(formatJam($row['jam'])) ?>
                            </td>

                            <td>
                                <?= e($row['nama_program']) ?>
                                &middot;
                                <?= e($row['jenjang']) ?>
                            </td>

                            <td>
                                <?= e($row['nama_tentor']) ?>
                            </td>

                            <td>
                                <?= e($row['lokasi']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
