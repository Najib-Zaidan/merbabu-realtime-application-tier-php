<?php
class KategoriController extends Controller
{
    // GET /kategori
    public function index(): void
    {
        $this->sukses((new KategoriService())->daftar());
    }
}
