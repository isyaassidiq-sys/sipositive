
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Jadwal.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../includes/helpers.php';

$db = (new Database())->getConnection();

$auth = new Auth($db);
$auth->requireRole('tentor');

// Ambil data akun yang sedang login
$user = $auth->user();
$idAkun = (int) ($user['id_akun'] ?? 0);

// Cari profil tentor berdasarkan akun login
$tentorObj = new Tentor($db);
$tentor = $tentorObj->findByAkunId($idAkun);

// Pastikan akun mempunyai profil tentor
if (!$tentor) {
    http_response_code(404);
    exit('Data tentor tidak ditemukan. Hubungi admin untuk menghubungkan akun tentor.');
}

// ID tentor yang sedang login
$idTentor = (int) $tentor['id_tentor'];

// Inisialisasi objek
$jadwalObj = new Jadwal($db);
$nilaiObj = new Nilai($db);

// Mengambil data khusus tentor yang sedang login
$jadwalHariIni = $jadwalObj->countTodayByTentor($idTentor);

$nilaiMingguIni = $nilaiObj->countThisWeek($idTentor);

$jadwalTerdekat = $jadwalObj->getUpcoming($idTentor, 5);

$nilaiTerbaru = $nilaiObj->getRecent(3, $idTentor);

$jadwalTerbaru = $jadwalObj->getRecent(2, $idTentor);

// Aktivitas terbaru
$aktivitas = [];

foreach ($nilaiTerbaru as $n) {
    $aktivitas[] = [
        'dot' => 'red',
        'title' => 'Nilai ' . $n['nama_siswa'] .
                   ' (' . $n['mata_pelajaran'] . ')',
        'meta' => formatHariTanggalIndo(
            $n['tanggal_penilaian'],
            false,
            true
        ) . ' · Skor ' . $n['nilai_angka'] .
        ' (' . $n['nilai_huruf'] . ')',
    ];
}

foreach ($jadwalTerbaru as $j) {
    $aktivitas[] = [
        'dot' => 'yellow',
        'title' => 'Jadwal ' . $j['nama_program'] .
                   ' (' . $j['lokasi'] . ')',
        'meta' => formatHariTanggalIndo(
            $j['hari'],
            true,
            false
        ) . ' · ' . formatJam($j['jam']),
    ];
}

// Maksimal 5 aktivitas
$aktivitas = array_slice($aktivitas, 0, 5);

$pageTitle = 'Dashboard Tentor';

require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
    <div>
        <h2 class="sip-page-title">Dashboard Tentor</h2>
        <p class="sip-page-subtitle">
            Bimbingan Belajar Positive
        </p>
    </div>
</div>

<!-- Statistik -->
<div class="row g-4 mb-4">

    <div class="col-md-6">
        <div class="sip-stat-card">
            <div class="sip-stat-value">
                <?= (int) $jadwalHariIni ?>
            </div>

            <p class="sip-stat-label">
                Jadwal hari ini
            </p>
        </div>
    </div>

    <div class="col-md-6">
        <div class="sip-stat-card">
            <div class="sip-stat-value">
                <?= (int) $nilaiMingguIni ?>
            </div>

            <p class="sip-stat-label">
                Nilai minggu ini
            </p>
        </div>
    </div>

</div>

<div class="row g-4">

    <!-- Jadwal terdekat -->
    <div class="col-lg-8">
        <div class="sip-card h-100">

            <div class="d-flex align-items-center justify-content-between mb-3">

                <h3 class="sip-section-title mb-0">
                    Jadwal terdekat
                </h3>

                <a
                    href="jadwal.php"
                    class="text-decoration-none small fw-semibold"
                    style="color:var(--sip-red);"
                >
                    Lihat semua
                </a>

            </div>

            <?php if (empty($jadwalTerdekat)): ?>

                <p class="text-muted mb-0 py-3">
                    Belum ada jadwal mengajar untuk Anda.
                </p>

            <?php else: ?>

                <?php foreach ($jadwalTerdekat as $row): ?>

                    <div class="sip-list-row">

                        <div class="text-muted" style="min-width:140px;">
                            <?= e(formatHariTanggalIndo(
                                $row['hari'],
                                true,
                                false
                            )) ?>
                        </div>

                        <div class="text-muted" style="min-width:70px;">
                            <?= e(formatJam($row['jam'])) ?>
                        </div>

                        <div class="fw-semibold text-dark text-end flex-grow-1">
                            <?= e($row['nama_program']) ?>
                            &middot;
                            <?= e($row['jenjang']) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

    <!-- Aktivitas -->
    <div class="col-lg-4">
        <div class="sip-card h-100">

            <h3 class="sip-section-title">
                Aktivitas
            </h3>

            <?php if (empty($aktivitas)): ?>

                <p class="text-muted mb-0 py-3">
                    Belum ada aktivitas terbaru.
                </p>

            <?php else: ?>

                <?php foreach ($aktivitas as $act): ?>

                    <div class="sip-activity-item">

                        <span class="sip-dot <?= $act['dot'] === 'yellow' ? 'sip-dot-yellow' : 'sip-dot-red' ?>"></span>

                        <div>
                            <div class="fw-medium text-dark" style="font-size:14px;">
                                <?= e($act['title']) ?>
                            </div>

                            <div class="text-muted" style="font-size:12.5px;">
                                <?= e($act['meta']) ?>
                            </div>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
