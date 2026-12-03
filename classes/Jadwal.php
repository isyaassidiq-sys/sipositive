
<?php
/**
 * Class Jadwal
 * Mengelola CRUD jadwal, tentor, program, dan siswa.
 *
 * Relasi:
 * jadwal -> tentor
 * jadwal -> program_bimbel
 * jadwal -> jadwal_siswa -> siswa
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
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM jadwal'
        )->fetchColumn();
    }

    public function countTodayByTentor(int $idTentor): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM jadwal
             WHERE id_tentor = :id_tentor
             AND DATE(hari) = CURDATE()'
        );

        $stmt->execute([':id_tentor' => $idTentor]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil semua jadwal beserta daftar siswa.
     */
    public function getAll(
        string $search = '',
        int $tentorId = 0,
        int $programId = 0
    ): array {

        $sql = 'SELECT
                    j.*,
                    t.nama_tentor,
                    p.nama_program,
                    p.jenjang,
                    p.durasi,
                    GROUP_CONCAT(
                        DISTINCT s.nama_siswa
                        ORDER BY s.nama_siswa
                        SEPARATOR ", "
                    ) AS daftar_siswa,
                    COUNT(DISTINCT s.id_siswa) AS jumlah_siswa,
                    MIN(s.program_bimbel) AS jenis_layanan

                FROM jadwal j

                INNER JOIN tentor t
                    ON j.id_tentor = t.id_tentor

                INNER JOIN program_bimbel p
                    ON j.id_program = p.id_program

                LEFT JOIN jadwal_siswa js
                    ON j.id_jadwal = js.id_jadwal

                LEFT JOIN siswa s
                    ON js.id_siswa = s.id_siswa

                WHERE 1=1';

        $params = [];

        if ($search !== '') {
            $sql .= ' AND (
                t.nama_tentor LIKE :s1
                OR p.nama_program LIKE :s2
                OR p.jenjang LIKE :s3
                OR j.lokasi LIKE :s4
                OR DATE_FORMAT(j.hari, "%Y-%m-%d") LIKE :s5
                OR EXISTS (
                    SELECT 1
                    FROM jadwal_siswa js2
                    INNER JOIN siswa s2
                        ON js2.id_siswa = s2.id_siswa
                    WHERE js2.id_jadwal = j.id_jadwal
                    AND s2.nama_siswa LIKE :s6
                )
            )';

            $term = '%' . $search . '%';

            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
            $params[':s5'] = $term;
            $params[':s6'] = $term;
        }

        if ($tentorId > 0) {
            $sql .= ' AND j.id_tentor = :id_tentor';
            $params[':id_tentor'] = $tentorId;
        }

        if ($programId > 0) {
            $sql .= ' AND j.id_program = :id_program';
            $params[':id_program'] = $programId;
        }

        $sql .= '
            GROUP BY j.id_jadwal
            ORDER BY j.hari ASC, j.jam ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil ID siswa yang mengikuti suatu jadwal.
     */
    public function getStudentIds(int $idJadwal): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_siswa
             FROM jadwal_siswa
             WHERE id_jadwal = :id
             ORDER BY id_siswa ASC'
        );

        $stmt->execute([':id' => $idJadwal]);

        return array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    /**
     * Mengambil daftar siswa berdasarkan jadwal.
     */
    public function getStudents(int $idJadwal): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*
             FROM siswa s
             INNER JOIN jadwal_siswa js
                ON s.id_siswa = js.id_siswa
             WHERE js.id_jadwal = :id
             ORDER BY s.nama_siswa ASC'
        );

        $stmt->execute([':id' => $idJadwal]);

        return $stmt->fetchAll();
    }

    /**
     * Memvalidasi siswa dan kapasitas layanan.
     */
    private function validateStudents(array $studentIds): array
    {
        $studentIds = array_values(
            array_unique(
                array_filter(
                    array_map('intval', $studentIds),
                    fn($id) => $id > 0
                )
            )
        );

        if (empty($studentIds)) {
            throw new InvalidArgumentException(
                'Minimal pilih satu siswa untuk jadwal.'
            );
        }

        $placeholders = implode(
            ', ',
            array_fill(0, count($studentIds), '?')
        );

        $stmt = $this->db->prepare(
            "SELECT id_siswa, nama_siswa, program_bimbel
             FROM siswa
             WHERE id_siswa IN ($placeholders)"
        );

        $stmt->execute($studentIds);

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($students) !== count($studentIds)) {
            throw new InvalidArgumentException(
                'Terdapat siswa yang tidak ditemukan.'
            );
        }

        $jenisLayanan = array_unique(
            array_column($students, 'program_bimbel')
        );

        if (count($jenisLayanan) !== 1) {
            throw new InvalidArgumentException(
                'Siswa Reguler dan Privat tidak boleh dicampur dalam satu jadwal.'
            );
        }

        $layanan = reset($jenisLayanan);

        if (!in_array($layanan, ['Reguler', 'Privat'], true)) {
            throw new InvalidArgumentException(
                'Jenis layanan siswa tidak valid.'
            );
        }

        $maksimal = ($layanan === 'Reguler') ? 5 : 2;

        if (count($students) > $maksimal) {
            throw new InvalidArgumentException(
                "Kapasitas program {$layanan} maksimal {$maksimal} siswa. " .
                "Jumlah siswa yang dipilih: " . count($students) . "."
            );
        }

        return $studentIds;
    }

    /**
     * Menyimpan relasi siswa ke jadwal.
     */
    private function saveStudents(
        int $idJadwal,
        array $studentIds
    ): void {

        $studentIds = $this->validateStudents($studentIds);

        $stmt = $this->db->prepare(
            'INSERT INTO jadwal_siswa (id_jadwal, id_siswa)
             VALUES (:id_jadwal, :id_siswa)'
        );

        foreach ($studentIds as $idSiswa) {
            $stmt->execute([
                ':id_jadwal' => $idJadwal,
                ':id_siswa' => $idSiswa,
            ]);
        }
    }

    /**
     * Mengambil jadwal terdekat.
     */
    public function getUpcoming(
        ?int $tentorId = null,
        int $limit = 5
    ): array {

        $sql = 'SELECT j.*, t.nama_tentor,
                       p.nama_program, p.jenjang
                FROM jadwal j
                INNER JOIN tentor t
                    ON j.id_tentor = t.id_tentor
                INNER JOIN program_bimbel p
                    ON j.id_program = p.id_program
                WHERE DATE(j.hari) >= CURDATE()';

        $params = [];

        if ($tentorId !== null) {
            $sql .= ' AND j.id_tentor = :id_tentor';
            $params[':id_tentor'] = $tentorId;
        }

        $sql .= ' ORDER BY j.hari ASC, j.jam ASC
                  LIMIT ' . max(1, (int) $limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            $fallbackSql = 'SELECT j.*, t.nama_tentor,
                                   p.nama_program, p.jenjang
                            FROM jadwal j
                            INNER JOIN tentor t
                                ON j.id_tentor = t.id_tentor
                            INNER JOIN program_bimbel p
                                ON j.id_program = p.id_program';

            $fallbackParams = [];

            if ($tentorId !== null) {
                $fallbackSql .= ' WHERE j.id_tentor = :id_tentor';
                $fallbackParams[':id_tentor'] = $tentorId;
            }

            $fallbackSql .= ' ORDER BY j.hari DESC, j.jam DESC
                              LIMIT ' . max(1, (int) $limit);

            $stmtFallback = $this->db->prepare($fallbackSql);
            $stmtFallback->execute($fallbackParams);

            $rows = $stmtFallback->fetchAll();
        }

        return $rows;
    }

    /**
     * Mengambil jadwal terbaru.
     */
    public function getRecent(
        int $limit = 3,
        ?int $tentorId = null
    ): array {

        $sql = 'SELECT j.id_jadwal, j.hari, j.jam, j.lokasi,
                       p.nama_program, t.nama_tentor
                FROM jadwal j
                INNER JOIN tentor t
                    ON j.id_tentor = t.id_tentor
                INNER JOIN program_bimbel p
                    ON j.id_program = p.id_program';

        $params = [];

        if ($tentorId !== null) {
            $sql .= ' WHERE j.id_tentor = :id_tentor';
            $params[':id_tentor'] = $tentorId;
        }

        $sql .= ' ORDER BY j.id_jadwal DESC
                  LIMIT ' . max(1, (int) $limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil detail jadwal.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT j.*, t.nama_tentor,
                    p.nama_program, p.jenjang
             FROM jadwal j
             INNER JOIN tentor t
                ON j.id_tentor = t.id_tentor
             INNER JOIN program_bimbel p
                ON j.id_program = p.id_program
             WHERE j.id_jadwal = :id
             LIMIT 1'
        );

        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Membuat jadwal beserta siswa.
     */
    public function create(array $data): int
    {
        $studentIds = $data['id_siswa'] ?? [];

        if (!is_array($studentIds)) {
            throw new InvalidArgumentException(
                'Daftar siswa tidak valid.'
            );
        }

        $studentIds = $this->validateStudents($studentIds);

        $tanggal = trim($data['tanggal']);
        $jam = trim($data['jam']);

        if (strlen($jam) === 5) {
            $jam .= ':00';
        }

        $hariDatetime = $tanggal . ' ' . $jam;

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO jadwal
                 (id_tentor, id_program, hari, jam, lokasi)
                 VALUES
                 (:id_tentor, :id_program, :hari, :jam, :lokasi)'
            );

            $stmt->execute([
                ':id_tentor' => (int) $data['id_tentor'],
                ':id_program' => (int) $data['id_program'],
                ':hari' => $hariDatetime,
                ':jam' => $jam,
                ':lokasi' => trim($data['lokasi']),
            ]);

            $idJadwal = (int) $this->db->lastInsertId();

            $this->saveStudents($idJadwal, $studentIds);

            $this->db->commit();

            return $idJadwal;

        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $ex;
        }
    }

    /**
     * Memperbarui jadwal beserta daftar siswa.
     */
    public function update(int $id, array $data): bool
    {
        $studentIds = $data['id_siswa'] ?? [];

        if (!is_array($studentIds)) {
            throw new InvalidArgumentException(
                'Daftar siswa tidak valid.'
            );
        }

        $studentIds = $this->validateStudents($studentIds);

        $tanggal = trim($data['tanggal']);
        $jam = trim($data['jam']);

        if (strlen($jam) === 5) {
            $jam .= ':00';
        }

        $hariDatetime = $tanggal . ' ' . $jam;

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'UPDATE jadwal SET
                    id_tentor = :id_tentor,
                    id_program = :id_program,
                    hari = :hari,
                    jam = :jam,
                    lokasi = :lokasi
                 WHERE id_jadwal = :id'
            );

            $stmt->execute([
                ':id_tentor' => (int) $data['id_tentor'],
                ':id_program' => (int) $data['id_program'],
                ':hari' => $hariDatetime,
                ':jam' => $jam,
                ':lokasi' => trim($data['lokasi']),
                ':id' => $id,
            ]);

            $hapus = $this->db->prepare(
                'DELETE FROM jadwal_siswa
                 WHERE id_jadwal = :id'
            );

            $hapus->execute([':id' => $id]);

            $this->saveStudents($id, $studentIds);

            $this->db->commit();

            return true;

        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $ex;
        }
    }

    /**
     * Menghapus jadwal.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM jadwal WHERE id_jadwal = :id'
        );

        return $stmt->execute([':id' => $id]);
    }
}
