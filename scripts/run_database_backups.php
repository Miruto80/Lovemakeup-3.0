<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

try {
    $backups = new \LoveMakeup\Proyecto\Modelo\Backups();
    $resultado = $backups->ejecutarProgramado();
    fwrite(STDOUT, json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL);
    exit(0);
} catch (\Throwable $e) {
    error_log('Error al ejecutar respaldo programado: ' . $e->getMessage());
    fwrite(STDERR, 'Error al ejecutar el respaldo: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
