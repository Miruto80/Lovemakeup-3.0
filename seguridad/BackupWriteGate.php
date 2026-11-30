<?php

namespace Seguridad;

final class BackupWriteGate
{
    private static $requestLock;
    private static $backupRequestAuthorized = false;

    public static function guardRequest(): void
    {
        if (self::$backupRequestAuthorized) {
            return;
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }
        if (is_resource(self::$requestLock)) {
            return;
        }

        $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            self::rejectUnavailable();
        }

        if (is_file($directory . DIRECTORY_SEPARATOR . '.backup-running')) {
            self::rejectDuringBackup();
        }

        $path = $directory . DIRECTORY_SEPARATOR . '.application-write.lock';
        $handle = @fopen($path, 'c');
        if ($handle === false) {
            error_log('Unable to open the backup application write lock.');
            self::rejectUnavailable();
        }

        if (!flock($handle, LOCK_SH | LOCK_NB)) {
            fclose($handle);
            self::rejectDuringBackup();
        }

        self::$requestLock = $handle;
        register_shutdown_function(static function (): void {
            if (is_resource(self::$requestLock)) {
                flock(self::$requestLock, LOCK_UN);
                fclose(self::$requestLock);
                self::$requestLock = null;
            }
        });
    }

    public static function prepararEjecucionManual(): void
    {
        if (is_resource(self::$requestLock)) {
            flock(self::$requestLock, LOCK_UN);
            fclose(self::$requestLock);
            self::$requestLock = null;
        }

        self::$backupRequestAuthorized = true;
    }

    private static function rejectDuringBackup(): void
    {
        http_response_code(503);
        header('Retry-After: 60');
        self::sendError('El sistema está realizando un respaldo. Intenta nuevamente en un minuto.');
    }

    private static function rejectUnavailable(): void
    {
        http_response_code(503);
        self::sendError('No se pudo validar el bloqueo de escrituras requerido para proteger los respaldos.');
    }

    private static function sendError(string $message): void
    {
        $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (stripos($acceptHeader, 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => $message,
            ], JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Respaldo en proceso</title></head><body>'
                . '<h1>Servicio temporalmente no disponible</h1><p>'
                . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
                . '</p></body></html>';
        }
        exit;
    }
}
