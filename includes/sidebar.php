
<?php
/**
 * Komponen Sidebar Navigasi SIPOSITIVE (Admin & Tentor)
 */
$currentFile = basename($_SERVER['PHP_SELF']);
$userRole    = $auth->user()['role'] ?? 'admin';
$homeLink    = ($userRole === 'admin')
    ? '../admin/dashboard.php'
    : '../tentor/dashboard.php';
?>

<aside class="sip-sidebar" id="sipSidebar">
  <a href="<?= e($homeLink) ?>" class="sip-brand">
    <img src="../assets/img/logo-sipositive.png"
         alt="Logo SIPOSITIVE"
         class="sip-brand-logo">
    <span class="sip-brand-text">SIPOSITIVE</span>
  </a>

  <nav class="sip-nav" aria-label="Menu Utama">

    <?php if ($userRole === 'admin'): ?>

      <a href="dashboard.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['dashboard.php']) ? 'active' : '' ?>">
        Dashboard
      </a>

      <a href="siswa.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['siswa.php', 'siswa_form.php', 'siswa_detail.php']) ? 'active' : '' ?>">
        Data Siswa
      </a>

      <a href="tentor.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['tentor.php', 'tentor_form.php', 'tentor_detail.php']) ? 'active' : '' ?>">
        Data Tentor
      </a>

      <a href="program.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['program.php', 'program_form.php']) ? 'active' : '' ?>">
        Program
      </a>

      <a href="jadwal.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['jadwal.php', 'jadwal_form.php']) ? 'active' : '' ?>">
        Jadwal
      </a>

      <a href="rekap_nilai.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['rekap_nilai.php', 'nilai_detail.php']) ? 'active' : '' ?>">
        Rekap Nilai
      </a>

      <a href="akun.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['akun.php']) ? 'active' : '' ?>">
        Kelola Akun
      </a>

    <?php else: ?>

      <a href="dashboard.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['dashboard.php']) ? 'active' : '' ?>">
        Dashboard
      </a>

      <a href="jadwal.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['jadwal.php']) ? 'active' : '' ?>">
        Jadwal Mengajar
      </a>

      <a href="riwayat_nilai.php"
         class="sip-nav-link <?= isMenuActive($currentFile, ['riwayat_nilai.php', 'nilai_form.php', 'nilai_detail.php']) ? 'active' : '' ?>">
        Riwayat Nilai
      </a>

    <?php endif; ?>

  </nav>

  <div class="px-3 pb-3 pt-2 border-top d-lg-none">
    <a href="../logout.php"
       class="btn btn-sip-danger-outline w-100">
      Keluar
    </a>
  </div>
</aside>
