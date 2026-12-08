<?php
/**
 * Logika bisnis pemeliharaan alat: validasi input dan aturan stok,
 * lalu memanggil DAO. Controller tidak boleh melewati lapisan ini.
 */
class PemeliharaanService
{
    private const JENIS  = ['pemeriksaan', 'perawatan', 'perbaikan'];
    private const STATUS = ['dijadwalkan', 'proses', 'selesai'];

    private PemeliharaanModel $model;
    private KetersediaanModel $ketersediaan;

    public function __construct()
    {
        $this->model = new PemeliharaanModel();
        $this->ketersediaan = new KetersediaanModel();
    }

    public function daftar(array $filter, int $halaman, int $perHalaman): array
    {
        if (!empty($filter['status']) && !in_array($filter['status'], self::STATUS, true)) {
            throw new ApiException('Filter status tidak valid.', 422);
        }
        if (!empty($filter['jenis']) && !in_array($filter['jenis'], self::JENIS, true)) {
            throw new ApiException('Filter jenis tidak valid.', 422);
        }
        $halaman = max(1, $halaman);
        $perHalaman = min(200, max(1, $perHalaman));

        $hasil = $this->model->paginate($filter, $halaman, $perHalaman);
        return [
            'data' => $hasil['rows'],
            'meta' => [
                'page'        => $halaman,
                'per_page'    => $perHalaman,
                'total'       => $hasil['total'],
                'total_pages' => (int) ceil($hasil['total'] / $perHalaman),
            ],
        ];
    }

    public function detail(int $id): array
    {
        return $this->harusAda($id);
    }

    public function opsiAlat(): array
    {
        return $this->model->opsiAlat();
    }

    public function tambah(array $input): array
    {
        $data = $input + ['status_pemeliharaan' => 'dijadwalkan', 'id_petugas' => null];
        $this->validasi($data, null);
        $id = $this->model->insert($data);
        return $this->harusAda($id);
    }

    public function ubah(int $id, array $input): array
    {
        $lama = $this->harusAda($id);

        // Field yang tidak dikirim memakai nilai lama.
        $data = $input + $lama;

        if ($lama['status_pemeliharaan'] === 'selesai' && $data['status_pemeliharaan'] !== 'selesai') {
            throw new ApiException('Pemeliharaan yang sudah selesai tidak dapat dibuka kembali.', 422, [
                'status_pemeliharaan' => 'Status selesai bersifat final.',
            ]);
        }

        $this->validasi($data, $lama);
        $this->model->update($id, $data);
        return $this->harusAda($id);
    }

    public function hapus(int $id): void
    {
        $data = $this->harusAda($id);
        if ($data['status_pemeliharaan'] === 'selesai') {
            throw new ApiException('Riwayat pemeliharaan yang sudah selesai tidak boleh dihapus.', 409);
        }
        $this->model->delete($id);
    }

    // ------------------------------------------------------------------

    private function harusAda(int $id): array
    {
        $data = $this->model->find($id);
        if ($data === null) {
            throw new ApiException('Data pemeliharaan tidak ditemukan.', 404);
        }
        return $data;
    }

    /** $lama berisi data sebelum diubah (null saat tambah baru). */
    private function validasi(array $d, ?array $lama): void
    {
        $err = [];

        if (!isset($d['id_alat']) || !ctype_digit((string) $d['id_alat']) || (int) $d['id_alat'] < 1) {
            $err['id_alat'] = 'Alat wajib dipilih.';
        }

        $tgl = DateTime::createFromFormat('Y-m-d', (string) ($d['tanggal_pemeliharaan'] ?? ''));
        if (!$tgl || $tgl->format('Y-m-d') !== $d['tanggal_pemeliharaan']) {
            $err['tanggal_pemeliharaan'] = 'Tanggal wajib diisi dengan format YYYY-MM-DD.';
        }

        if (!in_array($d['jenis_pemeliharaan'] ?? null, self::JENIS, true)) {
            $err['jenis_pemeliharaan'] = 'Pilih salah satu: ' . implode(', ', self::JENIS);
        }

        if (!in_array($d['status_pemeliharaan'] ?? null, self::STATUS, true)) {
            $err['status_pemeliharaan'] = 'Pilih salah satu: ' . implode(', ', self::STATUS);
        }

        if (!isset($d['jumlah_unit']) || !ctype_digit((string) $d['jumlah_unit']) || (int) $d['jumlah_unit'] < 1) {
            $err['jumlah_unit'] = 'Jumlah unit harus bilangan bulat lebih dari 0.';
        }

        if (trim((string) ($d['deskripsi'] ?? '')) === '') {
            $err['deskripsi'] = 'Deskripsi wajib diisi.';
        }

        if ($err) {
            throw new ApiException('Data tidak valid.', 422, $err);
        }

        $this->validasiStok($d, $lama);

        if (isset($d['id_petugas']) && !$this->model->petugasAda((int) $d['id_petugas'])) {
            throw new ApiException('Data tidak valid.', 422, ['id_petugas' => 'Petugas tidak ditemukan atau tidak aktif.']);
        }
    }

    private function validasiStok(array $d, ?array $lama): void
    {
        $stok = $this->ketersediaan->cariByAlat((int) $d['id_alat']);
        if ($stok === null) {
            throw new ApiException('Data tidak valid.', 422, ['id_alat' => 'Alat tidak ditemukan atau nonaktif.']);
        }

        $jumlah = (int) $d['jumlah_unit'];
        if ($jumlah > $stok['jumlah_total']) {
            throw new ApiException('Data tidak valid.', 422, [
                'jumlah_unit' => "Melebihi total unit alat ({$stok['jumlah_total']}).",
            ]);
        }

        // Hanya pemeliharaan 'proses' yang mengurangi stok, jadi hanya itu yang dicek ke stok tersedia.
        if ($d['status_pemeliharaan'] === 'proses') {
            $tersedia = $stok['tersedia'];
            // Unit milik catatan ini sendiri sudah terhitung jika sebelumnya juga 'proses' pada alat yang sama.
            if ($lama && $lama['status_pemeliharaan'] === 'proses' && (int) $lama['id_alat'] === (int) $d['id_alat']) {
                $tersedia += (int) $lama['jumlah_unit'];
            }
            if ($jumlah > $tersedia) {
                throw new ApiException('Stok tersedia tidak cukup untuk diproses.', 422, [
                    'jumlah_unit' => "Unit tersedia saat ini hanya $tersedia.",
                ]);
            }
        }
    }
}
