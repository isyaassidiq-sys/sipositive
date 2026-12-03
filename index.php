<?php
/**
 * Pintu Masuk Utama SIPOSITIVE
 * Mengarahkan pengguna ke halaman Login atau Dashboard sesuai role session.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$role = $auth->user()['role'] ?? '';
if ($role === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

if ($role === 'tentor') {
    header('Location: tentor/dashboard.php');
    exit;
}

$auth->logout();
header('Location: login.php');
exit;
