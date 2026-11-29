<?php
/**
 * Class Nilai
 * Mengelola CRUD, rekap, riwayat, detail nilai & evaluasi siswa (tabel: nilai).
 */

class Nilai
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM nilai')->fetchColumn();
    }

    public function countThisWeek(): int
    {
        $sql = 'SELECT COUNT(*) FROM nilai WHERE YEARWEEK(tanggal_penilaian, 1) = YEARWEEK(CURDATE(), 1)';
        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getDistinctMapel(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT mata_pelajaran FROM nilai ORDER BY mata_pelajaran ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getDistinctHuruf(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT nilai_huruf FROM nilai ORDER BY nilai_huruf ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getAll(string $search = '', string $mapelFilter = '', string $hurufFilter = ''): array
    {
        $sql = 'SELECT n.*, s.nama_siswa, s.kelas
                FROM nilai n
                INNER JOIN siswa s ON n.id_siswa = s.id_siswa
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (s.nama_siswa LIKE :s1 OR n.mata_pelajaran LIKE :s2 OR n.nilai_huruf LIKE :s3 OR n.deskripsi_evaluasi LIKE :s4)';
            $term = '%' . $search . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        if ($mapelFilter !== '') {
            $sql .= ' AND n.mata_pelajaran = :mapel';
            $params[':mapel'] = $mapelFilter;
        }

        if ($hurufFilter !== '') {
            $sql .= ' AND n.nilai_huruf = :huruf';
            $params[':huruf'] = $hurufFilter;
        }

        $sql .= ' ORDER BY n.tanggal_penilaian DESC, n.id_nilai DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRecent(int $limit = 3): array
    {
        $sql = 'SELECT n.*, s.nama_siswa
                FROM nilai n
                INNER JOIN siswa s ON n.id_siswa = s.id_siswa
                ORDER BY n.id_nilai DESC
                LIMIT ' . (int) $limit;
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT n.*, s.nama_siswa, s.kelas, s.no_hp, s.alamat
             FROM nilai n
             INNER JOIN siswa s ON n.id_siswa = s.id_siswa
             WHERE n.id_nilai = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getBySiswaId(int $idSiswa): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM nilai WHERE id_siswa = :id_siswa ORDER BY tanggal_penilaian DESC, id_nilai DESC'
        );
        $stmt->execute([':id_siswa' => $idSiswa]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $angka = (int) $data['nilai_angka'];
        $huruf = trim($data['nilai_huruf']) !== '' ? strtoupper(trim($data['nilai_huruf'])) : self::konversiHuruf($angka);

        $stmt = $this->db->prepare(
            'INSERT INTO nilai (id_siswa, mata_pelajaran, tanggal_penilaian, nilai_angka, nilai_huruf, deskripsi_evaluasi)
             VALUES (:id_siswa, :mata_pelajaran, :tanggal_penilaian, :nilai_angka, :nilai_huruf, :deskripsi_evaluasi)'
        );
        $stmt->execute([
            ':id_siswa'           => (int) $data['id_siswa'],
            ':mata_pelajaran'     => trim($data['mata_pelajaran']),
            ':tanggal_penilaian'  => trim($data['tanggal_penilaian']),
            ':nilai_angka'        => $angka,
            ':nilai_huruf'        => $huruf,
            ':deskripsi_evaluasi' => trim($data['deskripsi_evaluasi']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $angka = (int) $data['nilai_angka'];
        $huruf = trim($data['nilai_huruf']) !== '' ? strtoupper(trim($data['nilai_huruf'])) : self::konversiHuruf($angka);

        $stmt = $this->db->prepare(
            'UPDATE nilai
             SET id_siswa = :id_siswa,
                 mata_pelajaran = :mata_pelajaran,
                 tanggal_penilaian = :tanggal_penilaian,
                 nilai_angka = :nilai_angka,
                 nilai_huruf = :nilai_huruf,
                 deskripsi_evaluasi = :deskripsi_evaluasi
             WHERE id_nilai = :id'
        );
        return $stmt->execute([
            ':id_siswa'           => (int) $data['id_siswa'],
            ':mata_pelajaran'     => trim($data['mata_pelajaran']),
            ':tanggal_penilaian'  => trim($data['tanggal_penilaian']),
            ':nilai_angka'        => $angka,
            ':nilai_huruf'        => $huruf,
            ':deskripsi_evaluasi' => trim($data['deskripsi_evaluasi']),
            ':id'                 => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM nilai WHERE id_nilai = :id');
        return $stmt->execute([':id' => $id]);
    }

    public static function konversiHuruf(int $angka): string
    {
        if ($angka >= 88) {
            return 'A';
        }
        if ($angka >= 80) {
            return 'B+';
        }
        if ($angka >= 72) {
            return 'B';
        }
        if ($angka >= 65) {
            return 'C+';
        }
        if ($angka >= 55) {
            return 'C';
        }
        if ($angka >= 40) {
            return 'D';
        }
        return 'E';
    }
}
