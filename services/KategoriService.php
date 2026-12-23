<?php
class KategoriService
{
    public function daftar(): array
    {
        return (new KategoriModel())->semua();
    }
}
