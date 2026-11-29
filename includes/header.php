<?php
/**
 * Komponen Header & Pembuka Layout SIPOSITIVE
 * Variabel yang diharapkan: $pageTitle (string), $auth (Auth)
 */
$currentUser = $auth->user();
$role        = $currentUser['role'] ?? 'admin';
$roleLabel   = ($role === 'admin') ? 'Admin' : 'Tentor';
$roleInitial = ($role === 'admin') ? 'AD' : 'TE';
$displayName = $currentUser['nama_display'] ?? $roleLabel;
$flash       = $auth->getFlash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'SIPOSITIVE') ?> — SIPOSITIVE</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="sip-wrapper">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div class="sip-sidebar-backdrop" id="sipSidebarBackdrop"></div>

  <div class="sip-main">
    <header class="sip-topbar">
      <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-light btn-sm d-lg-none border" id="sidebarToggleBtn" aria-label="Buka menu">
          &#9776;
        </button>
        <h1 class="sip-topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
      </div>

      <div class="dropdown">
        <button class="sip-user-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="sip-user-role"><?= e($roleLabel) ?></span>
          <span class="sip-user-badge"><?= e($roleInitial) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2" style="border-radius:12px;min-width:210px;">
          <li class="px-3 py-2 border-bottom">
            <div class="fw-semibold small text-dark"><?= e($displayName) ?></div>
            <div class="text-muted" style="font-size:12px;">@<?= e($currentUser['username'] ?? '') ?> · <?= e($roleLabel) ?></div>
          </li>
          <li>
            <a class="dropdown-item py-2 text-danger fw-medium" href="../logout.php">Keluar (Logout)</a>
          </li>
        </ul>
      </div>
    </header>

    <main class="sip-content">
      <?php if ($flash): ?>
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-danger' ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius:12px;">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
