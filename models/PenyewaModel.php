<?php
/** DAO tabel data_penyewa. */
class PenyewaModel extends Model
{
    private const SELECT = "SELECT id_penyewa, nama_penyewa, no_identitas, no_telepon, email, alamat FROM data_penyewa";

    public function paginate(string $cari, int $halaman, int $perHalaman): array
    {
        $where = '';
        $params = [];
        if ($cari !== '') {
            $where = 'WHERE nama_penyewa LIKE :q1 OR no_identitas LIKE :q2 OR no_telepon LIKE :q3';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = $this->like($cari);
        }

        $total = (int) $this->fetchOne("SELECT COUNT(*) AS total FROM data_penyewa $where", $params)['total'];
        $baris = $this->fetchAll(
            self::SELECT . " $where ORDER BY id_penyewa DESC LIMIT :limit OFFSET :offset",
            $params + [':limit' => $perHalaman, ':offset' => ($halaman - 1) * $perHalaman]
        );

        return ['rows' => array_map(fn($r) => $this->keInt($r, ['id_penyewa']), $baris), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $r = $this->fetchOne(self::SELECT . " WHERE id_penyewa = :id", [':id' => $id]);
        return $r ? $this->keInt($r, ['id_penyewa']) : null;
    }

    public function punyaRiwayat(int $id): bool
    {
        return $this->fetchOne("SELECT 1 AS ada FROM data_penyewaan WHERE id_penyewa = :id LIMIT 1", [':id' => $id]) !== null;
    }

    public function insert(array $d): int
    {
        $this->execute(
            "INSERT INTO data_penyewa (nama_penyewa, no_identitas, no_telepon, email, alamat, created_at, updated_at)
             VALUES (:nama, :identitas, :telepon, :email, :alamat, NOW(), NOW())",
            $this->parameter($d)
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->execute(
            "UPDATE data_penyewa
             SET nama_penyewa = :nama, no_identitas = :identitas, no_telepon = :telepon,
                 email = :email, alamat = :alamat, updated_at = NOW()
             WHERE id_penyewa = :id",
            $this->parameter($d) + [':id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->execute("DELETE FROM data_penyewa WHERE id_penyewa = :id", [':id' => $id]);
    }

    private function parameter(array $d): array
    {
        return [
            ':nama'      => $d['nama_penyewa'],
            ':identitas' => $d['no_identitas'],
            ':telepon'   => $d['no_telepon'],
            ':email'     => $d['email'],
            ':alamat'    => $d['alamat'],
        ];
    }
}
