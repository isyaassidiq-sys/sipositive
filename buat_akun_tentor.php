
<?php
require_once __DIR__ . '/config/database.php';

$db = (new Database())->getConnection();

$username = 'tentor01';
$password = 'Tentor123!';
$nama = 'Tentor SIPOSITIVE';
$noHp = '081234567890';
$alamat = 'Purwokerto';

try {
    $db->beginTransaction();

    // Periksa username
    $cek = $db->prepare(
        "SELECT id_akun FROM akun WHERE username = ? LIMIT 1"
    );
    $cek->execute([$username]);

    if ($cek->fetch()) {
        throw new Exception('Username tentor01 sudah digunakan.');
    }

    // Buat akun
    $stmt = $db->prepare(
        "INSERT INTO akun (username, password, role)
         VALUES (?, ?, 'tentor')"
    );

    $stmt->execute([
        $username,
        password_hash($password, PASSWORD_DEFAULT)
    ]);

    $idAkun = (int) $db->lastInsertId();

    // Buat profil tentor
    $stmt = $db->prepare(
        "INSERT INTO tentor
         (id_akun, nama_tentor, no_hp, alamat)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $idAkun,
        $nama,
        $noHp,
        $alamat
    ]);

    $db->commit();

    echo "<h2>Akun Tentor Berhasil Dibuat!</h2>";
    echo "Username: tentor01<br>";
    echo "Password: Tentor123!<br>";
    echo "Nama: Tentor SIPOSITIVE<br>";
    echo "ID Akun: " . $idAkun;

} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    echo "Gagal: " . htmlspecialchars($e->getMessage());
}
