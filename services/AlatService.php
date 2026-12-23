<?php
/** Validasi dan aturan bisnis Data Alat. */
class AlatService
{
    private const STATUS = ['aktif', 'nonaktif'];

    private AlatModel $model;

    public function __construct()
    {
        $this->model = new AlatModel();
    }

    public function daftar(string $cari, string $status, int $halaman, int $perHalaman): array
    {
        if ($status !== '' && !in_array($status, self::STATUS, true)) {
            throw new ApiException('Filter status tidak valid.', 422);
        }
        $halaman = max(1, $halaman);
        $perHalaman = min(200, max(1, $perHalaman));
        $hasil = $this->model->paginate(['search' => $cari, 'status' => $status], $halaman, $perHalaman);
        return ['data' => $hasil['rows'], 'meta' => Validator::meta($halaman, $perHalaman, $hasil['total'])];
    }

    public function detail(int $id): array
    {
        return $this->model->find($id) ?? throw new ApiException('Data alat tidak ditemukan.', 404);
    }

    public function tambah(array $input): array
    {
        $data = $this->validasi($input + ['status_data' => 'aktif', 'jumlah_total' => 0], 0);
        return $this->detail($this->model->insert($data));
    }

    public function ubah(int $id, array $input): array
    {
        $lama = $this->detail($id);
        $data = $this->validasi($input + $lama, $id); // field yang tidak dikirim memakai nilai lama

        if ($lama['status_data'] === 'aktif') {
            if ($data['status_data'] === 'nonaktif') {
                $this->pastikanTidakDisewa($id);
            }
            $terpakai = $this->model->unitTerpakai($id);
            if ((int) $data['jumlah_total'] < $terpakai) {
                throw new ApiException('Data tidak valid.', 422, [
                    'jumlah_total' => "Tidak boleh kurang dari unit yang sedang terpakai ($terpakai).",
                ]);
            }
        }

        $this->model->update($id, $data);
        return $this->detail($id);
    }

    /** Alat tidak dihapus permanen karena dirujuk riwayat penyewaan. */
    public function nonaktifkan(int $id): void
    {
        $this->detail($id);
        $this->pastikanTidakDisewa($id);
        $this->model->nonaktifkan($id);
    }

    private function pastikanTidakDisewa(int $id): void
    {
        if ($this->model->sedangDisewa($id)) {
            throw new ApiException('Alat sedang disewa, tidak dapat dinonaktifkan.', 409);
        }
    }

    private function validasi(array $d, int $id): array
    {
        $err = [];
        $bersih = [
            'kode_alat'   => Validator::teks($d, 'kode_alat', 20, true, $err),
            'nama_alat'   => Validator::teks($d, 'nama_alat', 100, true, $err),
            'merek'       => Validator::teks($d, 'merek', 50, false, $err),
            'spesifikasi' => Validator::teks($d, 'spesifikasi', 5000, false, $err),
            'satuan'      => Validator::teks($d, 'satuan', 20, true, $err),
            'foto_alat'   => Validator::teks($d, 'foto_alat', 255, false, $err),
        ];

        if (!Validator::bulat($d['id_kategori'] ?? null, 1) || !(new KategoriModel())->ada((int) $d['id_kategori'])) {
            $err['id_kategori'] = 'Kategori wajib dipilih.';
        }
        if (!Validator::bulat($d['jumlah_total'] ?? null, 0)) {
            $err['jumlah_total'] = 'Jumlah harus bilangan bulat, minimal 0.';
        }
        if (!in_array($d['status_data'] ?? null, self::STATUS, true)) {
            $err['status_data'] = 'Pilih salah satu: ' . implode(', ', self::STATUS);
        }
        if (!isset($err['kode_alat']) && $this->model->kodeDipakai($bersih['kode_alat'], $id)) {
            $err['kode_alat'] = 'Kode alat sudah dipakai.';
        }
        if ($err) {
            throw new ApiException('Data tidak valid.', 422, $err);
        }

        return $bersih + [
            'id_kategori'  => (int) $d['id_kategori'],
            'jumlah_total' => (int) $d['jumlah_total'],
            'status_data'  => $d['status_data'],
        ];
    }
}
