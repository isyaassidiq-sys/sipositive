<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Jadwal.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithFlash($auth, 'jadwal.php', 'error', 'Metode penghapusan tidak valid.');
}

if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirectWithFlash($auth, 'jadwal.php', 'error', 'Token keamanan tidak valid.');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'jadwal.php', 'error', 'ID jadwal tidak valid.');
}

$jadwalObj = new Jadwal($db);
$jadwal    = $jadwalObj->findById($id);

if (!$jadwal) {
    redirectWithFlash($auth, 'jadwal.php', 'error', 'Data jadwal tidak ditemukan.');
}

try {
    $jadwalObj->delete($id);
    redirectWithFlash($auth, 'jadwal.php', 'success', 'Jadwal berhasil dihapus.');
} catch (PDOException $ex) {
    redirectWithFlash($auth, 'jadwal.php', 'error', 'Gagal menghapus jadwal: ' . $ex->getMessage());
}
