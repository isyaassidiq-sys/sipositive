<?php
/**
 * Class Program
 * Mengelola CRUD, pencarian, dan filter program bimbingan (tabel: program_bimbel).
 */

class Program
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM program_bimbel')->fetchColumn();
    }

    public function getDistinctJenjang(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT jenjang FROM program_bimbel ORDER BY jenjang ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getAll(string $search = '', string $jenjangFilter = ''): array
    {
        $sql = 'SELECT p.*,
                       (SELECT COUNT(*) FROM jadwal j WHERE j.id_program = p.id_program) AS jumlah_jadwal
                FROM program_bimbel p
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (p.nama_program LIKE :search1 OR p.jenjang LIKE :search2 OR p.durasi LIKE :search3)';
            $term = '%' . $search . '%';
            $params[':search1'] = $term;
            $params[':search2'] = $term;
            $params[':search3'] = $term;
        }

        if ($jenjangFilter !== '') {
            $sql .= ' AND p.jenjang = :jenjang';
            $params[':jenjang'] = $jenjangFilter;
        }

        $sql .= ' ORDER BY p.id_program ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDropdownList(): array
    {
        $stmt = $this->db->query('SELECT id_program, nama_program, jenjang, durasi FROM program_bimbel ORDER BY nama_program ASC');
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM program_bimbel WHERE id_program = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO program_bimbel (nama_program, jenjang, durasi) VALUES (:nama_program, :jenjang, :durasi)'
        );
        $stmt->execute([
            ':nama_program' => trim($data['nama_program']),
            ':jenjang'      => trim($data['jenjang']),
            ':durasi'       => trim($data['durasi']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE program_bimbel SET nama_program = :nama_program, jenjang = :jenjang, durasi = :durasi WHERE id_program = :id'
        );
        return $stmt->execute([
            ':nama_program' => trim($data['nama_program']),
            ':jenjang'      => trim($data['jenjang']),
            ':durasi'       => trim($data['durasi']),
            ':id'           => $id,
        ]);
    }

    public function hasJadwal(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM jadwal WHERE id_program = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM program_bimbel WHERE id_program = :id');
        return $stmt->execute([':id' => $id]);
    }
}
