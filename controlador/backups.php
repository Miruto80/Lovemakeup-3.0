<?php

use LoveMakeup\Proyecto\Modelo\Backups;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['id'])) {
    header('Location: ?pagina=login');
    exit;
}

if (($_SESSION['nombre_usuario'] ?? '') !== 'Desarrollador') {
    header('Location: ?pagina=root_home');
    exit;
}

require_once 'verificarsession.php';
require_once __DIR__ . '/bitacora_helper.php';

$objBackups = new Backups();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $responder = static function (int $status, array $respuesta): void {
        http_response_code($status);
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    };

    $tokenSesion = $_SESSION['csrf_backups'] ?? '';
    $tokenSolicitud = $_POST['csrf_token'] ?? '';
    if (!is_string($tokenSesion) || !is_string($tokenSolicitud) || $tokenSesion === '' || !hash_equals($tokenSesion, $tokenSolicitud)) {
        $responder(403, ['success' => false, 'message' => 'La sesión expiró. Recarga la página e inténtalo nuevamente.']);
    }
    if (($_POST['accion'] ?? '') !== 'ejecutar_manual') {
        $responder(400, ['success' => false, 'message' => 'La acción solicitada no es válida.']);
    }

    \Seguridad\BackupWriteGate::prepararEjecucionManual();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (function_exists('set_time_limit') && !set_time_limit(0)) {
        $responder(500, [
            'success' => false,
            'message' => 'El servidor no permite mantener activa la solicitud el tiempo necesario para el respaldo. Usa la tarea programada.',
        ]);
    }

    try {
        $resultado = $objBackups->ejecutarProgramado();
        if (($resultado['status'] ?? '') === 'success') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                $archivos = is_array($resultado['files'] ?? null)
                    ? array_values(array_filter($resultado['files'], 'is_string'))
                    : [];
                $tipoRespaldo = is_string($resultado['type'] ?? null) ? $resultado['type'] : 'desconocido';
                $detalleRespaldo = 'Ejecución manual de respaldo ' . $tipoRespaldo
                    . '; archivos: ' . implode(', ', $archivos);
                try {
                    registrarBitacora('RESPALDO MANUAL', $detalleRespaldo, 'Backups');
                } catch (\Throwable $e) {
                    error_log('El respaldo manual terminó, pero no se pudo registrar en bitácora: ' . $e->getMessage());
                }
                session_write_close();
            } else {
                error_log('No se pudo reabrir la sesión para registrar el respaldo manual en bitácora.');
            }
        }

        $responder(200, [
            'success' => true,
            'type' => $resultado['type'],
            'files' => $resultado['files'],
            'message' => $resultado['message'],
        ]);
    } catch (\Throwable $e) {
        error_log('Error al ejecutar respaldo manual: ' . $e->getMessage());
        $responder(500, [
            'success' => false,
            'message' => $e->getMessage(),
        ]);
    }
}

if (isset($_GET['descargar'])) {
    $nombre = is_string($_GET['descargar']) ? $_GET['descargar'] : '';
    $ruta = $objBackups->obtenerRutaBackup($nombre);
    if ($ruta === null) {
        http_response_code(404);
        exit('El respaldo solicitado no existe.');
    }

    $tamano = filesize($ruta);
    if ($tamano === false) {
        http_response_code(500);
        exit('No se pudo leer el respaldo solicitado.');
    }

    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . $tamano);
    header('X-Content-Type-Options: nosniff');
    readfile($ruta);
    exit;
}

$pagina_actual = 'backups';
$errorBackups = null;
$csrfToken = $_SESSION['csrf_backups'] ?? '';
if (!is_string($csrfToken) || $csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['csrf_backups'] = $csrfToken;
}
try {
    $respaldos = $objBackups->listarBackups();
    $ultimaEjecucion = $objBackups->obtenerUltimaEjecucion();
    $cronogramaBackups = Backups::obtenerCronograma();
} catch (\Throwable $e) {
    error_log('Error al cargar el módulo de respaldos: ' . $e->getMessage());
    $respaldos = [];
    $ultimaEjecucion = ['status' => 'unavailable', 'message' => 'No se pudo consultar el almacenamiento de respaldos.'];
    $cronogramaBackups = [];
    $errorBackups = $e->getMessage();
}

registrarBitacora('ACCESO A MÓDULO', 'El desarrollador accedió a la vista de respaldos.', 'Backups');
require_once 'vista/root/backups.php';
