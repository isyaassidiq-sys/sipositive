<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Tentor.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithFlash($auth, 'tentor.php', 'error', 'Metode penghapusan tidak valid.');
}

if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'Token keamanan tidak valid.');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'ID tentor tidak valid.');
}

$tentorObj = new Tentor($db);
$tentor    = $tentorObj->findById($id);

if (!$tentor) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'Data tentor tidak ditemukan.');
}

if ($tentorObj->hasJadwal($id)) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'Tentor "' . $tentor['nama_tentor'] . '" tidak dapat dihapus karena masih memiliki jadwal mengajar.');
}

try {
    $tentorObj->delete($id);
    redirectWithFlash($auth, 'tentor.php', 'success', 'Data tentor "' . $tentor['nama_tentor'] . '" berhasil dihapus.');
} catch (PDOException $ex) {
    redirectWithFlash($auth, 'tentor.php', 'error', 'Gagal menghapus data tentor: ' . $ex->getMessage());
}
