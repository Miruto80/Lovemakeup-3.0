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

    $accion = $_POST['accion'] ?? '';
    if ($accion === 'importar_backup') {
        $archivo = $_FILES['archivo_respaldo'] ?? null;
        if (
            !is_array($archivo)
            || !isset($archivo['error'], $archivo['name'], $archivo['tmp_name'])
            || !is_int($archivo['error'])
            || !is_string($archivo['name'])
            || !is_string($archivo['tmp_name'])
        ) {
            $responder(400, ['success' => false, 'message' => 'Selecciona un archivo de respaldo FULL (.sql.gz).']);
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            $status = in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 413 : 400;
            $mensaje = $status === 413
                ? 'El archivo supera el límite de carga del servidor o los 50 MB permitidos.'
                : 'No se pudo recibir el archivo de respaldo.';
            $responder($status, ['success' => false, 'message' => $mensaje]);
        }

        $nombreArchivo = basename(str_replace('\\', '/', $archivo['name']));
        if (!preg_match('/\.sql\.gz$/i', $nombreArchivo)) {
            $responder(400, ['success' => false, 'message' => 'El archivo debe tener formato .sql.gz.']);
        }
        if (!is_uploaded_file($archivo['tmp_name'])) {
            $responder(400, ['success' => false, 'message' => 'El archivo recibido no es una carga válida.']);
        }

        $baseDatos = $_POST['base_datos'] ?? '';
        if (!is_string($baseDatos) || !in_array($baseDatos, [DB_NAME_1, DB_NAME_2], true)) {
            $responder(400, ['success' => false, 'message' => 'Selecciona una base de datos configurada.']);
        }

        \Seguridad\BackupWriteGate::prepararEjecucionManual();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('set_time_limit') && !set_time_limit(0)) {
            $responder(500, [
                'success' => false,
                'message' => 'El servidor no permite mantener activa la solicitud el tiempo necesario para importar el respaldo.',
            ]);
        }

        try {
            $resultado = $objBackups->importarBackup($archivo['tmp_name'], $baseDatos);
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                try {
                    registrarBitacora(
                        'IMPORTACIÓN DE RESPALDO',
                        'Archivo ' . $nombreArchivo . '; destino: ' . $baseDatos
                            . '; tablas restauradas: ' . $resultado['tables'],
                        'Backups'
                    );
                } catch (\Throwable $e) {
                    error_log('La importación terminó, pero no se pudo registrar en bitácora: ' . $e->getMessage());
                }
                session_write_close();
            }

            $responder(200, [
                'success' => true,
                'message' => 'Respaldo importado correctamente en ' . $baseDatos . '.',
                'tables' => $resultado['tables'],
            ]);
        } catch (\Throwable $e) {
            $detalle = $e->getPrevious() !== null ? ' ' . $e->getPrevious()->getMessage() : '';
            error_log('Error al importar respaldo en ' . $baseDatos . ': ' . $e->getMessage() . $detalle);
            $responder(500, [
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    if ($accion !== 'ejecutar_manual') {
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
$basesImportacion = [DB_NAME_1, DB_NAME_2];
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
