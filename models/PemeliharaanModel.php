<?php
/** DAO tabel pemeliharaan_alat: semua SQL pemeliharaan ada di sini. */
class PemeliharaanModel extends Model
{
    private const KOLOM_INT = ['id_pemeliharaan', 'id_alat', 'jumlah_unit', 'id_petugas'];

    private const SELECT = "SELECT p.id_pemeliharaan, p.id_alat, a.kode_alat, a.nama_alat,
                                   p.tanggal_pemeliharaan, p.jenis_pemeliharaan, p.jumlah_unit,
                                   p.deskripsi, p.status_pemeliharaan, p.id_petugas, u.nama_petugas,
                                   p.created_at, p.updated_at
                            FROM pemeliharaan_alat p
                            JOIN data_alat a ON a.id_alat = p.id_alat
                            LEFT JOIN data_petugas u ON u.id_petugas = p.id_petugas";

    public function paginate(array $filter, int $halaman, int $perHalaman): array
    {
        [$where, $params] = $this->kondisi($filter);

        $total = (int) $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM pemeliharaan_alat p JOIN data_alat a ON a.id_alat = p.id_alat $where",
            $params
        )['total'];

        $baris = $this->fetchAll(
            self::SELECT . " $where ORDER BY p.tanggal_pemeliharaan DESC, p.id_pemeliharaan DESC
                             LIMIT :limit OFFSET :offset",
            $params + [':limit' => $perHalaman, ':offset' => ($halaman - 1) * $perHalaman]
        );

        return [
            'rows'  => array_map(fn($r) => $this->keInt($r, self::KOLOM_INT), $baris),
            'total' => $total,
        ];
    }

    public function find(int $id): ?array
    {
        $r = $this->fetchOne(self::SELECT . " WHERE p.id_pemeliharaan = :id", [':id' => $id]);
        return $r ? $this->keInt($r, self::KOLOM_INT) : null;
    }

    public function insert(array $d): int
    {
        $this->execute(
            "INSERT INTO pemeliharaan_alat
                (id_alat, tanggal_pemeliharaan, jenis_pemeliharaan, jumlah_unit, deskripsi,
                 status_pemeliharaan, id_petugas, created_at, updated_at)
             VALUES (:id_alat, :tanggal, :jenis, :jumlah, :deskripsi, :status, :petugas, NOW(), NOW())",
            $this->parameter($d)
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->execute(
            "UPDATE pemeliharaan_alat
             SET id_alat = :id_alat, tanggal_pemeliharaan = :tanggal, jenis_pemeliharaan = :jenis,
                 jumlah_unit = :jumlah, deskripsi = :deskripsi, status_pemeliharaan = :status,
                 id_petugas = :petugas, updated_at = NOW()
             WHERE id_pemeliharaan = :id",
            $this->parameter($d) + [':id' => $id]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute("DELETE FROM pemeliharaan_alat WHERE id_pemeliharaan = :id", [':id' => $id]) > 0;
    }

    public function petugasAda(int $idPetugas): bool
    {
        return $this->fetchOne(
            "SELECT 1 AS ada FROM data_petugas WHERE id_petugas = :id AND status_akun = 'aktif'",
            [':id' => $idPetugas]
        ) !== null;
    }

    /** Alat aktif untuk dropdown form pemeliharaan. */
    public function opsiAlat(): array
    {
        $baris = $this->fetchAll(
            "SELECT id_alat, kode_alat, nama_alat, jumlah_total
             FROM data_alat WHERE status_data = 'aktif' ORDER BY nama_alat"
        );
        return array_map(fn($r) => $this->keInt($r, ['id_alat', 'jumlah_total']), $baris);
    }

    private function parameter(array $d): array
    {
        return [
            ':id_alat'   => (int) $d['id_alat'],
            ':tanggal'   => $d['tanggal_pemeliharaan'],
            ':jenis'     => $d['jenis_pemeliharaan'],
            ':jumlah'    => (int) $d['jumlah_unit'],
            ':deskripsi' => $d['deskripsi'],
            ':status'    => $d['status_pemeliharaan'],
            ':petugas'   => isset($d['id_petugas']) ? (int) $d['id_petugas'] : null,
        ];
    }

    private function kondisi(array $f): array
    {
        $where = [];
        $params = [];
        if (!empty($f['search'])) {
            $where[] = '(a.kode_alat LIKE :q1 OR a.nama_alat LIKE :q2 OR p.deskripsi LIKE :q3)';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = $this->like($f['search']);
        }
        if (!empty($f['status'])) {
            $where[] = 'p.status_pemeliharaan = :status';
            $params[':status'] = $f['status'];
        }
        if (!empty($f['jenis'])) {
            $where[] = 'p.jenis_pemeliharaan = :jenis';
            $params[':jenis'] = $f['jenis'];
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }
}
