<?php
/** DAO tabel data_alat. */
class AlatModel extends Model
{
    private const KOLOM_INT = ['id_alat', 'id_kategori', 'jumlah_total'];

    private const SELECT = "SELECT a.id_alat, a.id_kategori, k.nama_kategori AS kategori, a.kode_alat, a.nama_alat,
                                   a.merek, a.spesifikasi, a.jumlah_total, a.satuan, a.foto_alat, a.status_data
                            FROM data_alat a
                            JOIN kategori_alat k ON k.id_kategori = a.id_kategori";

    public function paginate(array $f, int $halaman, int $perHalaman): array
    {
        $where = [];
        $params = [];
        if ($f['search'] !== '') {
            $where[] = '(a.kode_alat LIKE :q1 OR a.nama_alat LIKE :q2)';
            $params[':q1'] = $params[':q2'] = $this->like($f['search']);
        }
        if ($f['status'] !== '') {
            $where[] = 'a.status_data = :status';
            $params[':status'] = $f['status'];
        }
        $where = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = (int) $this->fetchOne("SELECT COUNT(*) AS total FROM data_alat a $where", $params)['total'];
        $baris = $this->fetchAll(
            self::SELECT . " $where ORDER BY a.nama_alat, a.id_alat LIMIT :limit OFFSET :offset",
            $params + [':limit' => $perHalaman, ':offset' => ($halaman - 1) * $perHalaman]
        );

        return ['rows' => array_map(fn($r) => $this->keInt($r, self::KOLOM_INT), $baris), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $r = $this->fetchOne(self::SELECT . " WHERE a.id_alat = :id", [':id' => $id]);
        return $r ? $this->keInt($r, self::KOLOM_INT) : null;
    }

    public function kodeDipakai(string $kode, int $kecualiId): bool
    {
        return $this->fetchOne(
            "SELECT 1 AS ada FROM data_alat WHERE kode_alat = :kode AND id_alat <> :id",
            [':kode' => $kode, ':id' => $kecualiId]
        ) !== null;
    }

    /** Unit yang tidak ada di gudang: sedang disewa, dirawat, atau tidak layak. */
    public function unitTerpakai(int $id): int
    {
        $r = (new KetersediaanModel())->cariByAlat($id);
        return $r ? $r['sedang_disewa'] + $r['dalam_perawatan'] + $r['tidak_layak'] : 0;
    }

    public function sedangDisewa(int $id): bool
    {
        $r = (new KetersediaanModel())->cariByAlat($id);
        return $r !== null && $r['sedang_disewa'] > 0;
    }

    public function insert(array $d): int
    {
        $this->execute(
            "INSERT INTO data_alat
                (id_kategori, kode_alat, nama_alat, merek, spesifikasi, jumlah_total, satuan,
                 foto_alat, status_data, created_at, updated_at)
             VALUES (:kategori, :kode, :nama, :merek, :spesifikasi, :jumlah, :satuan, :foto, :status, NOW(), NOW())",
            $this->parameter($d)
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->execute(
            "UPDATE data_alat
             SET id_kategori = :kategori, kode_alat = :kode, nama_alat = :nama, merek = :merek,
                 spesifikasi = :spesifikasi, jumlah_total = :jumlah, satuan = :satuan,
                 foto_alat = :foto, status_data = :status, updated_at = NOW()
             WHERE id_alat = :id",
            $this->parameter($d) + [':id' => $id]
        );
    }

    public function nonaktifkan(int $id): void
    {
        $this->execute("UPDATE data_alat SET status_data = 'nonaktif', updated_at = NOW() WHERE id_alat = :id", [':id' => $id]);
    }

    private function parameter(array $d): array
    {
        return [
            ':kategori'    => (int) $d['id_kategori'],
            ':kode'        => $d['kode_alat'],
            ':nama'        => $d['nama_alat'],
            ':merek'       => $d['merek'],
            ':spesifikasi' => $d['spesifikasi'],
            ':jumlah'      => (int) $d['jumlah_total'],
            ':satuan'      => $d['satuan'],
            ':foto'        => $d['foto_alat'],
            ':status'      => $d['status_data'],
        ];
    }
}
