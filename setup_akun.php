<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Akun.php';
require_once __DIR__ . '/includes/helpers.php';

$db      = (new Database())->getConnection();
$auth    = new Auth($db);
$akunObj = new Akun($db);

// Halaman ini hanya aktif jika tabel akun masih kosong (first-time setup).
if ($akunObj->countAll() > 0) {
    redirectWithFlash($auth, 'login.php', 'error', 'Akun sudah tersedia di database. Silakan masuk melalui halaman login.');
}

$errors   = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if ($username === '' || mb_strlen($username) > 50) {
            $errors[] = 'Username Admin wajib diisi (maksimal 50 karakter).';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($errors)) {
            try {
                $akunObj->create($username, $password, 'admin');
                redirectWithFlash($auth, 'login.php', 'success', 'Akun Admin awal berhasil dibuat. Silakan login.');
            } catch (PDOException $ex) {
                $errors[] = 'Gagal membuat akun: ' . $ex->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup Akun Awal — SIPOSITIVE</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="sip-login-card">
    <div class="mb-3">
      <span class="sip-detail-pill">Inisialisasi Awal</span>
    </div>
    <h2 class="fw-bold mb-1" style="font-size:26px;">Buat Akun Admin</h2>
    <p class="text-muted mb-4" style="font-size:14px;">Tabel <code>akun</code> saat ini kosong. Buat akun Admin pertama untuk mulai mengelola SIPOSITIVE.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger border-0 small mb-3" style="border-radius:10px;">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="setup_akun.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($auth->getCsrfToken()) ?>">

      <div class="mb-3">
        <label for="username" class="form-label sip-form-label">Username Admin <span class="req">*</span></label>
        <input type="text" id="username" name="username" class="form-control sip-form-control" value="<?= e($username) ?>" placeholder="Contoh: admin" maxlength="50" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label sip-form-label">Password <span class="req">*</span></label>
        <input type="password" id="password" name="password" class="form-control sip-form-control" placeholder="Minimal 6 karakter" required>
      </div>

      <div class="mb-4">
        <label for="confirm_password" class="form-label sip-form-label">Ulangi Password <span class="req">*</span></label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control sip-form-control" placeholder="Ketik ulang password" required>
      </div>

      <div class="d-flex gap-2">
        <a href="login.php" class="btn btn-sip-outline w-50">Kembali</a>
        <button type="submit" class="btn btn-sip-primary w-50">Simpan Admin</button>
      </div>
    </form>
  </div>
</body>
</html>
