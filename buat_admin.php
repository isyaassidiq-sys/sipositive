<?php
require_once __DIR__ . '/config/database.php';

$db = (new Database())->getConnection();

$username = 'admin';
$password = 'Admin123!';

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $db->prepare("
    UPDATE akun
    SET password = :password
    WHERE username = :username
");

$stmt->execute([
    ':password' => $hash,
    ':username' => $username
]);

if ($stmt->rowCount() > 0) {
    echo "Password Admin berhasil diperbarui!";
} else {
    echo "Tidak ada perubahan. Periksa apakah username admin tersedia.";
}