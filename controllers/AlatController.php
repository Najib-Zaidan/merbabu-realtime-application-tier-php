<?php
/** Endpoint Data Alat. Aturan bisnis ada di AlatService. */
class AlatController extends Controller
{
    private AlatService $service;

    public function __construct()
    {
        $this->service = new AlatService();
    }

    // GET /alat?search=&status=&page=1&per_page=20
    public function index(): void
    {
        $hasil = $this->service->daftar(
            (string) $this->query('search', ''),
            (string) $this->query('status', ''),
            (int) $this->query('page', 1),
            (int) $this->query('per_page', 20)
        );
        $this->sukses($hasil['data'], ['meta' => $hasil['meta']]);
    }

    public function show(string $id): void
    {
        $this->sukses($this->service->detail((int) $id));
    }

    public function store(): void
    {
        $this->sukses($this->service->tambah($this->body()), [], 201);
    }

    public function update(string $id): void
    {
        $this->sukses($this->service->ubah((int) $id, $this->body()));
    }

    public function destroy(string $id): void
    {
        $this->service->nonaktifkan((int) $id);
        $this->sukses(['message' => 'Alat dinonaktifkan.']);
    }
}
