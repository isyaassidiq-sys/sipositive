<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Akun.php';
require_once __DIR__ . '/includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);

if ($auth->isLoggedIn()) {
    $role = $auth->user()['role'];
    header('Location: ' . ($role === 'admin' ? 'admin/dashboard.php' : 'tentor/dashboard.php'));
    exit;
}

$akunObj   = new Akun($db);
$isEmptyDb = $akunObj->countAll() === 0;

$error    = '';
$username = '';
$flash    = $auth->getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $res = $auth->attemptLogin($username, $password);
        if ($res['success']) {
            $target = ($res['role'] === 'admin') ? 'admin/dashboard.php' : 'tentor/dashboard.php';
            header('Location: ' . $target);
            exit;
        } else {
            $error = $res['message'];
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — SIPOSITIVE</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="sip-login-page">
  <!-- Panel Kiri Merah -->
  <section class="sip-login-left">
    <div class="sip-login-brand">SIPOSITIVE</div>

    <div class="sip-login-logo-circle" aria-hidden="true">
      <img src="assets/img/logo-positive.svg" alt="Logo LKP Positive">
    </div>

    <div class="sip-login-hero">
      <h1>Selamat datang kembali.</h1>
      <p>Kelola kegiatan Bimbingan Belajar Positive dengan alur yang jelas dan ramah.</p>
    </div>

    <div class="sip-login-yellow-circle" aria-hidden="true"></div>
  </section>

  <!-- Panel Kanan Form Login -->
  <section class="sip-login-right">
    <div class="sip-login-card">
      <div class="mb-3">
        <span class="sip-detail-pill">Akses Sistem</span>
      </div>

      <h2 class="fw-bold mb-1" style="font-size:28px;">Masuk ke akun</h2>
      <p class="text-muted mb-4" style="font-size:14px;">Gunakan username dan password terdaftar.</p>

      <?php if ($flash): ?>
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-danger' ?> border-0 small mb-3" style="border-radius:10px;">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger border-0 small mb-3" style="border-radius:10px;">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($auth->getCsrfToken()) ?>">

        <div class="mb-3">
          <label for="username" class="form-label sip-form-label">Username <span class="req">*</span></label>
          <input
            type="text"
            id="username"
            name="username"
            class="form-control sip-form-control"
            placeholder="Masukkan username"
            value="<?= e($username) ?>"
            autocomplete="username"
            required
          >
        </div>

        <div class="mb-4">
          <label for="password" class="form-label sip-form-label">Password <span class="req">*</span></label>
          <input
            type="password"
            id="password"
            name="password"
            class="form-control sip-form-control"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          >
        </div>

        <button type="submit" class="btn btn-sip-primary w-100 py-2" style="height:46px;">Masuk</button>
      </form>

      <?php if ($isEmptyDb): ?>
        <div class="mt-4 pt-3 border-top text-center">
          <small class="text-muted">Tabel <code>akun</code> masih kosong. </small>
          <a href="setup_akun.php" class="small fw-semibold text-decoration-none" style="color:var(--sip-red);">Buat akun awal</a>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
