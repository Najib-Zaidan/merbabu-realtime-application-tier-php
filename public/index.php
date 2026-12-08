<?php
// Titik masuk semua request. Jalankan: php -S localhost:8080 -t public public/index.php

spl_autoload_register(function (string $class): void {
    foreach (['core', 'config', 'controllers', 'services', 'models'] as $dir) {
        $file = __DIR__ . "/../$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

$config = require __DIR__ . '/../config/config.php';
$app = new App($config);
require __DIR__ . '/../config/routes.php';
$app->run();
