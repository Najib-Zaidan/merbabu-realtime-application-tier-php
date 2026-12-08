<?php
// Konfigurasi aplikasi. Sesuaikan dengan MySQL di laptop masing-masing.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'db_merbabu_base_camp',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug' => true, // true: pesan error database ikut ditampilkan (matikan saat final)
    ],
];
