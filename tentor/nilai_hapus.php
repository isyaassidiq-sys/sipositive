<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('tentor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'Metode penghapusan tidak valid.');
}

if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'Token keamanan tidak valid.');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'ID nilai tidak valid.');
}

$nilaiObj = new Nilai($db);
$nilai    = $nilaiObj->findById($id);

if (!$nilai) {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'Data nilai tidak ditemukan.');
}

try {
    $nilaiObj->delete($id);
    redirectWithFlash($auth, 'riwayat_nilai.php', 'success', 'Data nilai berhasil dihapus.');
} catch (PDOException $ex) {
    redirectWithFlash($auth, 'riwayat_nilai.php', 'error', 'Gagal menghapus data nilai: ' . $ex->getMessage());
}
