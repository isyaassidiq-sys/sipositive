
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Akun.php';
require_once __DIR__ . '/includes/helpers.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($auth->isLoggedIn()) {
    $role = strtolower(trim($auth->user()['role'] ?? ''));

    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    }

    if ($role === 'tentor') {
        header('Location: tentor/dashboard.php');
        exit;
    }
}

$akunObj = new Akun($db);
$isEmptyDb = $akunObj->countAll() === 0;

$error = '';
$username = '';
$flash = $auth->getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $db->prepare(
                "SELECT id_akun, username, password, role
                 FROM akun
                 WHERE username = :username
                 LIMIT 1"
            );

            $stmt->execute([':username' => $username]);
            $akun = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$akun) {
                $error = 'Username tidak ditemukan.';
            } elseif (!password_verify($password, $akun['password'])) {
                $error = 'Password tidak cocok.';
            } else {
                $role = strtolower(trim($akun['role']));

                if (!in_array($role, ['admin', 'tentor'], true)) {
                    $error = 'Role akun tidak valid.';
                } elseif ($role === 'tentor') {
                    $cek = $db->prepare(
                        "SELECT id_tentor FROM tentor
                         WHERE id_akun = :id LIMIT 1"
                    );
                    $cek->execute([':id' => $akun['id_akun']]);

                    if (!$cek->fetch()) {
                        $error = 'Data profil tentor belum terhubung.';
                    }
                }

                if ($error === '') {
                    session_regenerate_id(true);

                    $_SESSION['user'] = [
                        'id_akun' => (int) $akun['id_akun'],
                        'username' => $akun['username'],
                        'role' => $role
                    ];

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    if ($role === 'admin') {
                        header('Location: admin/dashboard.php');
                        exit;
                    }

                    header('Location: tentor/dashboard.php');
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('Login SIPOSITIVE: ' . $e->getMessage());
            $error = 'Terjadi kesalahan database.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - SIPOSITIVE</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .sip-login-help {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #eee;
        }

        .sip-help-link {
            color: #C62828;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .sip-help-info {
            display: none;
            margin-top: 14px;
            padding: 13px;
            background: #fff5f5;
            border: 1px solid #f5d5d5;
            border-radius: 10px;
            font-size: 13px;
        }

        .sip-help-info.show {
            display: block;
        }
    </style>
</head>

<body>
<div class="sip-login-page">

    <section class="sip-login-left">
        <div class="sip-login-brand">SIPOSITIVE</div>

        <div class="sip-login-logo-circle">
            <img src="assets/img/logo-sipositive.png" alt="Logo LKP Positive">
        </div>

        <div class="sip-login-hero">
            <h1>Selamat datang kembali.</h1>
            <p>Kelola kegiatan Bimbingan Belajar Positive dengan alur yang jelas dan ramah.</p>
        </div>

        <div class="sip-login-yellow-circle"></div>
    </section>

    <section class="sip-login-right">
        <div class="sip-login-card">

            <div class="mb-3">
                <span class="sip-detail-pill">Akses Sistem</span>
            </div>

            <h2 class="fw-bold mb-1" style="font-size:28px;">Masuk ke akun</h2>
            <p class="text-muted mb-4" style="font-size:14px;">
                Gunakan username dan password terdaftar.
            </p>

            <?php if ($flash): ?>
                <div class="alert alert-info">
                    <?= e($flash['message'] ?? '') ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token"
                       value="<?= e($auth->getCsrfToken()) ?>">

                <div class="mb-3">
                    <label for="username" class="form-label sip-form-label">
                        Username <span class="req">*</span>
                    </label>
                    <input type="text" id="username" name="username"
                           class="form-control sip-form-control"
                           placeholder="Masukkan username"
                           value="<?= e($username) ?>"
                           autocomplete="username" required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label sip-form-label">
                        Password <span class="req">*</span>
                    </label>
                    <input type="password" id="password" name="password"
                           class="form-control sip-form-control"
                           placeholder="Masukkan password"
                           autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-sip-primary w-100 py-2"
                        style="height:46px;">
                    Masuk
                </button>
            </form>

            <div class="sip-login-help">
                <p class="text-muted text-center mb-3" style="font-size:13px;">
                    Mengalami kesulitan masuk ke akun?
                </p>

                <div class="d-flex justify-content-center gap-4 flex-wrap">
                    <a href="#" class="sip-help-link"
                       onclick="showHelp('username');return false;">
                        Lupa Username?
                    </a>
                    <a href="#" class="sip-help-link"
                       onclick="showHelp('password');return false;">
                        Lupa Password?
                    </a>
                </div>

                <div id="helpUsername" class="sip-help-info">
                    Silakan hubungi Admin SIPOSITIVE untuk mendapatkan username.
                </div>

                <div id="helpPassword" class="sip-help-info">
                    Silakan hubungi Admin SIPOSITIVE untuk reset password.
                </div>
            </div>

            <?php if ($isEmptyDb): ?>
                <div class="mt-4 pt-3 border-top text-center">
                    <small class="text-muted">Tabel akun masih kosong.</small><br>
                    <a href="setup_akun.php">Buat akun awal</a>
                </div>
            <?php endif; ?>

        </div>
    </section>
</div>

<script>
function showHelp(type) {
    document.getElementById('helpUsername').classList.remove('show');
    document.getElementById('helpPassword').classList.remove('show');

    document.getElementById(
        type === 'username' ? 'helpUsername' : 'helpPassword'
    ).classList.add('show');
}
</script>
</body>
</html>
