
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Akun.php';
require_once __DIR__ . '/../includes/helpers.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);

// Hanya Admin yang boleh mengakses halaman ini.
$auth->requireRole('admin');

$akunObj = new Akun($db);
$pesan = '';
$jenisPesan = '';

// Proses reset password.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf = $_POST['csrf_token'] ?? '';

    if (!$auth->verifyCsrf($csrf)) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenisPesan = 'danger';

    } else {
        $idAkun = (int) ($_POST['id_akun'] ?? 0);
        $passwordBaru = $_POST['password_baru'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        $akun = $akunObj->findById($idAkun);

        if (!$akun) {
            $pesan = 'Akun tidak ditemukan.';
            $jenisPesan = 'danger';

        } elseif (strlen($passwordBaru) < 8) {
            $pesan = 'Password baru minimal 8 karakter.';
            $jenisPesan = 'danger';

        } elseif ($passwordBaru !== $konfirmasi) {
            $pesan = 'Konfirmasi password tidak sama.';
            $jenisPesan = 'danger';

        } elseif ($akunObj->resetPassword($idAkun, $passwordBaru)) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Password akun berhasil diperbarui.'
            ];

            header('Location: akun.php');
            exit;

        } else {
            $pesan = 'Password gagal diperbarui.';
            $jenisPesan = 'danger';
        }
    }
}

$daftarAkun = $akunObj->getAllAccounts();

$pageTitle = 'Kelola Akun';
require __DIR__ . '/../includes/header.php';
?>

<div class="sip-page-header">
    <div>
        <h2 class="sip-page-title">Kelola Akun</h2>
        <p class="sip-page-subtitle">
            Melihat username dan mengatur ulang password Admin serta Tentor.
        </p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="sip-card">
    <h3 class="sip-section-title mb-3">Daftar Akun Pengguna</h3>

    <p class="text-muted small">
        Gunakan username dan ID akun untuk membantu pengguna
        yang lupa username. Admin dapat mengatur ulang password
        akun melalui tombol Reset Password.
    </p>

    <div class="table-responsive sip-table-mobile-wrap">
        <table class="table table-hover align-middle sip-table-pastel sip-table-mobile" role="table" aria-label="Daftar Akun Pengguna">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">No.</th>
                    <th scope="col" role="columnheader">ID Akun</th>
                    <th scope="col" role="columnheader">Nama Pengguna</th>
                    <th scope="col" role="columnheader">Username</th>
                    <th scope="col" role="columnheader">Role</th>
                    <th scope="col" role="columnheader">Aksi</th>
                </tr>
            </thead>

            <tbody role="rowgroup">
                <?php if (empty($daftarAkun)): ?>
                    <tr role="row">
                        <td role="cell" colspan="6" class="text-center text-muted">
                            Belum ada akun pengguna.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($daftarAkun as $index => $akun): ?>
                        <tr class="sip-table-record" role="row">
                            <td role="cell">
                                <span class="sip-table-field-label" aria-hidden="true">No.</span>
                                <?= $index + 1 ?>
                            </td>

                            <td role="cell">
                                <span class="sip-table-field-label" aria-hidden="true">ID Akun</span>
                                <?= (int) $akun['id_akun'] ?>
                            </td>

                            <td role="cell">
                                <span class="sip-table-field-label" aria-hidden="true">Nama Pengguna</span>
                                <?= e(
                                    $akun['nama_tentor']
                                    ?? (
                                        strtolower($akun['role']) === 'admin'
                                        ? 'Administrator'
                                        : 'Tentor'
                                    )
                                ) ?>
                            </td>

                            <td role="cell">
                                <span class="sip-table-field-label" aria-hidden="true">Username</span>
                                <strong><?= e($akun['username']) ?></strong>
                            </td>

                            <td role="cell">
                                <span class="sip-table-field-label" aria-hidden="true">Role</span>
                                <span class="badge text-bg-<?= strtolower($akun['role']) === 'admin' ? 'danger' : 'primary' ?>">
                                    <?= e(ucfirst($akun['role'])) ?>
                                </span>
                            </td>

                            <td class="sip-table-record-action sip-account-reset-action" role="cell">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#reset<?= (int) $akun['id_akun'] ?>"
                                    aria-controls="reset<?= (int) $akun['id_akun'] ?>"
                                    aria-expanded="false"
                                    aria-label="Reset Password untuk <?= e($akun['username']) ?>">
                                    Reset Password
                                </button>
                            </td>
                        </tr>

                        <tr class="collapse sip-account-reset-row" role="row" id="reset<?= (int) $akun['id_akun'] ?>">
                            <td role="cell" colspan="6">
                                <div class="p-3 bg-light rounded">
                                    <h6 class="fw-bold">
                                        Reset Password:
                                        <?= e($akun['username']) ?>
                                        (ID <?= (int) $akun['id_akun'] ?>)
                                    </h6>

                                    <form method="POST" action="akun.php">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($auth->getCsrfToken()) ?>">

                                        <input
                                            type="hidden"
                                            name="id_akun"
                                            value="<?= (int) $akun['id_akun'] ?>">

                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">
                                                    Password Baru
                                                </label>

                                                <input
                                                    type="password"
                                                    name="password_baru"
                                                    class="form-control"
                                                    minlength="8"
                                                    required
                                                    autocomplete="new-password"
                                                    placeholder="Minimal 8 karakter">
                                            </div>

                                            <div class="col-md-5">
                                                <label class="form-label">
                                                    Konfirmasi Password
                                                </label>

                                                <input
                                                    type="password"
                                                    name="konfirmasi_password"
                                                    class="form-control"
                                                    minlength="8"
                                                    required
                                                    autocomplete="new-password"
                                                    placeholder="Ulangi password baru">
                                            </div>

                                            <div class="col-md-2 d-flex align-items-end">
                                                <button
                                                    type="submit"
                                                    class="btn btn-danger w-100">
                                                    Simpan
                                                </button>
                                            </div>
                                        </div>
                                    </form>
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
