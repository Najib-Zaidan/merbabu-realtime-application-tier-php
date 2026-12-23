<?php
/** DAO tabel kategori_alat. */
class KategoriModel extends Model
{
    public function semua(): array
    {
        $baris = $this->fetchAll("SELECT id_kategori, nama_kategori, deskripsi FROM kategori_alat ORDER BY nama_kategori");
        return array_map(fn($r) => $this->keInt($r, ['id_kategori']), $baris);
    }

    public function ada(int $id): bool
    {
        return $this->fetchOne("SELECT 1 AS ada FROM kategori_alat WHERE id_kategori = :id", [':id' => $id]) !== null;
    }
}
