<?php
/**
 * Class Tentor
 * Mengelola CRUD, pencarian, dan relasi akun tentor (tabel: tentor).
 */

class Tentor
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM tentor')->fetchColumn();
    }

    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT t.*, a.username, a.role,
                       (SELECT COUNT(*) FROM jadwal j WHERE j.id_tentor = t.id_tentor) AS jumlah_jadwal
                FROM tentor t
                INNER JOIN akun a ON t.id_akun = a.id_akun
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (t.nama_tentor LIKE :search1 OR a.username LIKE :search2 OR t.alamat LIKE :search3 OR CAST(t.no_hp AS CHAR) LIKE :search4)';
            $term = '%' . $search . '%';
            $params[':search1'] = $term;
            $params[':search2'] = $term;
            $params[':search3'] = $term;
            $params[':search4'] = $term;
        }

        $sql .= ' ORDER BY t.id_tentor DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDropdownList(): array
    {
        $stmt = $this->db->query('SELECT id_tentor, nama_tentor FROM tentor ORDER BY nama_tentor ASC');
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, a.username, a.role
             FROM tentor t
             INNER JOIN akun a ON t.id_akun = a.id_akun
             WHERE t.id_tentor = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByAkunId(int $idAkun): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tentor WHERE id_akun = :id_akun LIMIT 1');
        $stmt->execute([':id_akun' => $idAkun]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tentor (id_akun, nama_tentor, no_hp, alamat) VALUES (:id_akun, :nama_tentor, :no_hp, :alamat)'
        );
        $stmt->execute([
            ':id_akun'     => (int) $data['id_akun'],
            ':nama_tentor' => trim($data['nama_tentor']),
            ':no_hp'       => (int) $data['no_hp'],
            ':alamat'      => trim($data['alamat']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tentor SET id_akun = :id_akun, nama_tentor = :nama_tentor, no_hp = :no_hp, alamat = :alamat WHERE id_tentor = :id'
        );
        return $stmt->execute([
            ':id_akun'     => (int) $data['id_akun'],
            ':nama_tentor' => trim($data['nama_tentor']),
            ':no_hp'       => (int) $data['no_hp'],
            ':alamat'      => trim($data['alamat']),
            ':id'          => $id,
        ]);
    }

    public function hasJadwal(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM jadwal WHERE id_tentor = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tentor WHERE id_tentor = :id');
        return $stmt->execute([':id' => $id]);
    }
}
