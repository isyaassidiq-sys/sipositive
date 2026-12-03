
<?php
/**
 * Class Akun
 * Mengelola data akun pengguna (tabel: akun).
 */

class Akun
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM akun'
        )->fetchColumn();
    }

    // Mengambil seluruh akun Admin dan Tentor.
    public function getAllAccounts(): array
    {
        $sql = "SELECT
                    a.id_akun,
                    a.username,
                    a.role,
                    t.nama_tentor
                FROM akun a
                LEFT JOIN tentor t
                    ON a.id_akun = t.id_akun
                WHERE LOWER(a.role) IN ('admin', 'tentor')
                ORDER BY a.role ASC, a.id_akun ASC";

        return $this->db->query($sql)->fetchAll();
    }

    public function getTentorAccounts(?int $includeAkunId = null): array
    {
        $sql = "SELECT a.id_akun, a.username, a.role, t.id_tentor
                FROM akun a
                LEFT JOIN tentor t ON a.id_akun = t.id_akun
                WHERE LOWER(a.role) = 'tentor'
                  AND (t.id_tentor IS NULL OR a.id_akun = :include_id)
                ORDER BY a.username ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':include_id' => $includeAkunId ?? 0
        ]);

        return $stmt->fetchAll();
    }

    public function existsUsername(
        string $username,
        ?int $excludeId = null
    ): bool {
        $sql = 'SELECT COUNT(*) FROM akun WHERE username = :username';

        $params = [
            ':username' => trim($username)
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id_akun != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(
        string $username,
        string $plainPassword,
        string $role
    ): int {
        $hash = password_hash(
            $plainPassword,
            PASSWORD_DEFAULT
        );

        $stmt = $this->db->prepare(
            'INSERT INTO akun (username, password, role)
             VALUES (:username, :password, :role)'
        );

        $stmt->execute([
            ':username' => trim($username),
            ':password' => $hash,
            ':role' => strtolower(trim($role)),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_akun, username, role
             FROM akun
             WHERE id_akun = :id
             LIMIT 1'
        );

        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    // Mengatur ulang password berdasarkan ID akun.
    public function resetPassword(
        int $id,
        string $newPassword
    ): bool {
        if (strlen($newPassword) < 8) {
            return false;
        }

        $hash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $stmt = $this->db->prepare(
            "UPDATE akun
             SET password = :password
             WHERE id_akun = :id
             AND LOWER(role) IN ('admin', 'tentor')"
        );

        $stmt->execute([
            ':password' => $hash,
            ':id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }
}
