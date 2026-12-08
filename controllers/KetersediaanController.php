<?php
/** Menerima request ketersediaan alat dan meneruskannya ke service. */
class KetersediaanController extends Controller
{
    private KetersediaanService $service;

    public function __construct()
    {
        $this->service = new KetersediaanService();
    }

    // GET /ketersediaan?search=&kategori=&status=&page=1&per_page=20
    public function index(): void
    {
        $hasil = $this->service->daftar(
            [
                'search'   => $this->query('search', ''),
                'kategori' => $this->query('kategori', ''),
                'status'   => $this->query('status', ''),
            ],
            (int) $this->query('page', 1),
            (int) $this->query('per_page', 20)
        );
        $this->sukses($hasil['data'], ['meta' => $hasil['meta'], 'ringkasan' => $hasil['ringkasan']]);
    }
}
