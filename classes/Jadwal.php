<?php
/**
 * Class Jadwal
 * Mengelola CRUD, pencarian, filter, dan jadwal terdekat (tabel: jadwal).
 */

class Jadwal
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM jadwal')->fetchColumn();
    }

    public function countTodayByTentor(int $idTentor): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM jadwal WHERE id_tentor = :id_tentor AND DATE(hari) = CURDATE()');
        $stmt->execute([':id_tentor' => $idTentor]);
        return (int) $stmt->fetchColumn();
    }

    public function getAll(string $search = '', int $tentorId = 0, int $programId = 0): array
    {
        $sql = 'SELECT j.*, t.nama_tentor, p.nama_program, p.jenjang, p.durasi
                FROM jadwal j
                INNER JOIN tentor t ON j.id_tentor = t.id_tentor
                INNER JOIN program_bimbel p ON j.id_program = p.id_program
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (t.nama_tentor LIKE :s1 OR p.nama_program LIKE :s2 OR p.jenjang LIKE :s3 OR j.lokasi LIKE :s4 OR DATE_FORMAT(j.hari, "%Y-%m-%d") LIKE :s5)';
            $term = '%' . $search . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
            $params[':s5'] = $term;
        }

        if ($tentorId > 0) {
            $sql .= ' AND j.id_tentor = :id_tentor';
            $params[':id_tentor'] = $tentorId;
        }

        if ($programId > 0) {
            $sql .= ' AND j.id_program = :id_program';
            $params[':id_program'] = $programId;
        }

        $sql .= ' ORDER BY j.hari ASC, j.jam ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getUpcoming(?int $tentorId = null, int $limit = 5): array
    {
        $sql = 'SELECT j.*, t.nama_tentor, p.nama_program, p.jenjang
                FROM jadwal j
                INNER JOIN tentor t ON j.id_tentor = t.id_tentor
                INNER JOIN program_bimbel p ON j.id_program = p.id_program
                WHERE DATE(j.hari) >= CURDATE()';
        $params = [];

        if ($tentorId !== null) {
            $sql .= ' AND j.id_tentor = :id_tentor';
            $params[':id_tentor'] = $tentorId;
        }

        $sql .= ' ORDER BY j.hari ASC, j.jam ASC LIMIT ' . (int) $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            $fallbackSql = 'SELECT j.*, t.nama_tentor, p.nama_program, p.jenjang
                            FROM jadwal j
                            INNER JOIN tentor t ON j.id_tentor = t.id_tentor
                            INNER JOIN program_bimbel p ON j.id_program = p.id_program';
            $fallbackParams = [];
            if ($tentorId !== null) {
                $fallbackSql .= ' WHERE j.id_tentor = :id_tentor';
                $fallbackParams[':id_tentor'] = $tentorId;
            }
            $fallbackSql .= ' ORDER BY j.hari DESC, j.jam DESC LIMIT ' . (int) $limit;
            $stmtFallback = $this->db->prepare($fallbackSql);
            $stmtFallback->execute($fallbackParams);
            $rows = $stmtFallback->fetchAll();
        }

        return $rows;
    }

    public function getRecent(int $limit = 3, ?int $tentorId = null): array
    {
        $sql = 'SELECT j.id_jadwal, j.hari, j.jam, j.lokasi, p.nama_program, t.nama_tentor
                FROM jadwal j
                INNER JOIN tentor t ON j.id_tentor = t.id_tentor
                INNER JOIN program_bimbel p ON j.id_program = p.id_program';
        $params = [];

        if ($tentorId !== null) {
            $sql .= ' WHERE j.id_tentor = :id_tentor';
            $params[':id_tentor'] = $tentorId;
        }

        $sql .= ' ORDER BY j.id_jadwal DESC LIMIT ' . (int) $limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT j.*, t.nama_tentor, p.nama_program, p.jenjang
             FROM jadwal j
             INNER JOIN tentor t ON j.id_tentor = t.id_tentor
             INNER JOIN program_bimbel p ON j.id_program = p.id_program
             WHERE j.id_jadwal = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $tanggal = trim($data['tanggal']);
        $jam     = trim($data['jam']);
        if (strlen($jam) === 5) {
            $jam .= ':00';
        }
        $hariDatetime = $tanggal . ' ' . $jam;

        $stmt = $this->db->prepare(
            'INSERT INTO jadwal (id_tentor, id_program, hari, jam, lokasi)
             VALUES (:id_tentor, :id_program, :hari, :jam, :lokasi)'
        );
        $stmt->execute([
            ':id_tentor'  => (int) $data['id_tentor'],
            ':id_program' => (int) $data['id_program'],
            ':hari'       => $hariDatetime,
            ':jam'        => $jam,
            ':lokasi'     => trim($data['lokasi']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $tanggal = trim($data['tanggal']);
        $jam     = trim($data['jam']);
        if (strlen($jam) === 5) {
            $jam .= ':00';
        }
        $hariDatetime = $tanggal . ' ' . $jam;

        $stmt = $this->db->prepare(
            'UPDATE jadwal
             SET id_tentor = :id_tentor, id_program = :id_program, hari = :hari, jam = :jam, lokasi = :lokasi
             WHERE id_jadwal = :id'
        );
        return $stmt->execute([
            ':id_tentor'  => (int) $data['id_tentor'],
            ':id_program' => (int) $data['id_program'],
            ':hari'       => $hariDatetime,
            ':jam'        => $jam,
            ':lokasi'     => trim($data['lokasi']),
            ':id'         => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM jadwal WHERE id_jadwal = :id');
        return $stmt->execute([':id' => $id]);
    }
}
