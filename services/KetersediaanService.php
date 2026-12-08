<?php
/** Logika bisnis ketersediaan alat: validasi parameter lalu memanggil DAO. */
class KetersediaanService
{
    private const STATUS = ['Tersedia', 'Terbatas', 'Habis'];

    private KetersediaanModel $model;

    public function __construct()
    {
        $this->model = new KetersediaanModel();
    }

    public function daftar(array $filter, int $halaman, int $perHalaman): array
    {
        if (!empty($filter['status']) && !in_array($filter['status'], self::STATUS, true)) {
            throw new ApiException('Filter status tidak valid.', 422, [
                'status' => 'Pilih salah satu: ' . implode(', ', self::STATUS),
            ]);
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
            'ringkasan' => $this->model->ringkasan(),
        ];
    }
}
