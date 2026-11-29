<?php
/**
 * Class Siswa
 * Mengelola CRUD, pencarian, dan filter data siswa (tabel: siswa).
 */

class Siswa
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
    }

    public function getDistinctKelas(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getAll(string $search = '', string $kelasFilter = ''): array
    {
        $sql = 'SELECT s.*,
                       (SELECT COUNT(*) FROM nilai n WHERE n.id_siswa = s.id_siswa) AS jumlah_nilai
                FROM siswa s
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (s.nama_siswa LIKE :search1 OR s.kelas LIKE :search2 OR s.alamat LIKE :search3 OR CAST(s.no_hp AS CHAR) LIKE :search4)';
            $term = '%' . $search . '%';
            $params[':search1'] = $term;
            $params[':search2'] = $term;
            $params[':search3'] = $term;
            $params[':search4'] = $term;
        }

        if ($kelasFilter !== '') {
            $sql .= ' AND s.kelas = :kelas';
            $params[':kelas'] = $kelasFilter;
        }

        $sql .= ' ORDER BY s.id_siswa DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDropdownList(): array
    {
        $stmt = $this->db->query('SELECT id_siswa, nama_siswa, kelas FROM siswa ORDER BY nama_siswa ASC');
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM siswa WHERE id_siswa = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO siswa (nama_siswa, kelas, no_hp, alamat) VALUES (:nama_siswa, :kelas, :no_hp, :alamat)'
        );
        $stmt->execute([
            ':nama_siswa' => trim($data['nama_siswa']),
            ':kelas'      => trim($data['kelas']),
            ':no_hp'      => (int) $data['no_hp'],
            ':alamat'     => trim($data['alamat']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE siswa SET nama_siswa = :nama_siswa, kelas = :kelas, no_hp = :no_hp, alamat = :alamat WHERE id_siswa = :id'
        );
        return $stmt->execute([
            ':nama_siswa' => trim($data['nama_siswa']),
            ':kelas'      => trim($data['kelas']),
            ':no_hp'      => (int) $data['no_hp'],
            ':alamat'     => trim($data['alamat']),
            ':id'         => $id,
        ]);
    }

    public function hasNilai(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM nilai WHERE id_siswa = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM siswa WHERE id_siswa = :id');
        return $stmt->execute([':id' => $id]);
    }
}
