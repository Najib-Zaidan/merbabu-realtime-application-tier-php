<?php
/** Validasi dan aturan bisnis Data Penyewa. */
class PenyewaService
{
    private PenyewaModel $model;

    public function __construct()
    {
        $this->model = new PenyewaModel();
    }

    public function daftar(string $cari, int $halaman, int $perHalaman): array
    {
        $halaman = max(1, $halaman);
        $perHalaman = min(200, max(1, $perHalaman));
        $hasil = $this->model->paginate($cari, $halaman, $perHalaman);
        return ['data' => $hasil['rows'], 'meta' => Validator::meta($halaman, $perHalaman, $hasil['total'])];
    }

    public function detail(int $id): array
    {
        return $this->model->find($id) ?? throw new ApiException('Data penyewa tidak ditemukan.', 404);
    }

    public function tambah(array $input): array
    {
        return $this->detail($this->model->insert($this->validasi($input)));
    }

    public function ubah(int $id, array $input): array
    {
        $lama = $this->detail($id);
        $this->model->update($id, $this->validasi($input + $lama));
        return $this->detail($id);
    }

    public function hapus(int $id): void
    {
        $this->detail($id);
        if ($this->model->punyaRiwayat($id)) {
            throw new ApiException('Penyewa memiliki riwayat penyewaan sehingga tidak dapat dihapus.', 409);
        }
        $this->model->delete($id);
    }

    private function validasi(array $d): array
    {
        $err = [];
        $bersih = [
            'nama_penyewa' => Validator::teks($d, 'nama_penyewa', 100, true, $err),
            'no_identitas' => Validator::teks($d, 'no_identitas', 30, false, $err),
            'no_telepon'   => Validator::teks($d, 'no_telepon', 20, true, $err),
            'email'        => Validator::teks($d, 'email', 100, false, $err),
            'alamat'       => Validator::teks($d, 'alamat', 5000, false, $err),
        ];

        if (!isset($err['no_telepon']) && !preg_match('/^\+?[0-9 \-]{8,20}$/', $bersih['no_telepon'])) {
            $err['no_telepon'] = 'Nomor telepon tidak valid.';
        }
        if ($bersih['email'] !== null && !filter_var($bersih['email'], FILTER_VALIDATE_EMAIL)) {
            $err['email'] = 'Format email tidak valid.';
        }
        if ($err) {
            throw new ApiException('Data tidak valid.', 422, $err);
        }
        return $bersih;
    }
}
