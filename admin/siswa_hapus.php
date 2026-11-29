<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Siswa.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithFlash($auth, 'siswa.php', 'error', 'Metode penghapusan tidak valid.');
}

if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'Token keamanan tidak valid.');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'ID siswa tidak valid.');
}

$siswaObj = new Siswa($db);
$siswa    = $siswaObj->findById($id);

if (!$siswa) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'Data siswa tidak ditemukan.');
}

if ($siswaObj->hasNilai($id)) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'Siswa "' . $siswa['nama_siswa'] . '" tidak dapat dihapus karena masih memiliki data nilai terkait.');
}

try {
    $siswaObj->delete($id);
    redirectWithFlash($auth, 'siswa.php', 'success', 'Data siswa "' . $siswa['nama_siswa'] . '" berhasil dihapus.');
} catch (PDOException $ex) {
    redirectWithFlash($auth, 'siswa.php', 'error', 'Gagal menghapus data siswa: ' . $ex->getMessage());
}
