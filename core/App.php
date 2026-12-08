<?php
/**
 * Router sederhana: mencocokkan method + path ke Controller@method,
 * lalu mengubah semua hasil dan error menjadi JSON.
 */
class App
{
    private array $routes = [];

    public function __construct(private array $config) {}

    public function get(string $path, string $controller, string $method): void    { $this->add('GET', $path, $controller, $method); }
    public function post(string $path, string $controller, string $method): void   { $this->add('POST', $path, $controller, $method); }
    public function put(string $path, string $controller, string $method): void    { $this->add('PUT', $path, $controller, $method); }
    public function delete(string $path, string $controller, string $method): void { $this->add('DELETE', $path, $controller, $method); }

    private function add(string $verb, string $path, string $controller, string $method): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = compact('verb', 'regex', 'controller', 'method');
    }

    public function run(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');

        $verb = $_SERVER['REQUEST_METHOD'];
        if ($verb === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        $path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

        try {
            $pathExists = false;
            foreach ($this->routes as $r) {
                if (!preg_match($r['regex'], $path, $m)) {
                    continue;
                }
                $pathExists = true;
                if ($r['verb'] !== $verb) {
                    continue;
                }
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                (new $r['controller']())->{$r['method']}(...array_values($params));
                return;
            }
            if ($pathExists) {
                throw new ApiException('Method tidak diizinkan untuk alamat ini.', 405);
            }
            throw new ApiException('Alamat tidak ditemukan.', 404);
        } catch (ApiException $e) {
            $this->kirimError($e->status(), $e->getMessage(), $e->errors());
        } catch (Throwable $e) {
            error_log($e);
            $pesan = $this->config['app']['debug']
                ? 'Kesalahan server: ' . $e->getMessage()
                : 'Terjadi kesalahan pada server.';
            $this->kirimError(500, $pesan);
        }
    }

    private function kirimError(int $status, string $message, array $errors = []): void
    {
        http_response_code($status);
        $body = ['status' => 'error', 'message' => $message];
        if ($errors) {
            $body['errors'] = $errors;
        }
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
    }
}
