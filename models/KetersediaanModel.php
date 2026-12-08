<?php
/**
 * DAO ketersediaan alat. Rumus (sama dengan view v_ketersediaan_alat):
 *   tersedia = jumlah_total - sedang_disewa - dalam_perawatan - tidak_layak
 *
 * sedang_disewa   : unit pada penyewaan 'berlangsung' yang belum dikembalikan
 * dalam_perawatan : unit pemeliharaan berstatus 'proses'
 * tidak_layak     : unit yang dikembalikan dengan kondisi rusak_berat atau hilang
 */
class KetersediaanModel extends Model
{
    private const KOLOM_INT = ['id_alat', 'jumlah_total', 'sedang_disewa', 'dalam_perawatan', 'tidak_layak', 'tersedia'];

    private function cte(): string
    {
        return <<<SQL
        WITH dasar AS (
            SELECT a.id_alat, a.kode_alat, a.nama_alat, k.nama_kategori AS kategori, a.jumlah_total,
                   GREATEST(COALESCE(s.disewa, 0) - COALESCE(s.kembali, 0), 0) AS sedang_disewa,
                   COALESCE(p.unit, 0) AS dalam_perawatan,
                   COALESCE(r.unit, 0) AS tidak_layak
            FROM data_alat a
            JOIN kategori_alat k ON k.id_kategori = a.id_kategori
            LEFT JOIN (
                SELECT dp.id_alat,
                       SUM(dp.jumlah_disewa) AS disewa,
                       SUM(COALESCE(x.kembali, 0)) AS kembali
                FROM detail_penyewaan dp
                JOIN data_penyewaan dn ON dn.id_penyewaan = dp.id_penyewaan
                                      AND dn.status_penyewaan = 'berlangsung'
                LEFT JOIN (
                    SELECT id_detail_penyewaan, SUM(jumlah_kembali) AS kembali
                    FROM detail_pengembalian
                    GROUP BY id_detail_penyewaan
                ) x ON x.id_detail_penyewaan = dp.id_detail_penyewaan
                GROUP BY dp.id_alat
            ) s ON s.id_alat = a.id_alat
            LEFT JOIN (
                SELECT id_alat, SUM(jumlah_unit) AS unit
                FROM pemeliharaan_alat
                WHERE status_pemeliharaan = 'proses'
                GROUP BY id_alat
            ) p ON p.id_alat = a.id_alat
            LEFT JOIN (
                SELECT dp.id_alat, SUM(dk.jumlah_kembali) AS unit
                FROM detail_pengembalian dk
                JOIN detail_penyewaan dp ON dp.id_detail_penyewaan = dk.id_detail_penyewaan
                WHERE dk.kondisi_alat IN ('rusak_berat', 'hilang')
                GROUP BY dp.id_alat
            ) r ON r.id_alat = a.id_alat
            WHERE a.status_data = 'aktif'
        ),
        hitung AS (
            SELECT d.*, GREATEST(d.jumlah_total - d.sedang_disewa - d.dalam_perawatan - d.tidak_layak, 0) AS tersedia
            FROM dasar d
        ),
        ketersediaan AS (
            SELECT h.*,
                   CASE WHEN h.tersedia = 0 THEN 'Habis'
                        WHEN h.tersedia * 5 < h.jumlah_total THEN 'Terbatas'
                        ELSE 'Tersedia' END AS status
            FROM hitung h
        )
        SQL;
    }

    public function paginate(array $filter, int $halaman, int $perHalaman): array
    {
        [$where, $params] = $this->kondisi($filter);

        $total = (int) $this->fetchOne(
            $this->cte() . "SELECT COUNT(*) AS total FROM ketersediaan $where",
            $params
        )['total'];

        $baris = $this->fetchAll(
            $this->cte() . "SELECT * FROM ketersediaan $where ORDER BY nama_alat LIMIT :limit OFFSET :offset",
            $params + [':limit' => $perHalaman, ':offset' => ($halaman - 1) * $perHalaman]
        );

        return [
            'rows'  => array_map(fn($r) => $this->keInt($r, self::KOLOM_INT), $baris),
            'total' => $total,
        ];
    }

    public function ringkasan(): array
    {
        $r = $this->fetchOne(
            $this->cte() . "SELECT COUNT(*) AS jenis_alat,
                                   COALESCE(SUM(jumlah_total), 0) AS total_unit,
                                   COALESCE(SUM(tersedia), 0) AS tersedia,
                                   COALESCE(SUM(sedang_disewa), 0) AS sedang_disewa,
                                   COALESCE(SUM(dalam_perawatan), 0) AS dalam_perawatan
                            FROM ketersediaan"
        );
        return $this->keInt($r, array_keys($r));
    }

    /** Ketersediaan satu alat (dipakai untuk validasi pemeliharaan). */
    public function cariByAlat(int $idAlat): ?array
    {
        $r = $this->fetchOne(
            $this->cte() . "SELECT * FROM ketersediaan WHERE id_alat = :id",
            [':id' => $idAlat]
        );
        return $r ? $this->keInt($r, self::KOLOM_INT) : null;
    }

    private function kondisi(array $f): array
    {
        $where = [];
        $params = [];
        if (!empty($f['search'])) {
            $where[] = '(kode_alat LIKE :q1 OR nama_alat LIKE :q2)';
            $params[':q1'] = $params[':q2'] = $this->like($f['search']);
        }
        if (!empty($f['kategori'])) {
            $where[] = 'kategori = :kategori';
            $params[':kategori'] = $f['kategori'];
        }
        if (!empty($f['status'])) {
            $where[] = 'status = :status';
            $params[':status'] = $f['status'];
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }
}
