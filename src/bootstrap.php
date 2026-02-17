<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

spl_autoload_register(function (string $classPath) {
    $classPath = substr($classPath, strpos($classPath, '\\') + 1);
    $filePath = __DIR__ . '/' . str_replace('\\', '/', $classPath) . '.php';

    if (file_exists($filePath)) {
        require_once $filePath;
    }
});