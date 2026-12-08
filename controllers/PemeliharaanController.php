<?php
/** Endpoint CRUD pemeliharaan alat. Validasi dan aturan bisnis ada di PemeliharaanService. */
class PemeliharaanController extends Controller
{
    private PemeliharaanService $service;

    public function __construct()
    {
        $this->service = new PemeliharaanService();
    }

    // GET /pemeliharaan?search=&status=&jenis=&page=1&per_page=20
    public function index(): void
    {
        $hasil = $this->service->daftar(
            [
                'search' => $this->query('search', ''),
                'status' => $this->query('status', ''),
                'jenis'  => $this->query('jenis', ''),
            ],
            (int) $this->query('page', 1),
            (int) $this->query('per_page', 20)
        );
        $this->sukses($hasil['data'], ['meta' => $hasil['meta']]);
    }

    // GET /pemeliharaan/{id}
    public function show(string $id): void
    {
        $this->sukses($this->service->detail((int) $id));
    }

    // GET /pemeliharaan/opsi-alat
    public function opsiAlat(): void
    {
        $this->sukses($this->service->opsiAlat());
    }

    // POST /pemeliharaan
    public function store(): void
    {
        $this->sukses($this->service->tambah($this->body()), [], 201);
    }

    // PUT /pemeliharaan/{id}
    public function update(string $id): void
    {
        $this->sukses($this->service->ubah((int) $id, $this->body()));
    }

    // DELETE /pemeliharaan/{id}
    public function destroy(string $id): void
    {
        $this->service->hapus((int) $id);
        $this->sukses(['message' => 'Data pemeliharaan dihapus.']);
    }
}
