<?php
/** Dasar semua DAO: akses PDO dan helper query dengan prepared statement. */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->jalankan($sql, $params)->fetchAll();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->jalankan($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected function execute(string $sql, array $params = []): int
    {
        return $this->jalankan($sql, $params)->rowCount();
    }

    private function jalankan(string $sql, array $params): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $nama => $nilai) {
            $tipe = match (true) {
                is_int($nilai)  => PDO::PARAM_INT,
                is_null($nilai) => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue($nama, $nilai, $tipe);
        }
        $stmt->execute();
        return $stmt;
    }

    /** Mengubah kolom tertentu menjadi integer (hasil SUM/COUNT dari MySQL berupa string). */
    protected function keInt(array $row, array $kolom): array
    {
        foreach ($kolom as $k) {
            if (array_key_exists($k, $row) && $row[$k] !== null) {
                $row[$k] = (int) $row[$k];
            }
        }
        return $row;
    }

    protected function like(string $teks): string
    {
        return '%' . addcslashes($teks, '%_\\') . '%';
    }
}
