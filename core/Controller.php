<?php
/** Dasar semua controller: membaca input dan mengirim respons JSON. */
abstract class Controller
{
    protected function query(string $key, mixed $default = null): mixed
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    /** Membaca body JSON dari request (POST/PUT). */
    protected function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === '' || $raw === false) {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new ApiException('Body request harus berupa JSON yang valid.', 400);
        }
        return $data;
    }

    protected function sukses(mixed $data, array $tambahan = [], int $status = 200): void
    {
        http_response_code($status);
        echo json_encode(['status' => 'success', 'data' => $data] + $tambahan, JSON_UNESCAPED_UNICODE);
    }
}
