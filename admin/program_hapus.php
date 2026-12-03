<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Program.php';
require_once __DIR__ . '/../includes/helpers.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithFlash($auth, 'program.php', 'error', 'Metode penghapusan tidak valid.');
}

if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirectWithFlash($auth, 'program.php', 'error', 'Token keamanan tidak valid.');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    redirectWithFlash($auth, 'program.php', 'error', 'ID program tidak valid.');
}

$programObj = new Program($db);
$program    = $programObj->findById($id);

if (!$program) {
    redirectWithFlash($auth, 'program.php', 'error', 'Data program tidak ditemukan.');
}

if ($programObj->hasJadwal($id)) {
    redirectWithFlash($auth, 'program.php', 'error', 'Program "' . $program['nama_program'] . '" tidak dapat dihapus karena masih digunakan pada jadwal.');
}

try {
    $programObj->delete($id);
    redirectWithFlash($auth, 'program.php', 'success', 'Program "' . $program['nama_program'] . '" berhasil dihapus.');
} catch (PDOException $ex) {
    redirectWithFlash($auth, 'program.php', 'error', 'Gagal menghapus program: ' . $ex->getMessage());
}
